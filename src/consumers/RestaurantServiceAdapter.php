<?php
declare(strict_types=1);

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
