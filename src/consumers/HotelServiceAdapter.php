<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/consumers/HotelServiceAdapter.php
 */

namespace App\Consumers;

/** Hotel Management Consumer Adapter — Groups 2 and 6. */
class HotelServiceAdapter extends BaseDomainAdapter
{
    public function __construct()
    {
        parent::__construct('HOTEL');
    }

    protected function buildHeaders(array $peer): array
    {
        if (strtoupper((string) ($peer['group_code'] ?? '')) === 'G6' && !empty($peer['api_key'])) {
            return ['Authorization: Bearer ' . $peer['api_key']];
        }
        return parent::buildHeaders($peer);
    }

    public function listHotels(?string $group = null, array $query = []): array
    {
        $target = strtoupper((string) ($group ?? 'G2'));
        $path = ($target === 'G6') ? '/hotels.php' : '/hotels';
        return $this->fetchList($target, $path, $query, 'getHotels');
    }

    public function reserveRoom(?string $group, array $payload, ?int $userId): array
    {
        $target = strtoupper((string) ($group ?? 'G2'));
        if ($target === 'G6') {
            $g6Payload = [
                'hotel_id'     => (int) ($payload['hotel_id'] ?? 1),
                'room_type_id' => (int) ($payload['room_type_id'] ?? $payload['room_id'] ?? 1),
                'check_in'     => (string) ($payload['check_in'] ?? date('Y-m-d', strtotime('+1 day'))),
                'check_out'    => (string) ($payload['check_out'] ?? date('Y-m-d', strtotime('+3 days'))),
                'guests'       => max(1, (int) ($payload['guests'] ?? 1)),
            ];
            return $this->submitBooking($target, '/bookings.php', $g6Payload, $userId, 'reserveRoom');
        }
        return $this->submitBooking($target, '/reservations', $payload, $userId, 'reserveRoom');
    }
}
