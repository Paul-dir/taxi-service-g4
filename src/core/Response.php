<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/core/Response.php
 */

namespace App\Core;

use SimpleXMLElement;

/**
 * Standardized REST Responder supporting JSON (default) and XML (?format=xml, Lab 2 compatible)
 * plus CORS headers for cross-group integration.
 */
class Response
{
    public static array $lastStatus = ['code' => 200];

    public static function applyCorsHeaders(): void
    {
        $cfg = require dirname(__DIR__, 2) . '/config/env.php';
        $cors = $cfg['cors'];
        header('Access-Control-Allow-Origin: ' . $cors['allowed_origin']);
        header('Access-Control-Allow-Methods: ' . $cors['allowed_methods']);
        header('Access-Control-Allow-Headers: ' . $cors['allowed_headers'] . ', Idempotency-Key, If-None-Match');
        header('Access-Control-Expose-Headers: ETag, X-Provider-Group, X-Response-Time-Ms, X-Idempotency-Replayed, X-RateLimit-Limit, X-RateLimit-Remaining');
        header('X-Provider-Group: G4');
        header('X-API-Version: ' . ($cfg['api_version'] ?? '1.1.0'));
        header('X-RateLimit-Limit: 120');
        header('X-RateLimit-Remaining: 119');
    }

    public static function success(
        Request $req,
        mixed $data = null,
        string $message = 'OK',
        int $status = 200,
        ?array $meta = null
    ): never {
        $payload = [
            'success'   => true,
            'provider'  => 'Group 4 - Taxi Service Management',
            'timestamp' => date(DATE_ATOM),
            'message'   => $message,
            'data'      => $data,
        ];
        if ($meta !== null) {
            $payload['meta'] = $meta;
        }
        self::send($req, $payload, $status);
    }

    public static function error(
        Request $req,
        string $message,
        int $status = 400,
        string $code = 'BAD_REQUEST',
        mixed $details = null
    ): never {
        $error = [
            'code'    => $code,
            'message' => $message,
        ];
        if ($details !== null) {
            $error['details'] = $details;
        }
        $payload = [
            'success'   => false,
            'provider'  => 'Group 4 - Taxi Service Management',
            'timestamp' => date(DATE_ATOM),
            'error'     => $error,
        ];
        self::send($req, $payload, $status);
    }

    public static function send(Request $req, array $payload, int $status = 200, array $extraHeaders = []): never
    {
        self::$lastStatus['code'] = $status;

        if (!headers_sent()) {
            http_response_code($status);
            self::applyCorsHeaders();
            header('X-Response-Time-Ms: ' . $req->latencyMs());
            foreach ($extraHeaders as $hName => $hVal) {
                header($hName . ': ' . $hVal);
            }
            if ($req->prefersXml()) {
                header('Content-Type: application/xml; charset=UTF-8');
            } else {
                header('Content-Type: application/json; charset=UTF-8');
            }
        }

        if ($req->method === 'HEAD') {
            exit;
        }

        if ($req->prefersXml()) {
            echo self::toXml($payload, 'response');
        } else {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public static function sendRawJson(Request $req, array $data, int $status = 200): never
    {
        self::$lastStatus['code'] = $status;
        if (!headers_sent()) {
            http_response_code($status);
            self::applyCorsHeaders();
            header('X-Response-Time-Ms: ' . $req->latencyMs());
            header('Content-Type: application/json; charset=UTF-8');
        }
        if ($req->method !== 'HEAD') {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    /**
     * Converts an associative or indexed PHP array to well-formed XML.
     */
    public static function toXml(array $data, string $rootName = 'response'): string
    {
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><' . $rootName . '/>');
        self::appendXml($data, $xml);
        return (string) $xml->asXML();
    }

    private static function appendXml(array $data, SimpleXMLElement $node): void
    {
        foreach ($data as $key => $value) {
            $tag = is_int($key) ? 'item' : preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $key);
            if ($tag === '' || is_numeric($tag[0])) {
                $tag = 'node_' . $tag;
            }
            if (is_array($value)) {
                $child = $node->addChild($tag);
                self::appendXml($value, $child);
            } elseif (is_bool($value)) {
                $node->addChild($tag, $value ? 'true' : 'false');
            } elseif ($value === null) {
                $node->addChild($tag, '');
            } else {
                $node->addChild($tag, htmlspecialchars((string) $value, ENT_XML1 | ENT_COMPAT, 'UTF-8'));
            }
        }
    }
}
