<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/consumers/ExternalServiceClient.php
 */

namespace App\Consumers;

/**
 * Reusable PHP cURL REST Client for consuming peer group web services (Lab 2 evolution).
 * Supports JSON and XML responses, configurable timeouts, and clean error reporting.
 */
class ExternalServiceClient
{
    private int $connectTimeout;
    private int $timeout;

    public function __construct(?int $connectTimeout = null, ?int $timeout = null)
    {
        $cfg = require dirname(__DIR__, 2) . '/config/env.php';
        $this->connectTimeout = $connectTimeout ?? (int) ($cfg['http']['connect_timeout'] ?? 3);
        $this->timeout = $timeout ?? (int) ($cfg['http']['timeout'] ?? 5);
    }

    /**
     * Executes an HTTP request and returns a normalized associative result.
     *
     * @return array{ok:bool, status:int, latency_ms:int, data:mixed, raw:string, error:?string}
     */
    public function request(
        string $method,
        string $url,
        ?array $payload = null,
        array $headers = []
    ): array {
        $started = microtime(true);
        $ch = curl_init();

        $defaultHeaders = [
            'Accept: application/json, application/xml;q=0.9, */*;q=0.8',
            'X-Consumer-Group: G4',
        ];
        if ($payload !== null) {
            $defaultHeaders[] = 'Content-Type: application/json';
        }
        $mergedHeaders = array_merge($defaultHeaders, $headers);

        $opts = [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $mergedHeaders,
        ];

        if ($payload !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $errMsg = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        $latencyMs = max(1, (int) round((microtime(true) - $started) * 1000));

        if ($errno !== 0 || $raw === false) {
            return [
                'ok'         => false,
                'status'     => $errno === CURLE_OPERATION_TIMEDOUT ? 504 : 502,
                'latency_ms' => $latencyMs,
                'data'       => null,
                'raw'        => '',
                'error'      => $errMsg !== '' ? $errMsg : 'Peer service unreachable',
            ];
        }

        $parsed = self::decodeBody((string) $raw);

        return [
            'ok'         => $httpCode >= 200 && $httpCode < 300,
            'status'     => $httpCode,
            'latency_ms' => $latencyMs,
            'data'       => $parsed,
            'raw'        => (string) $raw,
            'error'      => ($httpCode >= 400) ? sprintf('Peer returned HTTP %d', $httpCode) : null,
        ];
    }

    public static function decodeBody(string $raw): mixed
    {
        $trimmed = ltrim($raw);
        if ($trimmed === '') {
            return null;
        }
        if (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) {
            $json = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $json;
            }
        }
        if (str_starts_with($trimmed, '<')) {
            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($trimmed);
            if ($xml !== false) {
                return json_decode((string) json_encode($xml), true);
            }
        }
        return ['raw_text' => substr($trimmed, 0, 500)];
    }
}
