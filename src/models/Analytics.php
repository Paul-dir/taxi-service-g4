<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/models/Analytics.php
 */

namespace App\Models;

use App\Core\Database;
use PDO;

class Analytics
{
    public static function summary(): array
    {
        $pdo = Database::getConnection();

        $totals = $pdo->query(
            "SELECT
                (SELECT COUNT(*) FROM taxi_services WHERE is_active = 1) AS active_services,
                (SELECT COUNT(*) FROM drivers) AS total_drivers,
                (SELECT COUNT(*) FROM drivers WHERE status = 'AVAILABLE') AS available_drivers,
                (SELECT COUNT(*) FROM vehicle_types) AS vehicle_types,
                (SELECT COUNT(*) FROM bookings) AS total_bookings,
                (SELECT COALESCE(SUM(estimated_fare), 0) FROM bookings WHERE status <> 'CANCELLED') AS estimated_revenue,
                (SELECT COALESCE(SUM(view_count), 0) FROM taxi_services) AS total_service_views,
                (SELECT COUNT(*) FROM visitor_logs) AS total_api_requests,
                (SELECT COUNT(*) FROM external_booking_logs) AS total_outbound_calls"
        )->fetch(PDO::FETCH_ASSOC) ?: [];

        $byStatus = $pdo->query(
            'SELECT status, COUNT(*) AS count FROM bookings GROUP BY status ORDER BY count DESC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $byConsumerGroup = $pdo->query(
            'SELECT consumer_group, COUNT(*) AS hits, ROUND(AVG(latency_ms), 1) AS avg_latency_ms
             FROM visitor_logs
             GROUP BY consumer_group
             ORDER BY hits DESC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $topServices = $pdo->query(
            'SELECT s.id, s.title, s.city, s.view_count,
                    COUNT(b.id) AS booking_count
             FROM taxi_services s
             LEFT JOIN bookings b ON b.service_id = s.id
             GROUP BY s.id, s.title, s.city, s.view_count
             ORDER BY booking_count DESC, s.view_count DESC
             LIMIT 5'
        )->fetchAll(PDO::FETCH_ASSOC);

        $recentLogs = $pdo->query(
            'SELECT consumer_group, endpoint, http_method, response_code, latency_ms, visited_at
             FROM visitor_logs
             ORDER BY visited_at DESC
             LIMIT 12'
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'totals'            => $totals,
            'bookings_by_status'=> $byStatus,
            'hits_by_group'     => $byConsumerGroup,
            'top_services'      => $topServices,
            'recent_api_logs'   => $recentLogs,
        ];
    }
}
