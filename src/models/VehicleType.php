<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/models/VehicleType.php
 */

namespace App\Models;

use App\Core\Database;
use PDO;

class VehicleType
{
    public static function all(): array
    {
        $stmt = Database::getConnection()->query(
            'SELECT id, name, seat_capacity, luggage_capacity, fare_multiplier, description, created_at
             FROM vehicle_types
             ORDER BY seat_capacity ASC, name ASC'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT id, name, seat_capacity, luggage_capacity, fare_multiplier, description, created_at
             FROM vehicle_types WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO vehicle_types (name, seat_capacity, luggage_capacity, fare_multiplier, description)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim((string) $data['name']),
            (int) $data['seat_capacity'],
            (int) ($data['luggage_capacity'] ?? 2),
            (float) ($data['fare_multiplier'] ?? 1.00),
            trim((string) ($data['description'] ?? '')) ?: null,
        ]);
        return (int) Database::getConnection()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE vehicle_types
             SET name = ?, seat_capacity = ?, luggage_capacity = ?, fare_multiplier = ?, description = ?
             WHERE id = ?'
        );
        return $stmt->execute([
            trim((string) $data['name']),
            (int) $data['seat_capacity'],
            (int) ($data['luggage_capacity'] ?? 2),
            (float) ($data['fare_multiplier'] ?? 1.00),
            trim((string) ($data['description'] ?? '')) ?: null,
            $id,
        ]);
    }

    public static function delete(int $id): bool
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM vehicle_types WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
