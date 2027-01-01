<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/core/Request.php
 */

namespace App\Core;

/**
 * HTTP Request Abstraction — parses method, path, headers, query params, and JSON/form body.
 */
class Request
{
    public readonly string $method;
    public readonly string $path;
    public readonly array $query;
    public readonly array $headers;
    public readonly array $body;
    public readonly string $ip;
    public readonly float $startedAt;

    public function __construct(?string $method = null, ?string $path = null, ?array $query = null, ?array $headers = null, ?array $body = null)
    {
        $this->startedAt = microtime(true);
        $this->method = strtoupper($method ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $this->query = $query ?? $_GET;
        $this->ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $this->headers = $headers ?? $this->collectHeaders();
        $this->path = $this->normalizePath($path ?? $this->detectPath());
        $this->body = $body ?? $this->parseBody();
    }

    private function collectHeaders(): array
    {
        $out = [];
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                $out[strtolower($k)] = is_string($v) ? trim($v) : '';
            }
        }
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($k, 5)));
                $out[$name] ??= is_string($v) ? trim($v) : '';
            }
        }
        if (!isset($out['authorization']) && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $out['authorization'] = trim((string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
        }
        return $out;
    }

    private function detectPath(): string
    {
        // Supports ?route=/services query fallback for servers without mod_rewrite
        if (!empty($this->query['route']) && is_string($this->query['route'])) {
            return $this->query['route'];
        }

        $uriPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        // Strip common mount prefixes: .../api/v1/... or .../api/index.php/...
        if (preg_match('#/api/v1(/.*)?$#i', $uriPath, $m)) {
            return $m[1] ?? '/';
        }
        if (preg_match('#/api/index\.php(/.*)?$#i', $uriPath, $m)) {
            return $m[1] ?? '/';
        }
        if (preg_match('#/api(/.*)?$#i', $uriPath, $m)) {
            return $m[1] ?? '/';
        }
        return $uriPath;
    }

    private function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }

    private function parseBody(): array
    {
        if (in_array($this->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return [];
        }

        $contentType = strtolower($this->header('content-type', ''));
        $raw = file_get_contents('php://input');

        if ($raw !== false && trim($raw) !== '') {
            if (str_contains($contentType, 'application/json') || str_starts_with(ltrim($raw), '{') || str_starts_with(ltrim($raw), '[')) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
            if (str_contains($contentType, 'xml') || str_starts_with(ltrim($raw), '<')) {
                $parsedXml = self::parseXmlBody($raw);
                if (is_array($parsedXml)) {
                    return $parsedXml;
                }
            }
            if (str_contains($contentType, 'application/x-www-form-urlencoded')) {
                parse_str($raw, $parsed);
                if (is_array($parsed)) {
                    return $parsed;
                }
            }
        }

        return is_array($_POST) ? $_POST : [];
    }

    /**
     * Parses an incoming XML request body (e.g. text/xml or application/xml) into an array.
     */
    public static function parseXmlBody(string $raw): ?array
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if ($xml === false) {
            return null;
        }
        $decoded = json_decode((string) json_encode($xml), true);
        return is_array($decoded) ? $decoded : null;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = strtolower($name);
        return array_key_exists($key, $this->headers) ? $this->headers[$key] : $default;
    }

    public function bearerToken(): ?string
    {
        $auth = $this->header('authorization', '');
        if ($auth !== null && preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
            return trim($m[1]);
        }
        return null;
    }

    public function apiKey(): ?string
    {
        return $this->header('x-api-key');
    }

    public function consumerGroup(): string
    {
        $g = strtoupper(trim((string) ($this->header('x-consumer-group', 'WEB') ?? 'WEB')));
        return preg_match('/^[A-Z0-9_-]{1,16}$/', $g) ? $g : 'WEB';
    }

    public function queryParam(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    public function prefersXml(): bool
    {
        $format = strtolower((string) $this->queryParam('format', ''));
        if ($format === 'xml') {
            return true;
        }
        $accept = strtolower((string) ($this->header('accept', '') ?? ''));
        return str_contains($accept, 'application/xml') && !str_contains($accept, 'application/json');
    }

    public function latencyMs(): int
    {
        return max(1, (int) round((microtime(true) - $this->startedAt) * 1000));
    }
}
