<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/consumers/BaseDomainAdapter.php
 */

namespace App\Consumers;

use App\Core\Logger;

/**
 * Base domain adapter translating heterogeneous peer group payloads (REST JSON, REST XML, SOAP)
 * into a uniform array contract for Group 4's UI & API.
 */
abstract class BaseDomainAdapter
{
    protected ExternalServiceClient $http;
    protected string $domain;

    public function __construct(string $domain)
    {
        $this->domain = strtoupper($domain);
        $this->http = new ExternalServiceClient();
    }

    protected function resolvePeer(?string $preferredGroup): ?array
    {
        if ($preferredGroup) {
            $peer = ExternalRegistry::findByGroup($preferredGroup);
            if ($peer && $peer['domain'] === $this->domain) {
                return $peer;
            }
        }
        $peers = ExternalRegistry::all($this->domain);
        foreach ($peers as $p) {
            if ((int) $p['is_enabled'] === 1) {
                return $p;
            }
        }
        return null;
    }

    protected function buildHeaders(array $peer): array
    {
        $headers = [];
        if (!empty($peer['api_key'])) {
            $headers[] = 'X-API-Key: ' . $peer['api_key'];
        }
        return $headers;
    }

    protected function fetchList(string $preferredGroup, string $path, array $query = [], string $soapOp = 'list'): array
    {
        $peer = $this->resolvePeer($preferredGroup);
        if (!$peer) {
            return [
                'source'   => 'UNCONFIGURED',
                'online'   => false,
                'items'    => [],
                'message'  => sprintf('No enabled %s provider group configured in registry.', $this->domain),
            ];
        }

        if ($peer['protocol'] === 'SOAP') {
            $res = SoapBridge::call($peer['base_url'], $soapOp, $query);
            return [
                'source'  => $peer['group_code'] . ' (SOAP)',
                'online'  => $res['ok'],
                'items'   => $res['ok'] ? $this->extractItems($res['data']) : [],
                'message' => $res['ok'] ? 'Loaded from ' . $peer['group_name'] : $res['error'],
                'status'  => $res['status'],
            ];
        }

        $url = rtrim($peer['base_url'], '/') . '/' . ltrim($path, '/');
        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }
        $res = $this->http->request('GET', $url, null, $this->buildHeaders($peer));

        return [
            'source'     => $peer['group_code'],
            'group_name' => $peer['group_name'],
            'url'        => $url,
            'online'     => $res['ok'],
            'status'     => $res['status'],
            'latency_ms' => $res['latency_ms'],
            'items'      => $res['ok'] ? $this->extractItems($res['data']) : [],
            'message'    => $res['ok']
                ? sprintf('Loaded live data from %s (%d ms)', $peer['group_name'], $res['latency_ms'])
                : sprintf('%s is currently offline or unreachable (%s). Configure its live URL in Provider -> Peer Services.', $peer['group_name'], $res['error']),
        ];
    }

    protected function submitBooking(?string $preferredGroup, string $path, array $payload, ?int $userId, string $soapOp = 'book'): array
    {
        $peer = $this->resolvePeer($preferredGroup);
        if (!$peer) {
            return ['ok' => false, 'status' => 502, 'message' => sprintf('No enabled %s provider configured.', $this->domain)];
        }

        if ($peer['protocol'] === 'SOAP') {
            $res = SoapBridge::call($peer['base_url'], $soapOp, $payload);
            $remoteRef = $this->extractRef($res['data']);
            Logger::logExternalBooking(
                (int) $peer['id'],
                $peer['group_code'],
                $userId,
                $this->domain,
                $remoteRef,
                $res['status'],
                $res['ok'] ? 'CONFIRMED' : 'FAILED',
                $payload,
                (string) json_encode($res['data'] ?? $res['error'])
            );
            return [
                'ok'                 => $res['ok'],
                'source'             => $peer['group_code'],
                'status'             => $res['status'],
                'remote_booking_ref' => $remoteRef,
                'data'               => $res['data'],
                'message'            => $res['ok'] ? 'Booked via SOAP provider ' . $peer['group_code'] : (string) $res['error'],
            ];
        }

        $url = rtrim($peer['base_url'], '/') . '/' . ltrim($path, '/');
        $res = $this->http->request('POST', $url, $payload, $this->buildHeaders($peer));
        $remoteRef = $this->extractRef($res['data']);

        Logger::logExternalBooking(
            (int) $peer['id'],
            $peer['group_code'],
            $userId,
            $this->domain,
            $remoteRef,
            $res['status'],
            $res['ok'] ? 'CONFIRMED' : 'FAILED',
            $payload,
            substr($res['raw'] !== '' ? $res['raw'] : (string) $res['error'], 0, 1000)
        );

        return [
            'ok'                 => $res['ok'],
            'source'             => $peer['group_code'],
            'url'                => $url,
            'status'             => $res['status'],
            'remote_booking_ref' => $remoteRef,
            'data'               => $res['data'],
            'message'            => $res['ok']
                ? sprintf('Booking submitted to %s', $peer['group_name'])
                : sprintf('Could not complete booking with %s (%s).', $peer['group_name'], $res['error']),
        ];
    }

    protected function extractItems(mixed $data): array
    {
        if (!is_array($data)) {
            return [];
        }
        if (isset($data['data']) && is_array($data['data'])) {
            return array_values($data['data']);
        }
        if (array_is_list($data)) {
            return $data;
        }
        foreach (['items', 'services', 'tours', 'places', 'hotels', 'rooms', 'restaurants', 'taxis', 'results'] as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                return array_values($data[$key]);
            }
        }
        return [$data];
    }

    protected function extractRef(mixed $data): ?string
    {
        if (!is_array($data)) {
            return null;
        }
        $pool = isset($data['data']) && is_array($data['data']) ? $data['data'] : $data;
        foreach (['booking_code', 'booking_ref', 'reservation_code', 'reference', 'ticket_id', 'id'] as $key) {
            if (!empty($pool[$key])) {
                return (string) $pool[$key];
            }
        }
        return null;
    }
}
