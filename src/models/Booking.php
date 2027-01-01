<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/models/Booking.php
 */

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;

class Booking
{
    public static function generateCode(): string
    {
        return sprintf('TX-G4-%s-%s', date('Ymd'), strtoupper(substr(bin2hex(random_bytes(3)), 0, 4)));
    }

    public static function all(array $scope = []): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($scope['user_id'])) {
            $where[] = 'b.user_id = ?';
            $params[] = (int) $scope['user_id'];
        }
        if (!empty($scope['driver_user_id'])) {
            $where[] = 'd.user_id = ?';
            $params[] = (int) $scope['driver_user_id'];
        }
        if (!empty($scope['api_client_id'])) {
            $where[] = 'b.api_client_id = ?';
            $params[] = (int) $scope['api_client_id'];
        }
        if (!empty($scope['status'])) {
            $where[] = 'b.status = ?';
            $params[] = strtoupper((string) $scope['status']);
        }

        $sql = 'SELECT b.id, b.booking_code, b.user_id, b.service_id, b.driver_id, b.api_client_id,
                       b.passenger_name, b.passenger_phone, b.pickup_location, b.dropoff_location,
                       b.pickup_datetime, b.passenger_count, b.estimated_distance_km, b.estimated_fare,
                       b.external_ref, b.notes, b.status, b.created_at,
                       s.title AS service_title, s.city,
                       vt.name AS vehicle_type_name,
                       d.full_name AS driver_name, d.phone AS driver_phone, d.vehicle_plate,
                       ac.group_code AS consumer_group_code
                FROM bookings b
                INNER JOIN taxi_services s ON s.id = b.service_id
                INNER JOIN vehicle_types vt ON vt.id = s.vehicle_type_id
                LEFT JOIN drivers d ON d.id = b.driver_id
                LEFT JOIN api_clients ac ON ac.id = b.api_client_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY b.created_at DESC';

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findByCode(string $code): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT b.*, s.title AS service_title, s.city,
                    vt.name AS vehicle_type_name,
                    d.full_name AS driver_name, d.phone AS driver_phone, d.vehicle_plate, d.user_id AS driver_user_id,
                    ac.group_code AS consumer_group_code
             FROM bookings b
             INNER JOIN taxi_services s ON s.id = b.service_id
             INNER JOIN vehicle_types vt ON vt.id = s.vehicle_type_id
             LEFT JOIN drivers d ON d.id = b.driver_id
             LEFT JOIN api_clients ac ON ac.id = b.api_client_id
             WHERE b.booking_code = ? LIMIT 1'
        );
        $stmt->execute([trim($code)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Transactional booking creation preventing double-booking overlapping 90-minute windows.
     */
    public static function createTransactional(array $data, ?int $userId, ?int $apiClientId): array
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $serviceStmt = $pdo->prepare(
                'SELECT s.*, vt.seat_capacity, vt.fare_multiplier, d.status AS driver_status
                 FROM taxi_services s
                 INNER JOIN vehicle_types vt ON vt.id = s.vehicle_type_id
                 LEFT JOIN drivers d ON d.id = s.driver_id
                 WHERE s.id = ? AND s.is_active = 1
                 FOR UPDATE'
            );
            $serviceStmt->execute([(int) $data['service_id']]);
            $service = $serviceStmt->fetch(PDO::FETCH_ASSOC);

            if (!$service) {
                $pdo->rollBack();
                throw new RuntimeException('Taxi service offering not found or inactive.', 404);
            }

            $passengers = (int) ($data['passenger_count'] ?? 1);
            if ($passengers > (int) $service['seat_capacity']) {
                $pdo->rollBack();
                throw new RuntimeException(
                    sprintf('Passenger count (%d) exceeds vehicle capacity (%d seats).', $passengers, (int) $service['seat_capacity']),
                    400
                );
            }

            $pickupDatetime = date('Y-m-d H:i:s', (int) strtotime((string) $data['pickup_datetime']));
            $driverId = $service['driver_id'] !== null ? (int) $service['driver_id'] : null;

            if ($driverId !== null) {
                if (($service['driver_status'] ?? '') === 'SUSPENDED') {
                    $pdo->rollBack();
                    throw new RuntimeException('Assigned driver is currently suspended.', 409);
                }

                $conflictStmt = $pdo->prepare(
                    "SELECT booking_code FROM bookings
                     WHERE driver_id = ?
                       AND status IN ('PENDING', 'CONFIRMED', 'ON_TRIP')
                       AND ABS(TIMESTAMPDIFF(MINUTE, pickup_datetime, ?)) < 90
                     LIMIT 1"
                );
                $conflictStmt->execute([$driverId, $pickupDatetime]);
                $conflict = $conflictStmt->fetchColumn();
                if ($conflict) {
                    $pdo->rollBack();
                    throw new RuntimeException(
                        sprintf('Selected driver already has a booking (%s) overlapping %s.', $conflict, $pickupDatetime),
                        409
                    );
                }
            }

            $distanceKm = isset($data['estimated_distance_km']) ? max(1.0, (float) $data['estimated_distance_km']) : 10.0;
            $estimatedFare = TaxiService::calculateFare(
                (float) $service['base_fare'],
                (float) $service['per_km_rate'],
                $distanceKm,
                (float) $service['fare_multiplier']
            );

            $bookingCode = self::generateCode();
            $insert = $pdo->prepare(
                'INSERT INTO bookings
                 (booking_code, user_id, service_id, driver_id, api_client_id, passenger_name, passenger_phone,
                  pickup_location, dropoff_location, pickup_datetime, passenger_count, estimated_distance_km,
                  estimated_fare, external_ref, notes, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $bookingCode,
                $userId,
                (int) $service['id'],
                $driverId,
                $apiClientId,
                trim((string) $data['passenger_name']),
                trim((string) $data['passenger_phone']),
                trim((string) $data['pickup_location']),
                trim((string) $data['dropoff_location']),
                $pickupDatetime,
                $passengers,
                $distanceKm,
                $estimatedFare,
                trim((string) ($data['external_ref'] ?? '')) ?: null,
                trim((string) ($data['notes'] ?? '')) ?: null,
                'CONFIRMED',
            ]);

            $pdo->commit();
            return self::findByCode($bookingCode) ?? ['booking_code' => $bookingCode];
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new RuntimeException('Failed to create booking: ' . $e->getMessage(), 500, $e);
        }
    }

    public static function updateStatus(string $code, string $status): bool
    {
        $status = strtoupper($status);
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE bookings SET status = ? WHERE booking_code = ?');
        $ok = $stmt->execute([$status, $code]);

        // Keep driver status synced for ON_TRIP / COMPLETED / CANCELLED transitions
        $booking = self::findByCode($code);
        if ($booking && !empty($booking['driver_id'])) {
            if ($status === 'ON_TRIP') {
                Driver::updateStatus((int) $booking['driver_id'], 'ON_TRIP');
            } elseif (in_array($status, ['COMPLETED', 'CANCELLED'], true)) {
                Driver::updateStatus((int) $booking['driver_id'], 'AVAILABLE');
            }
        }
        return $ok;
    }
}
