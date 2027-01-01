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

    public function listHotels(?string $group = null, array $query = []): array
    {
        return $this->fetchList($group ?? 'G2', '/hotels', $query, 'getHotels');
    }

    public function reserveRoom(?string $group, array $payload, ?int $userId): array
    {
        return $this->submitBooking($group ?? 'G2', '/reservations', $payload, $userId, 'reserveRoom');
    }
}
