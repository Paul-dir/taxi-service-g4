<?php
declare(strict_types=1);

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
