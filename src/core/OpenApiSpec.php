<?php
declare(strict_types=1);
/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/core/OpenApiSpec.php
 */

namespace App\Core;

/**
 * Generates an industry-standard OpenAPI 3.0.3 JSON specification dynamically
 * so peer groups and tools (Swagger UI, Postman, Insomnia) can import Group 4's API.
 */
class OpenApiSpec
{
    public static function build(string $baseUrl): array
    {
        return [
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'Group 4 — Taxi Service Management API',
                'version' => '1.1.0',
                'description' => 'Plain PHP 8 OOP RESTful API (JSON & XML) with SOAP/WSDL companion, HATEOAS links, ETag caching, Idempotency-Key booking safety, and CORS for Haramaya University SEng 4121 Tourism Ecosystem.',
                'contact' => ['name' => 'Group 4 (SEng 4121)'],
            ],
            'servers' => [
                ['url' => rtrim($baseUrl, '/') . '/api/v1', 'description' => 'Group 4 Live REST API v1'],
            ],
            'components' => [
                'securitySchemes' => [
                    'BearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'HexToken'],
                    'PeerApiKey' => ['type' => 'apiKey', 'in' => 'header', 'name' => 'X-API-Key'],
                ],
            ],
            'paths' => [
                '/health' => ['get' => ['summary' => 'Service health & database readiness', 'responses' => ['200' => ['description' => 'Healthy'], '503' => ['description' => 'DB unavailable']]]],
                '/meta' => ['get' => ['summary' => 'Self-describing API catalog', 'responses' => ['200' => ['description' => 'Catalog']]]],
                '/openapi.json' => ['get' => ['summary' => 'OpenAPI 3.0.3 contract', 'responses' => ['200' => ['description' => 'OpenAPI JSON']]]],
                '/auth/register' => ['post' => ['summary' => 'Register Customer or Driver account', 'responses' => ['201' => ['description' => 'Created'], '400' => ['description' => 'Validation error'], '409' => ['description' => 'Email exists']]]],
                '/auth/login' => ['post' => ['summary' => 'Authenticate and receive Bearer token', 'responses' => ['200' => ['description' => 'Token issued'], '401' => ['description' => 'Invalid credentials']]]],
                '/auth/logout' => ['post' => ['summary' => 'Revoke Bearer token & session', 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'Logged out']]]],
                '/auth/profile' => [
                    'get' => ['summary' => 'Get current user profile', 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'Profile']]],
                    'put' => ['summary' => 'Update current user profile', 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'Updated']]],
                ],
                '/services' => [
                    'get' => [
                        'summary' => 'List/search taxi service offerings (supports ETag/304, HATEOAS _links, ?format=xml)',
                        'parameters' => [
                            ['name' => 'city', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'vehicle_type', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'min_seats', 'in' => 'query', 'schema' => ['type' => 'integer']],
                            ['name' => 'max_price', 'in' => 'query', 'schema' => ['type' => 'number']],
                            ['name' => 'q', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'format', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['json', 'xml']]],
                        ],
                        'responses' => ['200' => ['description' => 'List of services'], '304' => ['description' => 'Not Modified']],
                    ],
                    'post' => ['summary' => 'Create taxi service offering', 'security' => [['BearerAuth' => []]], 'responses' => ['201' => ['description' => 'Created'], '403' => ['description' => 'Forbidden']]],
                ],
                '/services/{id}' => [
                    'get' => ['summary' => 'Get offering details (increments view_count)', 'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]], 'responses' => ['200' => ['description' => 'Service'], '404' => ['description' => 'Not found']]],
                    'put' => ['summary' => 'Update offering', 'security' => [['BearerAuth' => []]], 'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]], 'responses' => ['200' => ['description' => 'Updated']]],
                    'delete' => ['summary' => 'Archive offering', 'security' => [['BearerAuth' => []]], 'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]], 'responses' => ['200' => ['description' => 'Archived'], '409' => ['description' => 'Active bookings exist']]],
                ],
                '/vehicle-types' => [
                    'get' => ['summary' => 'List vehicle categories', 'responses' => ['200' => ['description' => 'Vehicle types']]],
                    'post' => ['summary' => 'Create vehicle category', 'security' => [['BearerAuth' => []]], 'responses' => ['201' => ['description' => 'Created']]],
                ],
                '/drivers' => [
                    'get' => ['summary' => 'List fleet drivers', 'responses' => ['200' => ['description' => 'Drivers']]],
                    'post' => ['summary' => 'Register driver', 'security' => [['BearerAuth' => []]], 'responses' => ['201' => ['description' => 'Created']]],
                ],
                '/availability' => ['get' => ['summary' => 'Check conflict-free taxis for a pickup time & passenger count', 'responses' => ['200' => ['description' => 'Available taxis']]]],
                '/fare-estimate' => ['post' => ['summary' => 'Estimate trip fare (accepts JSON or XML body)', 'responses' => ['200' => ['description' => 'Estimated fare'], '400' => ['description' => 'Validation error']]]],
                '/bookings' => [
                    'get' => ['summary' => 'List scoped bookings', 'security' => [['BearerAuth' => []], ['PeerApiKey' => []]], 'responses' => ['200' => ['description' => 'Bookings']]],
                    'post' => [
                        'summary' => 'Create transactional taxi booking (supports Idempotency-Key & 409 double-booking guard)',
                        'security' => [['BearerAuth' => []], ['PeerApiKey' => []]],
                        'parameters' => [['name' => 'Idempotency-Key', 'in' => 'header', 'required' => false, 'schema' => ['type' => 'string']]],
                        'responses' => ['201' => ['description' => 'Confirmed'], '200' => ['description' => 'Replayed idempotent booking'], '409' => ['description' => 'Driver unavailable']],
                    ],
                ],
                '/bookings/{code}' => [
                    'get' => ['summary' => 'Track booking by booking_code', 'security' => [['BearerAuth' => []], ['PeerApiKey' => []]], 'responses' => ['200' => ['description' => 'Booking']]],
                    'delete' => ['summary' => 'Cancel pending/confirmed booking', 'security' => [['BearerAuth' => []], ['PeerApiKey' => []]], 'responses' => ['200' => ['description' => 'Cancelled']]],
                ],
                '/stats/summary' => ['get' => ['summary' => 'Analytics & visitor usage summary', 'security' => [['BearerAuth' => []]], 'responses' => ['200' => ['description' => 'Stats']]]],
                '/consumer/peers' => ['get' => ['summary' => 'List registered peer group endpoints (G1-G9)', 'responses' => ['200' => ['description' => 'Peers']]]],
                '/consumer/tours' => ['get' => ['summary' => 'Proxy list tours from G1/G5/G9', 'responses' => ['200' => ['description' => 'Tours']]]],
                '/consumer/hotels' => ['get' => ['summary' => 'Proxy list hotels from G2/G6', 'responses' => ['200' => ['description' => 'Hotels']]]],
                '/consumer/restaurants' => ['get' => ['summary' => 'Proxy list restaurants from G3/G7', 'responses' => ['200' => ['description' => 'Restaurants']]]],
                '/consumer/taxis' => ['get' => ['summary' => 'Proxy list taxis from G4/G8', 'responses' => ['200' => ['description' => 'Taxis']]]],
            ],
        ];
    }
}
