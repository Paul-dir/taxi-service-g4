<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/soap/TaxiSoapService.php
 */

namespace App\Soap;

use App\Core\Database;
use App\Models\Booking;
use App\Models\TaxiService;
use SoapFault;

/**
 * SOAP Web Service Handler exposing Group 4 Taxi Service Management operations
 * over WSDL/SOAP 1.1 (Chapters 3 & 4 compatibility alongside REST API).
 */
class TaxiSoapService
{
    public function listServices(string $city = ''): string
    {
        $items = TaxiService::search(['city' => trim($city)]);
        return (string) json_encode([
            'success'  => true,
            'provider' => 'Group 4 - Taxi Service Management (SOAP)',
            'count'    => count($items),
            'data'     => $items,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function checkAvailability(string $city = '', string $pickupDatetime = '', int $passengers = 1): string
    {
        if ($passengers < 1) {
            throw new SoapFault('Client', 'Passenger count must be at least 1.');
        }
        $when = trim($pickupDatetime) !== '' ? $pickupDatetime : date('Y-m-d H:i:s', time() + 3600);
        if (strtotime($when) === false) {
            throw new SoapFault('Client', 'Invalid pickupDatetime format. Use YYYY-MM-DD HH:MM:SS.');
        }
        $items = TaxiService::findAvailable($when, trim($city) !== '' ? trim($city) : null, $passengers);
        return (string) json_encode([
            'success'     => true,
            'pickup_time' => date('Y-m-d H:i:s', (int) strtotime($when)),
            'count'       => count($items),
            'data'        => $items,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function estimateFare(int $serviceId, float $distanceKm): float
    {
        // Mirrors Lab 4 NegativeNumberException pattern
        if ($distanceKm <= 0) {
            throw new SoapFault('Client', 'Distance (km) cannot be zero or negative.');
        }
        $service = TaxiService::find($serviceId);
        if (!$service) {
            throw new SoapFault('Client', "Taxi service ID {$serviceId} not found.");
        }
        return TaxiService::calculateFare(
            (float) $service['base_fare'],
            (float) $service['per_km_rate'],
            $distanceKm,
            (float) $service['fare_multiplier']
        );
    }

    public function createBooking(
        string $apiKey,
        int $serviceId,
        string $passengerName,
        string $passengerPhone,
        string $pickupLocation,
        string $dropoffLocation,
        string $pickupDatetime,
        int $passengerCount,
        float $distanceKm,
        string $externalRef = ''
    ): string {
        if ($passengerCount < 1 || $distanceKm <= 0) {
            throw new SoapFault('Client', 'Passenger count and distanceKm must be positive numbers.');
        }
        if (strtotime($pickupDatetime) === false) {
            throw new SoapFault('Client', 'Invalid pickupDatetime format. Use YYYY-MM-DD HH:MM:SS.');
        }

        $hash = hash('sha256', trim($apiKey));
        $stmt = Database::getConnection()->prepare(
            'SELECT id, group_code FROM api_clients WHERE api_key_hash = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([$hash]);
        $client = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$client) {
            throw new SoapFault('Client', 'Unauthorized: invalid or missing peer group apiKey.');
        }

        try {
            $created = Booking::createTransactional([
                'service_id'            => $serviceId,
                'passenger_name'        => $passengerName,
                'passenger_phone'       => $passengerPhone,
                'pickup_location'       => $pickupLocation,
                'dropoff_location'      => $dropoffLocation,
                'pickup_datetime'       => $pickupDatetime,
                'passenger_count'       => $passengerCount,
                'estimated_distance_km' => $distanceKm,
                'external_ref'          => $externalRef,
            ], null, (int) $client['id']);
        } catch (\RuntimeException $e) {
            throw new SoapFault('Server', $e->getMessage());
        }

        return (string) json_encode([
            'success'        => true,
            'consumer_group' => $client['group_code'],
            'data'           => $created,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
