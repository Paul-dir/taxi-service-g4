<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/consumers/ExternalRegistry.php
 */

namespace App\Consumers;

use App\Core\Database;
use PDO;

/**
 * Manages the external_services_registry table for peer groups (G1..G9).
 */
class ExternalRegistry
{
    public static function all(?string $domain = null): array
    {
        $pdo = Database::getConnection();
        if ($domain !== null && $domain !== '') {
            $stmt = $pdo->prepare(
                'SELECT * FROM external_services_registry WHERE domain = ? ORDER BY group_code ASC'
            );
            $stmt->execute([strtoupper($domain)]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        return $pdo->query(
            'SELECT * FROM external_services_registry ORDER BY domain ASC, group_code ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findByGroup(string $groupCode): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM external_services_registry WHERE group_code = ? LIMIT 1'
        );
        $stmt->execute([strtoupper(trim($groupCode))]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM external_services_registry WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function upsert(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO external_services_registry (domain, group_code, group_name, base_url, protocol, api_key, is_enabled)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               domain = VALUES(domain),
               group_name = VALUES(group_name),
               base_url = VALUES(base_url),
               protocol = VALUES(protocol),
               api_key = VALUES(api_key),
               is_enabled = VALUES(is_enabled)'
        );
        $stmt->execute([
            strtoupper((string) $data['domain']),
            strtoupper(trim((string) $data['group_code'])),
            trim((string) $data['group_name']),
            rtrim(trim((string) $data['base_url']), '/'),
            strtoupper((string) ($data['protocol'] ?? 'REST_JSON')),
            trim((string) ($data['api_key'] ?? '')) ?: null,
            isset($data['is_enabled']) ? (int) (bool) $data['is_enabled'] : 1,
        ]);
        $row = self::findByGroup((string) $data['group_code']);
        return (int) ($row['id'] ?? 0);
    }

    public static function update(int $id, array $data): bool
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE external_services_registry
             SET group_name = ?, base_url = ?, protocol = ?, api_key = ?, is_enabled = ?
             WHERE id = ?'
        );
        return $stmt->execute([
            trim((string) $data['group_name']),
            rtrim(trim((string) $data['base_url']), '/'),
            strtoupper((string) ($data['protocol'] ?? 'REST_JSON')),
            trim((string) ($data['api_key'] ?? '')) ?: null,
            isset($data['is_enabled']) ? (int) (bool) $data['is_enabled'] : 1,
            $id,
        ]);
    }

    public static function delete(int $id): bool
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM external_services_registry WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public static function checkHealth(int $id): array
    {
        $peer = self::findById($id);
        if (!$peer) {
            return ['ok' => false, 'status' => 'NOT_FOUND', 'latency_ms' => 0];
        }

        $client = new ExternalServiceClient(3, 6);
        $probePath = $peer['protocol'] === 'SOAP'
            ? '?wsdl'
            : (strtoupper((string) $peer['group_code']) === 'G6' ? '/hotels.php' : '/health');
        $probeUrl = rtrim($peer['base_url'], '/') . $probePath;
        $headers = !empty($peer['api_key'])
            ? (strtoupper((string) $peer['group_code']) === 'G6'
                ? ['Authorization: Bearer ' . $peer['api_key']]
                : ['X-API-Key: ' . $peer['api_key']])
            : [];
        $res = $client->request('GET', $probeUrl, null, $headers);

        $healthLabel = $res['ok'] ? 'ONLINE' : ($res['status'] === 504 ? 'TIMEOUT' : 'OFFLINE');
        $stmt = Database::getConnection()->prepare(
            'UPDATE external_services_registry SET last_health_status = ?, last_checked_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$healthLabel, $id]);

        return [
            'ok'         => $res['ok'],
            'group_code' => $peer['group_code'],
            'probe_url'  => $probeUrl,
            'http_code'  => $res['status'],
            'status'     => $healthLabel,
            'latency_ms' => $res['latency_ms'],
            'error'      => $res['error'],
        ];
    }

    public static function recentBookingLogs(?int $userId = null): array
    {
        $pdo = Database::getConnection();
        if ($userId !== null) {
            $stmt = $pdo->prepare(
                'SELECT * FROM external_booking_logs WHERE local_user_id = ? ORDER BY created_at DESC LIMIT 30'
            );
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        return $pdo->query(
            'SELECT * FROM external_booking_logs ORDER BY created_at DESC LIMIT 50'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
