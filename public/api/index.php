<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: public/api/index.php
 */

/**
 * Group 4 — Taxi Service Management REST API Front Controller
 * Base URL: /api/v1/* (or /api/index.php?route=/services fallback)
 */

session_start();

$config = require dirname(__DIR__, 2) . '/config/env.php';
date_default_timezone_set($config['timezone']);

require_once dirname(__DIR__, 2) . '/src/autoload.php';

use App\Controllers\AuthController;
use App\Controllers\BookingController;
use App\Controllers\ConsumerController;
use App\Controllers\DriverController;
use App\Controllers\StatsController;
use App\Controllers\TaxiServiceController;
use App\Controllers\VehicleTypeController;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Core\OpenApiSpec;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

$req = new Request();

// Handle CORS preflight requests
if ($req->method === 'OPTIONS') {
    http_response_code(204);
    Response::applyCorsHeaders();
    exit;
}

// Log API visit at shutdown (non-blocking)
register_shutdown_function(static function () use ($req): void {
    if ($req->path !== '/health') {
        $client = null;
        try {
            $client = Auth::apiClient($req);
        } catch (\Throwable) {
        }
        Logger::logVisit(
            $req,
            Response::$lastStatus['code'],
            $client ? (int) $client['id'] : null,
            $client ? (string) $client['group_code'] : $req->consumerGroup()
        );
    }
});

// Global exception safety net (never leak raw stack traces)
set_exception_handler(static function (\Throwable $e) use ($req, $config): void {
    $msg = $config['debug'] ? $e->getMessage() : 'Internal server error.';
    Response::error($req, $msg, 500, 'SERVER_ERROR');
});

$router = new Router();

// --- Discovery & Health ---
$router->get('/', static function (Request $req) use ($config): void {
    Response::success($req, [
        'name'      => $config['app_name'],
        'version'   => $config['api_version'],
        'docs_url'  => '/docs/',
        'meta_url'  => '/api/v1/meta',
        'health_url'=> '/api/v1/health',
    ], 'Welcome to Group 4 Taxi Service Management API.');
});

$router->get('/health', static function (Request $req) use ($config): void {
    $dbOk = Database::ping();
    Response::success($req, [
        'provider'   => $config['app_name'],
        'group'      => $config['provider_code'],
        'version'    => $config['api_version'],
        'database'   => $dbOk ? 'connected' : 'unavailable',
        'protocols'  => ['REST_JSON', 'REST_XML'],
        'soap_ready' => extension_loaded('soap'),
    ], $dbOk ? 'Service is healthy.' : 'Database unavailable.', $dbOk ? 200 : 503);
});

$router->get('/openapi.json', static function (Request $req): void {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080';
    Response::sendRawJson($req, OpenApiSpec::build($scheme . '://' . $host));
});

$router->get('/meta', static function (Request $req) use ($config): void {
    Response::success($req, [
        'provider'    => $config['app_name'],
        'group_code'  => 'G4',
        'competitor'  => 'G8',
        'version'     => '1.1.0',
        'openapi_url' => '/api/v1/openapi.json',
        'wsdl_url'    => '/soap/server.php?wsdl',
        'features'    => ['REST_JSON', 'REST_XML', 'XML_REQUEST_BODY', 'SOAP_WSDL', 'HATEOAS_LINKS', 'ETAG_304', 'IDEMPOTENCY_KEY', 'CORS', 'RBAC'],
        'formats'     => ['json (default)', 'xml (?format=xml)'],
        'auth'        => ['Bearer Token (Authorization header)', 'Peer API Key (X-API-Key header)'],
        'endpoints'   => [
            'GET  /api/v1/health',
            'GET  /api/v1/meta',
            'POST /api/v1/auth/register',
            'POST /api/v1/auth/login',
            'POST /api/v1/auth/logout',
            'GET  /api/v1/auth/profile',
            'PUT  /api/v1/auth/profile',
            'GET  /api/v1/services',
            'GET  /api/v1/services/{id}',
            'POST /api/v1/services',
            'PUT  /api/v1/services/{id}',
            'DELETE /api/v1/services/{id}',
            'GET  /api/v1/vehicle-types',
            'GET  /api/v1/drivers',
            'PATCH /api/v1/drivers/{id}/status',
            'GET  /api/v1/availability',
            'POST /api/v1/fare-estimate',
            'GET  /api/v1/bookings',
            'GET  /api/v1/bookings/{code}',
            'POST /api/v1/bookings',
            'PATCH /api/v1/bookings/{code}/status',
            'DELETE /api/v1/bookings/{code}',
            'GET  /api/v1/stats/summary',
            'GET  /api/v1/consumer/peers',
            'GET  /api/v1/consumer/tours',
            'GET  /api/v1/consumer/hotels',
            'GET  /api/v1/consumer/restaurants',
            'GET  /api/v1/consumer/taxis',
        ],
    ], 'Self-describing API catalog.');
});

// --- Auth & Profile ---
$auth = new AuthController();
$router->post('/auth/register', [$auth, 'register']);
$router->post('/auth/login', [$auth, 'login']);
$router->post('/auth/logout', [$auth, 'logout']);
$router->get('/auth/profile', [$auth, 'profile']);
$router->put('/auth/profile', [$auth, 'updateProfile']);

// --- Taxi Services, Availability & Fare ---
$services = new TaxiServiceController();
$router->get('/services', [$services, 'index']);
$router->get('/services/{id}', [$services, 'show']);
$router->post('/services', [$services, 'store']);
$router->put('/services/{id}', [$services, 'update']);
$router->delete('/services/{id}', [$services, 'destroy']);
$router->get('/availability', [$services, 'availability']);
$router->post('/fare-estimate', [$services, 'fareEstimate']);

// --- Vehicle Types ---
$vehicles = new VehicleTypeController();
$router->get('/vehicle-types', [$vehicles, 'index']);
$router->post('/vehicle-types', [$vehicles, 'store']);
$router->put('/vehicle-types/{id}', [$vehicles, 'update']);
$router->delete('/vehicle-types/{id}', [$vehicles, 'destroy']);

// --- Drivers ---
$drivers = new DriverController();
$router->get('/drivers', [$drivers, 'index']);
$router->get('/drivers/{id}', [$drivers, 'show']);
$router->post('/drivers', [$drivers, 'store']);
$router->put('/drivers/{id}', [$drivers, 'update']);
$router->patch('/drivers/{id}/status', [$drivers, 'updateStatus']);

// --- Bookings ---
$bookings = new BookingController();
$router->get('/bookings', [$bookings, 'index']);
$router->get('/bookings/{code}', [$bookings, 'show']);
$router->post('/bookings', [$bookings, 'store']);
$router->patch('/bookings/{code}/status', [$bookings, 'updateStatus']);
$router->delete('/bookings/{code}', [$bookings, 'destroy']);

// --- Analytics ---
$stats = new StatsController();
$router->get('/stats/summary', [$stats, 'summary']);

// --- Consumer Adapters & Peer Registry ---
$consumer = new ConsumerController();
$router->get('/consumer/peers', [$consumer, 'listPeers']);
$router->post('/consumer/peers', [$consumer, 'savePeer']);
$router->put('/consumer/peers/{id}', [$consumer, 'updatePeer']);
$router->delete('/consumer/peers/{id}', [$consumer, 'deletePeer']);
$router->post('/consumer/peers/{id}/health', [$consumer, 'checkHealth']);

$router->get('/consumer/tours', [$consumer, 'tours']);
$router->post('/consumer/tours/book', [$consumer, 'bookTour']);
$router->get('/consumer/hotels', [$consumer, 'hotels']);
$router->post('/consumer/hotels/book', [$consumer, 'bookHotel']);
$router->get('/consumer/restaurants', [$consumer, 'restaurants']);
$router->post('/consumer/restaurants/book', [$consumer, 'bookRestaurant']);
$router->get('/consumer/taxis', [$consumer, 'taxis']);
$router->post('/consumer/taxis/book', [$consumer, 'bookTaxi']);
$router->get('/consumer/logs', [$consumer, 'logs']);

$router->dispatch($req);
