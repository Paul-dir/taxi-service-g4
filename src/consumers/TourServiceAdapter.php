<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/consumers/TourServiceAdapter.php
 */

namespace App\Consumers;

/** Tour Management Consumer Adapter — Groups 1, 5, and 9. */
class TourServiceAdapter extends BaseDomainAdapter
{
    public function __construct()
    {
        parent::__construct('TOUR');
    }

    public function listTours(?string $group = null, array $query = []): array
    {
        return $this->fetchList($group ?? 'G1', '/tours', $query, 'getTours');
    }

    public function bookTicket(?string $group, array $payload, ?int $userId): array
    {
        return $this->submitBooking($group ?? 'G1', '/bookings', $payload, $userId, 'bookTour');
    }
}
