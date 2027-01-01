<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/models/Driver.php
 */

namespace App\Models;

use App\Core\Database;
use PDO;

class Driver
{
    public static function all(array $filters = []): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'd.status = ?';
            $params[] = strtoupper((string) $filters['status']);
        }
        if (!empty($filters['city'])) {
            $where[] = 'd.city LIKE ?';
            $params[] = '%' . trim((string) $filters['city']) . '%';
        }
        if (!empty($filters['vehicle_type_id'])) {
            $where[] = 'd.vehicle_type_id = ?';
            $params[] = (int) $filters['vehicle_type_id'];
        }

        $sql = 'SELECT d.id, d.user_id, d.vehicle_type_id, vt.name AS vehicle_type_name, vt.seat_capacity,
                       d.full_name, d.phone, d.license_number, d.vehicle_plate, d.city, d.status, d.rating, d.created_at
                FROM drivers d
                INNER JOIN vehicle_types vt ON vt.id = d.vehicle_type_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY d.rating DESC, d.full_name ASC';

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT d.id, d.user_id, d.vehicle_type_id, vt.name AS vehicle_type_name, vt.seat_capacity,
                    d.full_name, d.phone, d.license_number, d.vehicle_plate, d.city, d.status, d.rating, d.created_at
             FROM drivers d
             INNER JOIN vehicle_types vt ON vt.id = d.vehicle_type_id
             WHERE d.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO drivers (user_id, vehicle_type_id, full_name, phone, license_number, vehicle_plate, city, status, rating)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            !empty($data['user_id']) ? (int) $data['user_id'] : null,
            (int) $data['vehicle_type_id'],
            trim((string) $data['full_name']),
            trim((string) $data['phone']),
            trim((string) $data['license_number']),
            strtoupper(trim((string) $data['vehicle_plate'])),
            trim((string) $data['city']),
            strtoupper((string) ($data['status'] ?? 'AVAILABLE')),
            (float) ($data['rating'] ?? 4.80),
        ]);
        return (int) Database::getConnection()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE drivers
             SET vehicle_type_id = ?, full_name = ?, phone = ?, license_number = ?, vehicle_plate = ?, city = ?, status = ?
             WHERE id = ?'
        );
        return $stmt->execute([
            (int) $data['vehicle_type_id'],
            trim((string) $data['full_name']),
            trim((string) $data['phone']),
            trim((string) $data['license_number']),
            strtoupper(trim((string) $data['vehicle_plate'])),
            trim((string) $data['city']),
            strtoupper((string) ($data['status'] ?? 'AVAILABLE')),
            $id,
        ]);
    }

    public static function updateStatus(int $id, string $status): bool
    {
        $stmt = Database::getConnection()->prepare('UPDATE drivers SET status = ? WHERE id = ?');
        return $stmt->execute([strtoupper($status), $id]);
    }
}
