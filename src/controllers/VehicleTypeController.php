<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\VehicleType;

class VehicleTypeController
{
    public function index(Request $req): void
    {
        $items = VehicleType::all();
        Response::success($req, $items, 'Vehicle types retrieved.', 200, ['total' => count($items)]);
    }

    public function store(Request $req): void
    {
        Auth::requireUser($req, ['ADMIN', 'MANAGER']);
        $v = (new Validator())
            ->required($req->body, ['name', 'seat_capacity'])
            ->numericRange($req->body, 'seat_capacity', 1, 60)
            ->numericRange($req->body, 'fare_multiplier', 0.5, 5.0);
        if ($v->fails()) {
            Response::error($req, 'Validation failed.', 400, 'VALIDATION_ERROR', $v->errors());
        }

        try {
            $id = VehicleType::create($req->body);
            Response::success($req, VehicleType::find($id), 'Vehicle type created.', 201);
        } catch (\PDOException $e) {
            Response::error($req, 'Vehicle type name already exists or invalid data.', 409, 'DUPLICATE_ENTRY');
        }
    }

    public function update(Request $req, array $params): void
    {
        Auth::requireUser($req, ['ADMIN', 'MANAGER']);
        $id = (int) ($params['id'] ?? 0);
        $existing = VehicleType::find($id);
        if (!$existing) {
            Response::error($req, 'Vehicle type not found.', 404, 'NOT_FOUND');
        }
        $merged = array_merge($existing, $req->body);
        VehicleType::update($id, $merged);
        Response::success($req, VehicleType::find($id), 'Vehicle type updated.');
    }

    public function destroy(Request $req, array $params): void
    {
        Auth::requireUser($req, ['ADMIN', 'MANAGER']);
        $id = (int) ($params['id'] ?? 0);
        if (!VehicleType::find($id)) {
            Response::error($req, 'Vehicle type not found.', 404, 'NOT_FOUND');
        }
        try {
            VehicleType::delete($id);
            Response::success($req, ['id' => $id], 'Vehicle type deleted.');
        } catch (\PDOException) {
            Response::error($req, 'Cannot delete vehicle type currently referenced by drivers or services.', 409, 'IN_USE');
        }
    }
}
