<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/models/User.php
 */

namespace App\Models;

use App\Core\Database;
use PDO;

class User
{
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function findPublicById(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT id, full_name, email, phone, role, professional_details, is_active, created_at
             FROM users WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO users (full_name, email, password_hash, phone, role, professional_details)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim((string) $data['full_name']),
            strtolower(trim((string) $data['email'])),
            password_hash((string) $data['password'], PASSWORD_BCRYPT),
            trim((string) ($data['phone'] ?? '')) ?: null,
            $data['role'] ?? 'CUSTOMER',
            trim((string) ($data['professional_details'] ?? '')) ?: null,
        ]);
        return (int) Database::getConnection()->lastInsertId();
    }

    public static function updateProfile(int $id, array $data): bool
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE users
             SET full_name = ?, phone = ?, professional_details = ?
             WHERE id = ?'
        );
        return $stmt->execute([
            trim((string) $data['full_name']),
            trim((string) ($data['phone'] ?? '')) ?: null,
            trim((string) ($data['professional_details'] ?? '')) ?: null,
            $id,
        ]);
    }
}
