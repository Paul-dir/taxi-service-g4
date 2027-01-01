<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/controllers/TaxiServiceController.php
 */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\TaxiService;
use App\Models\VehicleType;

class TaxiServiceController
{
    public function index(Request $req): void
    {
        $filters = [
            'city'             => $req->queryParam('city'),
            'vehicle_type'     => $req->queryParam('vehicle_type'),
            'min_seats'        => $req->queryParam('min_seats'),
            'max_price'        => $req->queryParam('max_price'),
            'q'                => $req->queryParam('q'),
            'available_only'   => $req->queryParam('available_only') === '1',
            'include_inactive' => $req->queryParam('include_inactive') === '1',
        ];
        $items = TaxiService::search($filters);
        // Attach HATEOAS navigation links (REST Richardson Maturity Model Level 3)
        foreach ($items as &$item) {
            $sid = (int) $item['id'];
            $item['_links'] = [
                'self'           => '/api/v1/services/' . $sid,
                'fare_estimate'  => '/api/v1/fare-estimate',
                'availability'   => '/api/v1/availability?city=' . urlencode((string) $item['city']),
                'book'           => '/api/v1/bookings',
            ];
        }
        unset($item);

        // Conditional GET support via ETag / If-None-Match -> 304 Not Modified
        $etag = '"' . md5((string) json_encode($items)) . '"';
        $ifNoneMatch = trim((string) ($req->header('if-none-match', '') ?? ''));
        if (!headers_sent()) {
            header('ETag: ' . $etag);
            header('Cache-Control: public, max-age=15');
        }
        if ($req->method === 'GET' && $ifNoneMatch !== '' && $ifNoneMatch === $etag) {
            Response::$lastStatus['code'] = 304;
            Response::applyCorsHeaders();
            http_response_code(304);
            exit;
        }

        Response::success($req, $items, 'Taxi services retrieved successfully.', 200, ['total' => count($items), 'etag' => $etag]);
    }

    public function show(Request $req, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $service = TaxiService::find($id, true);
        if (!$service) {
            Response::error($req, 'Taxi service offering not found.', 404, 'NOT_FOUND');
        }
        $service['_links'] = [
            'self'          => '/api/v1/services/' . $id,
            'collection'    => '/api/v1/services',
            'fare_estimate' => '/api/v1/fare-estimate',
            'book'          => '/api/v1/bookings',
        ];
        Response::success($req, $service, 'Taxi service retrieved.');
    }

    public function store(Request $req): void
    {
        $user = Auth::requireUser($req, ['ADMIN', 'MANAGER', 'DRIVER']);

        $v = (new Validator())
            ->required($req->body, ['title', 'city', 'zone_route', 'vehicle_type_id', 'base_fare', 'per_km_rate'])
            ->numericRange($req->body, 'base_fare', 0)
            ->numericRange($req->body, 'per_km_rate', 0);
        if ($v->fails()) {
            Response::error($req, 'Validation failed.', 400, 'VALIDATION_ERROR', $v->errors());
        }

        if (!VehicleType::find((int) $req->input('vehicle_type_id'))) {
            Response::error($req, 'Selected vehicle_type_id does not exist.', 400, 'INVALID_VEHICLE_TYPE');
        }

        $id = TaxiService::create($req->body, (int) $user['id']);
        Response::success($req, TaxiService::find($id), 'Taxi service offering created.', 201);
    }

    public function update(Request $req, array $params): void
    {
        $user = Auth::requireUser($req, ['ADMIN', 'MANAGER', 'DRIVER']);
        $id = (int) ($params['id'] ?? 0);
        $existing = TaxiService::find($id);
        if (!$existing) {
            Response::error($req, 'Taxi service offering not found.', 404, 'NOT_FOUND');
        }
        if ($user['role'] === 'DRIVER' && (int) $existing['owner_user_id'] !== (int) $user['id']) {
            Response::error($req, 'Drivers can only update their own offerings.', 403, 'FORBIDDEN');
        }

        $merged = array_merge($existing, $req->body);
        $v = (new Validator())
            ->required($merged, ['title', 'city', 'zone_route', 'vehicle_type_id', 'base_fare', 'per_km_rate'])
            ->numericRange($merged, 'base_fare', 0)
            ->numericRange($merged, 'per_km_rate', 0);
        if ($v->fails()) {
            Response::error($req, 'Validation failed.', 400, 'VALIDATION_ERROR', $v->errors());
        }

        TaxiService::update($id, $merged);
        Response::success($req, TaxiService::find($id), 'Taxi service offering updated.');
    }

    public function destroy(Request $req, array $params): void
    {
        $user = Auth::requireUser($req, ['ADMIN', 'MANAGER', 'DRIVER']);
        $id = (int) ($params['id'] ?? 0);
        $existing = TaxiService::find($id);
        if (!$existing) {
            Response::error($req, 'Taxi service offering not found.', 404, 'NOT_FOUND');
        }
        if ($user['role'] === 'DRIVER' && (int) $existing['owner_user_id'] !== (int) $user['id']) {
            Response::error($req, 'Drivers can only delete their own offerings.', 403, 'FORBIDDEN');
        }
        if (TaxiService::hasActiveFutureBookings($id)) {
            Response::error($req, 'Cannot deactivate an offering with active future bookings.', 409, 'ACTIVE_BOOKINGS_EXIST');
        }

        TaxiService::softDelete($id);
        Response::success($req, ['id' => $id, 'is_active' => 0], 'Taxi service offering archived.');
    }

    public function availability(Request $req): void
    {
        $pickup = (string) $req->queryParam('pickup_time', date('Y-m-d H:i:s', time() + 3600));
        if (strtotime($pickup) === false) {
            Response::error($req, 'Invalid pickup_time format. Use YYYY-MM-DD HH:MM:SS.', 400, 'INVALID_DATETIME');
        }
        $city = $req->queryParam('city');
        $passengers = max(1, (int) $req->queryParam('passengers', 1));
        $vehicleType = $req->queryParam('vehicle_type');

        $available = TaxiService::findAvailable($pickup, $city ? (string) $city : null, $passengers, $vehicleType ? (string) $vehicleType : null);
        Response::success($req, $available, 'Available taxis retrieved.', 200, [
            'pickup_time' => date('Y-m-d H:i:s', (int) strtotime($pickup)),
            'passengers'  => $passengers,
            'total'       => count($available),
        ]);
    }

    public function fareEstimate(Request $req): void
    {
        $v = (new Validator())
            ->required($req->body, ['service_id', 'distance_km'])
            ->numericRange($req->body, 'distance_km', 0.5, 2000);
        if ($v->fails()) {
            Response::error($req, 'Validation failed.', 400, 'VALIDATION_ERROR', $v->errors());
        }

        $service = TaxiService::find((int) $req->input('service_id'));
        if (!$service) {
            Response::error($req, 'Taxi service offering not found.', 404, 'NOT_FOUND');
        }

        $distance = (float) $req->input('distance_km');
        $total = TaxiService::calculateFare(
            (float) $service['base_fare'],
            (float) $service['per_km_rate'],
            $distance,
            (float) $service['fare_multiplier']
        );

        Response::success($req, [
            'service_id'       => (int) $service['id'],
            'service_title'    => $service['title'],
            'vehicle_type'     => $service['vehicle_type_name'],
            'base_fare'        => (float) $service['base_fare'],
            'per_km_rate'      => (float) $service['per_km_rate'],
            'fare_multiplier'  => (float) $service['fare_multiplier'],
            'distance_km'      => $distance,
            'estimated_fare'   => $total,
            'currency'         => 'ETB',
        ], 'Fare estimate calculated.');
    }
}
