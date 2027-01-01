<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/consumers/TaxiServiceAdapter.php
 */

namespace App\Consumers;

use App\Models\Booking;
use App\Models\TaxiService;

/** Taxi Service Consumer Adapter — Group 4 (self) & Group 8 (peer/failover). */
class TaxiServiceAdapter extends BaseDomainAdapter
{
    public function __construct()
    {
        parent::__construct('TAXI');
    }

    public function listTaxis(?string $group = 'G4', array $query = []): array
    {
        if (!$group || strtoupper($group) === 'G4') {
            $items = TaxiService::search($query);
            return [
                'source'     => 'G4',
                'group_name' => 'Group 4 - Taxi Service Management (Local)',
                'online'     => true,
                'status'     => 200,
                'items'      => $items,
                'message'    => 'Loaded live from Group 4 database.',
            ];
        }
        return $this->fetchList($group, '/services', $query, 'getTaxiServices');
    }

    public function orderTaxi(?string $group, array $payload, ?int $userId): array
    {
        if (!$group || strtoupper($group) === 'G4') {
            $created = Booking::createTransactional($payload, $userId, null);
            return [
                'ok'                 => true,
                'source'             => 'G4',
                'status'             => 201,
                'remote_booking_ref' => $created['booking_code'] ?? null,
                'data'               => $created,
                'message'            => 'Taxi booked directly with Group 4!',
            ];
        }
        return $this->submitBooking($group, '/bookings', $payload, $userId, 'bookTaxi');
    }
}
