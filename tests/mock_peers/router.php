<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: tests/mock_peers/router.php
 */

/**
 * LOCAL TEST MOCK ONLY — Simulates Peer Group Web Services (G1 Tour, G2 Hotel, G3 Restaurant, G8 Taxi)
 * so Group 4 can test every Service Consumer flow & Tourist Testing Page flow before peer groups go live.
 *
 * Usage:
 *   MOCK_GROUP=G1 /opt/lampp/bin/php -S 127.0.0.1:8081 tests/mock_peers/router.php
 *   (or run ./tests/mock_peers/start_mocks.sh to launch all 4 mock providers at once)
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key, X-Consumer-Group');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$group = strtoupper((string) (getenv('MOCK_GROUP') ?: 'G1'));
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = preg_replace('#^/api/v1#i', '', $path) ?: '/';
$path = '/' . trim($path, '/');

$rawBody = file_get_contents('php://input');
$body = ($rawBody !== false && trim($rawBody) !== '') ? (json_decode($rawBody, true) ?: []) : [];

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$catalog = [
    'G1' => [
        'name' => 'Mock Group 1 - Tour Management',
        'domain' => 'TOUR',
        'list_path' => '/tours',
        'book_path' => '/bookings',
        'prefix' => 'G1-MOCK-TOUR',
        'items' => [
            ['id' => 'TOUR-101', 'title' => 'Harar Jugol Old Town Walking Tour', 'city' => 'Harar', 'duration' => '4 hrs', 'price' => 850, 'currency' => 'ETB', 'available_seats' => 14],
            ['id' => 'TOUR-102', 'title' => 'Lake Haramaya & Aweday Market Trip', 'city' => 'Haramaya', 'duration' => '3 hrs', 'price' => 600, 'currency' => 'ETB', 'available_seats' => 20],
            ['id' => 'TOUR-103', 'title' => 'Dire Dawa Historic Railway Tour', 'city' => 'Dire Dawa', 'duration' => '5 hrs', 'price' => 1200, 'currency' => 'ETB', 'available_seats' => 10],
        ],
    ],
    'G2' => [
        'name' => 'Mock Group 2 - Hotel Management',
        'domain' => 'HOTEL',
        'list_path' => '/hotels',
        'book_path' => '/reservations',
        'prefix' => 'G2-MOCK-HTL',
        'items' => [
            ['id' => 'ROOM-201', 'hotel' => 'Ras Hotel Harar', 'room_type' => 'Deluxe Double', 'city' => 'Harar', 'price_per_night' => 2400, 'currency' => 'ETB', 'available_rooms' => 6],
            ['id' => 'ROOM-202', 'hotel' => 'Samrat Hotel Dire Dawa', 'room_type' => 'Executive Suite', 'city' => 'Dire Dawa', 'price_per_night' => 3600, 'currency' => 'ETB', 'available_rooms' => 4],
            ['id' => 'ROOM-203', 'hotel' => 'Haramaya Guest Lodge', 'room_type' => 'Standard Twin', 'city' => 'Haramaya', 'price_per_night' => 1500, 'currency' => 'ETB', 'available_rooms' => 9],
        ],
    ],
    'G3' => [
        'name' => 'Mock Group 3 - Restaurant Management',
        'domain' => 'RESTAURANT',
        'list_path' => '/restaurants',
        'book_path' => '/reservations',
        'prefix' => 'G3-MOCK-RST',
        'items' => [
            ['id' => 'REST-301', 'name' => 'Reeyot Traditional Restaurant', 'city' => 'Harar', 'cuisine' => 'Ethiopian Cultural', 'avg_price' => 420, 'rating' => 4.8, 'open_tables' => 7],
            ['id' => 'REST-302', 'name' => 'Kezira Spice & Grill', 'city' => 'Dire Dawa', 'cuisine' => 'Grill & Continental', 'avg_price' => 550, 'rating' => 4.6, 'open_tables' => 5],
            ['id' => 'REST-303', 'name' => 'Jugol Heritage Coffee & Bistro', 'city' => 'Harar', 'cuisine' => 'Coffee & Snacks', 'avg_price' => 220, 'rating' => 4.9, 'open_tables' => 11],
        ],
    ],
    'G8' => [
        'name' => 'Mock Group 8 - Taxi Service (Peer Competitor)',
        'domain' => 'TAXI',
        'list_path' => '/services',
        'book_path' => '/bookings',
        'prefix' => 'G8-MOCK-TX',
        'items' => [
            ['id' => 801, 'title' => 'G8 Standard City Cab', 'city' => 'Harar', 'zone_route' => 'City Center', 'base_fare' => 170, 'per_km_rate' => 29, 'vehicle_type_name' => 'Sedan', 'seat_capacity' => 4],
            ['id' => 802, 'title' => 'G8 Airport Express Van', 'city' => 'Dire Dawa', 'zone_route' => 'Airport <-> Hotels', 'base_fare' => 300, 'per_km_rate' => 36, 'vehicle_type_name' => 'Minivan', 'seat_capacity' => 8],
        ],
    ],
];

if (!isset($catalog[$group])) {
    respond(['success' => false, 'error' => "Unknown mock group: $group"], 400);
}

$cfg = $catalog[$group];

if ($method === 'GET' && ($path === '/' || $path === '/health')) {
    respond([
        'success' => true,
        'provider' => $cfg['name'],
        'mock' => true,
        'domain' => $cfg['domain'],
        'status' => 'healthy',
        'timestamp' => date(DATE_ATOM),
    ]);
}

if ($method === 'GET' && $path === $cfg['list_path']) {
    respond([
        'success' => true,
        'provider' => $cfg['name'],
        'mock' => true,
        'data' => $cfg['items'],
    ]);
}

if ($method === 'POST' && $path === $cfg['book_path']) {
    $ref = sprintf('%s-%s', $cfg['prefix'], strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)));
    respond([
        'success' => true,
        'provider' => $cfg['name'],
        'mock' => true,
        'message' => 'Mock reservation confirmed successfully.',
        'data' => [
            'booking_code' => $ref,
            'status' => 'CONFIRMED',
            'received_payload' => $body,
            'confirmed_at' => date(DATE_ATOM),
        ],
    ], 201);
}

respond([
    'success' => false,
    'provider' => $cfg['name'],
    'error' => "Mock route not found: $method $path",
], 404);
