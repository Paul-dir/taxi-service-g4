<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/controllers/DriverController.php
 */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Driver;

class DriverController
{
    public function index(Request $req): void
    {
        $items = Driver::all([
            'status'          => $req->queryParam('status'),
            'city'            => $req->queryParam('city'),
            'vehicle_type_id' => $req->queryParam('vehicle_type_id'),
        ]);
        Response::success($req, $items, 'Drivers retrieved.', 200, ['total' => count($items)]);
    }

    public function show(Request $req, array $params): void
    {
        $driver = Driver::find((int) ($params['id'] ?? 0));
        if (!$driver) {
            Response::error($req, 'Driver not found.', 404, 'NOT_FOUND');
        }
        Response::success($req, $driver, 'Driver retrieved.');
    }

    public function store(Request $req): void
    {
        Auth::requireUser($req, ['ADMIN', 'MANAGER']);
        $v = (new Validator())
            ->required($req->body, ['vehicle_type_id', 'full_name', 'phone', 'license_number', 'vehicle_plate', 'city'])
            ->inArray($req->body, 'status', ['AVAILABLE', 'ON_TRIP', 'OFFLINE', 'SUSPENDED']);
        if ($v->fails()) {
            Response::error($req, 'Validation failed.', 400, 'VALIDATION_ERROR', $v->errors());
        }

        try {
            $id = Driver::create($req->body);
            Response::success($req, Driver::find($id), 'Driver registered.', 201);
        } catch (\PDOException) {
            Response::error($req, 'License number or vehicle plate already exists.', 409, 'DUPLICATE_ENTRY');
        }
    }

    public function update(Request $req, array $params): void
    {
        Auth::requireUser($req, ['ADMIN', 'MANAGER']);
        $id = (int) ($params['id'] ?? 0);
        $existing = Driver::find($id);
        if (!$existing) {
            Response::error($req, 'Driver not found.', 404, 'NOT_FOUND');
        }
        $merged = array_merge($existing, $req->body);
        $v = (new Validator())
            ->required($merged, ['vehicle_type_id', 'full_name', 'phone', 'license_number', 'vehicle_plate', 'city'])
            ->inArray($merged, 'status', ['AVAILABLE', 'ON_TRIP', 'OFFLINE', 'SUSPENDED']);
        if ($v->fails()) {
            Response::error($req, 'Validation failed.', 400, 'VALIDATION_ERROR', $v->errors());
        }
        try {
            Driver::update($id, $merged);
            Response::success($req, Driver::find($id), 'Driver updated.');
        } catch (\PDOException) {
            Response::error($req, 'License number or vehicle plate already exists.', 409, 'DUPLICATE_ENTRY');
        }
    }

    public function updateStatus(Request $req, array $params): void
    {
        $user = Auth::requireUser($req, ['ADMIN', 'MANAGER', 'DRIVER']);
        $id = (int) ($params['id'] ?? 0);
        $driver = Driver::find($id);
        if (!$driver) {
            Response::error($req, 'Driver not found.', 404, 'NOT_FOUND');
        }
        if ($user['role'] === 'DRIVER' && (int) $driver['user_id'] !== (int) $user['id']) {
            Response::error($req, 'Drivers can only update their own status.', 403, 'FORBIDDEN');
        }
        $status = strtoupper((string) $req->input('status', ''));
        if (!in_array($status, ['AVAILABLE', 'ON_TRIP', 'OFFLINE', 'SUSPENDED'], true)) {
            Response::error($req, 'Invalid status value.', 400, 'VALIDATION_ERROR');
        }
        Driver::updateStatus($id, $status);
        Response::success($req, Driver::find($id), 'Driver status updated.');
    }
}
