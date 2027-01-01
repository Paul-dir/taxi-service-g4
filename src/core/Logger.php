<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/core/Logger.php
 */

namespace App\Core;

/**
 * Audit & Analytics Logger writing visitor_logs and external_booking_logs.
 * Fails silently on logging errors so business requests are never interrupted.
 */
class Logger
{
    public static function logVisit(Request $req, int $statusCode, ?int $apiClientId = null, ?string $consumerGroup = null): void
    {
        try {
            $pdo = Database::getConnection();
            $group = $consumerGroup ?? $req->consumerGroup();
            $stmt = $pdo->prepare(
                'INSERT INTO visitor_logs (api_client_id, consumer_group, endpoint, http_method, response_code, latency_ms, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $apiClientId,
                substr($group, 0, 20),
                substr('/api/v1' . $req->path, 0, 200),
                substr($req->method, 0, 10),
                $statusCode,
                $req->latencyMs(),
                substr($req->ip, 0, 45),
            ]);
        } catch (\Throwable) {
            // Non-blocking audit logging
        }
    }

    public static function logExternalBooking(
        ?int $registryId,
        string $targetGroup,
        ?int $localUserId,
        string $bookingType,
        ?string $remoteRef,
        ?int $httpStatus,
        string $status,
        array $requestPayload,
        string $responseExcerpt
    ): void {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                'INSERT INTO external_booking_logs
                 (registry_id, target_group, local_user_id, booking_type, remote_booking_ref, http_status, status, request_payload, response_excerpt)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $registryId,
                substr($targetGroup, 0, 10),
                $localUserId,
                $bookingType,
                $remoteRef ? substr($remoteRef, 0, 100) : null,
                $httpStatus,
                substr($status, 0, 30),
                substr((string) json_encode($requestPayload, JSON_UNESCAPED_SLASHES), 0, 2000),
                substr($responseExcerpt, 0, 2000),
            ]);
        } catch (\Throwable) {
            // Non-blocking audit logging
        }
    }
}
