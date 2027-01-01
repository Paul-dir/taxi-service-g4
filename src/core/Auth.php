<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/core/Auth.php
 */

namespace App\Core;

use PDO;

/**
 * Handles DB-backed Bearer Tokens, PHP Sessions, Peer Group API Keys, and RBAC checks.
 */
class Auth
{
    public static function issueToken(int $userId): string
    {
        $cfg = require dirname(__DIR__, 2) . '/config/env.php';
        $ttlHours = (int) ($cfg['auth']['token_ttl_hours'] ?? 24);

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);
        $expiresAt = date('Y-m-d H:i:s', time() + ($ttlHours * 3600));

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('INSERT INTO auth_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $tokenHash, $expiresAt]);

        return $plainToken;
    }

    public static function revokeToken(?string $plainToken): void
    {
        if (!$plainToken) {
            return;
        }
        $tokenHash = hash('sha256', $plainToken);
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM auth_tokens WHERE token_hash = ?');
        $stmt->execute([$tokenHash]);
    }

    public static function user(Request $req): ?array
    {
        // 1. Check Bearer token first (preferred for REST API clients)
        // If an explicit Bearer token is supplied, never fall back to a browser session cookie
        // from a different portal/account (e.g. /tourist/ vs /provider/).
        $token = $req->bearerToken();
        if ($token !== null) {
            if ($token === '') {
                return null;
            }
            $hash = hash('sha256', $token);
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                'SELECT u.id, u.full_name, u.email, u.phone, u.role, u.professional_details, u.is_active
                 FROM auth_tokens t
                 INNER JOIN users u ON u.id = t.user_id
                 WHERE t.token_hash = ? AND t.expires_at > NOW() AND u.is_active = 1
                 LIMIT 1'
            );
            $stmt->execute([$hash]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        }

        // 2. Fallback to PHP session only when no Bearer token header is present
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user_id'])) {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                'SELECT id, full_name, email, phone, role, professional_details, is_active
                 FROM users WHERE id = ? AND is_active = 1 LIMIT 1'
            );
            $stmt->execute([(int) $_SESSION['user_id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
        }

        return null;
    }

    public static function apiClient(Request $req): ?array
    {
        $apiKey = $req->apiKey();
        if (!$apiKey) {
            return null;
        }
        $hash = hash('sha256', $apiKey);
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id, group_code, client_name, is_active
             FROM api_clients
             WHERE api_key_hash = ? AND is_active = 1
             LIMIT 1'
        );
        $stmt->execute([$hash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function requireUser(Request $req, array $allowedRoles = []): array
    {
        $user = self::user($req);
        if (!$user) {
            Response::error($req, 'Authentication required. Provide a valid Bearer token or log in.', 401, 'UNAUTHORIZED');
        }
        if (!empty($allowedRoles) && !in_array($user['role'], $allowedRoles, true)) {
            Response::error($req, 'You do not have permission for this action.', 403, 'FORBIDDEN');
        }
        return $user;
    }

    /**
     * Allows either an authenticated user OR a registered peer-group API client key.
     * Returns ['user' => ?array, 'client' => ?array].
     */
    public static function requireUserOrClient(Request $req): array
    {
        $user = self::user($req);
        $client = self::apiClient($req);
        if (!$user && !$client) {
            Response::error(
                $req,
                'Authentication required. Provide Bearer token or registered peer group X-API-Key header.',
                401,
                'UNAUTHORIZED'
            );
        }
        return ['user' => $user, 'client' => $client];
    }
}
