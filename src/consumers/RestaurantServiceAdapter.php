<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/consumers/RestaurantServiceAdapter.php
 */

namespace App\Consumers;

/** Restaurant Management Consumer Adapter — Groups 3 and 7. */
class RestaurantServiceAdapter extends BaseDomainAdapter
{
    public function __construct()
    {
        parent::__construct('RESTAURANT');
    }

    public function listRestaurants(?string $group = null, array $query = []): array
    {
        return $this->fetchList($group ?? 'G3', '/restaurants', $query, 'getRestaurants');
    }

    public function bookSeat(?string $group, array $payload, ?int $userId): array
    {
        return $this->submitBooking($group ?? 'G3', '/reservations', $payload, $userId, 'bookTable');
    }
}
