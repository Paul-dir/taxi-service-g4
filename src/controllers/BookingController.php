<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/controllers/BookingController.php
 */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Booking;
use RuntimeException;

class BookingController
{
    public function index(Request $req): void
    {
        $ctx = Auth::requireUserOrClient($req);
        $scope = ['status' => $req->queryParam('status')];

        if ($ctx['user']) {
            $role = $ctx['user']['role'];
            if ($role === 'CUSTOMER') {
                $scope['user_id'] = (int) $ctx['user']['id'];
            } elseif ($role === 'DRIVER') {
                $scope['driver_user_id'] = (int) $ctx['user']['id'];
            }
        } elseif ($ctx['client']) {
            $scope['api_client_id'] = (int) $ctx['client']['id'];
        }

        $items = Booking::all($scope);
        Response::success($req, $items, 'Bookings retrieved.', 200, ['total' => count($items)]);
    }

    public function show(Request $req, array $params): void
    {
        $ctx = Auth::requireUserOrClient($req);
        $booking = Booking::findByCode((string) ($params['code'] ?? ''));
        if (!$booking) {
            Response::error($req, 'Booking not found.', 404, 'NOT_FOUND');
        }

        if ($ctx['user'] && $ctx['user']['role'] === 'CUSTOMER' && (int) $booking['user_id'] !== (int) $ctx['user']['id']) {
            Response::error($req, 'Access denied to this booking.', 403, 'FORBIDDEN');
        }
        if (!$ctx['user'] && $ctx['client'] && (int) $booking['api_client_id'] !== (int) $ctx['client']['id']) {
            Response::error($req, 'Access denied to this booking.', 403, 'FORBIDDEN');
        }

        Response::success($req, $booking, 'Booking retrieved.');
    }

    public function store(Request $req): void
    {
        $ctx = Auth::requireUserOrClient($req);

        $v = (new Validator())
            ->required($req->body, ['service_id', 'passenger_name', 'passenger_phone', 'pickup_location', 'dropoff_location', 'pickup_datetime'])
            ->dateTime($req->body, 'pickup_datetime')
            ->numericRange($req->body, 'passenger_count', 1, 30)
            ->numericRange($req->body, 'estimated_distance_km', 0.5, 2000);
        if ($v->fails()) {
            Response::error($req, 'Validation failed.', 400, 'VALIDATION_ERROR', $v->errors());
        }

        // Idempotency-Key support: prevent duplicate bookings on network retries
        $idemKey = trim((string) ($req->header('idempotency-key', '') ?? ''));
        $payload = $req->body;
        if ($idemKey !== '') {
            $safeRef = substr('IDEM:' . preg_replace('/[^a-zA-Z0-9_-]/', '', $idemKey), 0, 80);
            $existingRef = \App\Core\Database::getConnection()->prepare(
                'SELECT booking_code FROM bookings WHERE external_ref = ? LIMIT 1'
            );
            $existingRef->execute([$safeRef]);
            $prevCode = $existingRef->fetchColumn();
            if ($prevCode) {
                $existingBooking = Booking::findByCode((string) $prevCode);
                if ($existingBooking) {
                    $existingBooking['_links'] = [
                        'self'   => '/api/v1/bookings/' . $existingBooking['booking_code'],
                        'cancel' => '/api/v1/bookings/' . $existingBooking['booking_code'],
                    ];
                    if (!headers_sent()) {
                        header('X-Idempotency-Replayed: true');
                    }
                    Response::success($req, $existingBooking, 'Idempotent replay — existing booking returned.', 200);
                }
            }
            if (empty($payload['external_ref'])) {
                $payload['external_ref'] = $safeRef;
            }
        }

        try {
            $created = Booking::createTransactional(
                $payload,
                $ctx['user'] ? (int) $ctx['user']['id'] : null,
                $ctx['client'] ? (int) $ctx['client']['id'] : null
            );
            $created['_links'] = [
                'self'   => '/api/v1/bookings/' . $created['booking_code'],
                'cancel' => '/api/v1/bookings/' . $created['booking_code'],
                'status' => '/api/v1/bookings/' . $created['booking_code'] . '/status',
            ];
            Response::success($req, $created, 'Taxi booking created successfully.', 201);
        } catch (RuntimeException $e) {
            $code = $e->getCode();
            $http = in_array($code, [400, 404, 409], true) ? $code : 500;
            $errKey = $http === 409 ? 'DRIVER_UNAVAILABLE' : ($http === 404 ? 'NOT_FOUND' : 'BOOKING_ERROR');
            Response::error($req, $e->getMessage(), $http, $errKey);
        }
    }

    public function updateStatus(Request $req, array $params): void
    {
        $user = Auth::requireUser($req, ['ADMIN', 'MANAGER', 'DRIVER']);
        $code = (string) ($params['code'] ?? '');
        $booking = Booking::findByCode($code);
        if (!$booking) {
            Response::error($req, 'Booking not found.', 404, 'NOT_FOUND');
        }
        if ($user['role'] === 'DRIVER' && (int) $booking['driver_user_id'] !== (int) $user['id']) {
            Response::error($req, 'Drivers can only update their assigned trips.', 403, 'FORBIDDEN');
        }

        $status = strtoupper((string) $req->input('status', ''));
        if (!in_array($status, ['PENDING', 'CONFIRMED', 'ON_TRIP', 'COMPLETED', 'CANCELLED'], true)) {
            Response::error($req, 'Invalid booking status.', 400, 'VALIDATION_ERROR');
        }

        Booking::updateStatus($code, $status);
        Response::success($req, Booking::findByCode($code), 'Booking status updated.');
    }

    public function destroy(Request $req, array $params): void
    {
        $ctx = Auth::requireUserOrClient($req);
        $code = (string) ($params['code'] ?? '');
        $booking = Booking::findByCode($code);
        if (!$booking) {
            Response::error($req, 'Booking not found.', 404, 'NOT_FOUND');
        }

        $isAdmin = $ctx['user'] && in_array($ctx['user']['role'], ['ADMIN', 'MANAGER'], true);
        $isOwner = $ctx['user'] && (int) $booking['user_id'] === (int) $ctx['user']['id'];
        $isClient = $ctx['client'] && (int) $booking['api_client_id'] === (int) $ctx['client']['id'];
        if (!$isAdmin && !$isOwner && !$isClient) {
            Response::error($req, 'You cannot cancel this booking.', 403, 'FORBIDDEN');
        }

        if (in_array($booking['status'], ['COMPLETED', 'CANCELLED'], true)) {
            Response::error($req, 'Booking is already ' . $booking['status'] . '.', 409, 'INVALID_TRANSITION');
        }

        Booking::updateStatus($code, 'CANCELLED');
        Response::success($req, Booking::findByCode($code), 'Booking cancelled successfully.');
    }
}
