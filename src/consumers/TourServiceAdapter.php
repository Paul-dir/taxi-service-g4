<?php
declare(strict_types=1);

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
