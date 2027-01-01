<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/models/TaxiService.php
 */

namespace App\Models;

use App\Core\Database;
use PDO;

class TaxiService
{
    public static function search(array $filters = []): array
    {
        $where = ['s.is_active = 1'];
        $params = [];

        if (!empty($filters['city'])) {
            $where[] = 's.city LIKE ?';
            $params[] = '%' . trim((string) $filters['city']) . '%';
        }
        if (!empty($filters['vehicle_type'])) {
            $where[] = '(vt.name LIKE ? OR vt.id = ?)';
            $params[] = '%' . trim((string) $filters['vehicle_type']) . '%';
            $params[] = is_numeric($filters['vehicle_type']) ? (int) $filters['vehicle_type'] : -1;
        }
        if (!empty($filters['min_seats'])) {
            $where[] = 'vt.seat_capacity >= ?';
            $params[] = (int) $filters['min_seats'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $where[] = 's.base_fare <= ?';
            $params[] = (float) $filters['max_price'];
        }
        if (!empty($filters['q'])) {
            $kw = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(s.title LIKE ? OR s.description LIKE ? OR s.zone_route LIKE ? OR s.city LIKE ?)';
            array_push($params, $kw, $kw, $kw, $kw);
        }
        if (!empty($filters['available_only'])) {
            $where[] = "d.status = 'AVAILABLE'";
        }
        if (!empty($filters['include_inactive'])) {
            array_shift($where);
            $where[] = '1 = 1';
        }

        $sql = 'SELECT s.id, s.owner_user_id, s.vehicle_type_id, s.driver_id,
                       s.title, s.description, s.city, s.zone_route,
                       s.base_fare, s.per_km_rate, s.view_count, s.is_active, s.created_at,
                       vt.name AS vehicle_type_name, vt.seat_capacity, vt.luggage_capacity, vt.fare_multiplier,
                       d.full_name AS driver_name, d.phone AS driver_phone, d.vehicle_plate,
                       d.status AS driver_status, d.rating AS driver_rating
                FROM taxi_services s
                INNER JOIN vehicle_types vt ON vt.id = s.vehicle_type_id
                LEFT JOIN drivers d ON d.id = s.driver_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY s.id ASC';

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id, bool $incrementViews = false): ?array
    {
        if ($incrementViews) {
            $upd = Database::getConnection()->prepare('UPDATE taxi_services SET view_count = view_count + 1 WHERE id = ?');
            $upd->execute([$id]);
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT s.id, s.owner_user_id, s.vehicle_type_id, s.driver_id,
                    s.title, s.description, s.city, s.zone_route,
                    s.base_fare, s.per_km_rate, s.view_count, s.is_active, s.created_at,
                    vt.name AS vehicle_type_name, vt.seat_capacity, vt.luggage_capacity, vt.fare_multiplier,
                    d.full_name AS driver_name, d.phone AS driver_phone, d.vehicle_plate,
                    d.status AS driver_status, d.rating AS driver_rating
             FROM taxi_services s
             INNER JOIN vehicle_types vt ON vt.id = s.vehicle_type_id
             LEFT JOIN drivers d ON d.id = s.driver_id
             WHERE s.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function create(array $data, int $ownerUserId): int
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO taxi_services
             (owner_user_id, vehicle_type_id, driver_id, title, description, city, zone_route, base_fare, per_km_rate, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $ownerUserId,
            (int) $data['vehicle_type_id'],
            !empty($data['driver_id']) ? (int) $data['driver_id'] : null,
            trim((string) $data['title']),
            trim((string) ($data['description'] ?? '')) ?: null,
            trim((string) $data['city']),
            trim((string) $data['zone_route']),
            (float) $data['base_fare'],
            (float) $data['per_km_rate'],
            isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ]);
        return (int) Database::getConnection()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE taxi_services
             SET vehicle_type_id = ?, driver_id = ?, title = ?, description = ?,
                 city = ?, zone_route = ?, base_fare = ?, per_km_rate = ?, is_active = ?
             WHERE id = ?'
        );
        return $stmt->execute([
            (int) $data['vehicle_type_id'],
            !empty($data['driver_id']) ? (int) $data['driver_id'] : null,
            trim((string) $data['title']),
            trim((string) ($data['description'] ?? '')) ?: null,
            trim((string) $data['city']),
            trim((string) $data['zone_route']),
            (float) $data['base_fare'],
            (float) $data['per_km_rate'],
            isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
            $id,
        ]);
    }

    public static function hasActiveFutureBookings(int $id): bool
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM bookings
             WHERE service_id = ?
               AND status IN ('PENDING', 'CONFIRMED', 'ON_TRIP')
               AND pickup_datetime >= NOW()"
        );
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function softDelete(int $id): bool
    {
        $stmt = Database::getConnection()->prepare('UPDATE taxi_services SET is_active = 0 WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public static function calculateFare(float $baseFare, float $perKmRate, float $distanceKm, float $multiplier = 1.0): float
    {
        $distance = max(0.0, $distanceKm);
        $total = ($baseFare + ($perKmRate * $distance)) * max(0.5, $multiplier);
        return round($total, 2);
    }

    /**
     * Checks services available at a specific pickup datetime (excluding drivers with overlapping trips).
     */
    public static function findAvailable(string $pickupDatetime, ?string $city = null, int $passengers = 1, ?string $vehicleType = null): array
    {
        $normalizedTime = date('Y-m-d H:i:s', (int) strtotime($pickupDatetime));
        $where = [
            's.is_active = 1',
            'vt.seat_capacity >= ?',
            "(d.id IS NULL OR d.status <> 'SUSPENDED')",
            "NOT EXISTS (
                SELECT 1 FROM bookings b
                WHERE b.driver_id = s.driver_id
                  AND b.driver_id IS NOT NULL
                  AND b.status IN ('PENDING', 'CONFIRMED', 'ON_TRIP')
                  AND ABS(TIMESTAMPDIFF(MINUTE, b.pickup_datetime, ?)) < 90
            )",
        ];
        $params = [$passengers, $normalizedTime];

        if ($city !== null && trim($city) !== '') {
            $where[] = 's.city LIKE ?';
            $params[] = '%' . trim($city) . '%';
        }
        if ($vehicleType !== null && trim($vehicleType) !== '') {
            $where[] = '(vt.name LIKE ? OR vt.id = ?)';
            $params[] = '%' . trim($vehicleType) . '%';
            $params[] = is_numeric($vehicleType) ? (int) $vehicleType : -1;
        }

        $sql = 'SELECT s.id, s.title, s.city, s.zone_route, s.base_fare, s.per_km_rate,
                       vt.name AS vehicle_type_name, vt.seat_capacity, vt.fare_multiplier,
                       d.id AS driver_id, d.full_name AS driver_name, d.vehicle_plate, d.rating AS driver_rating, d.status AS driver_status
                FROM taxi_services s
                INNER JOIN vehicle_types vt ON vt.id = s.vehicle_type_id
                LEFT JOIN drivers d ON d.id = s.driver_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY s.base_fare ASC';

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
