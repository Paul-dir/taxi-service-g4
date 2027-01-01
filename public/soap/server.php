<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: public/soap/server.php
 */

/**
 * Group 4 — Taxi Service Management SOAP/WSDL Server Endpoint
 * WSDL URL:  http://<host>/soap/server.php?wsdl
 * Requires PHP ext-soap (enabled in XAMPP /opt/lampp/bin/php).
 */

$config = require dirname(__DIR__, 2) . '/config/env.php';
date_default_timezone_set($config['timezone']);
require_once dirname(__DIR__, 2) . '/src/autoload.php';

use App\Soap\TaxiSoapService;

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080';
$endpointUrl = $scheme . '://' . $host . '/soap/server.php';
$wsdlFile = __DIR__ . '/taxi_service.wsdl';

// Serve dynamic WSDL contract on ?wsdl or ?WSDL (or browser GET)
$queryUpper = strtoupper((string) ($_SERVER['QUERY_STRING'] ?? ''));
if (str_contains($queryUpper, 'WSDL') || (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET')) {
    header('Content-Type: text/xml; charset=UTF-8');
    $wsdl = (string) file_get_contents($wsdlFile);
    echo str_replace('__ENDPOINT_URL__', htmlspecialchars($endpointUrl, ENT_XML1, 'UTF-8'), $wsdl);
    exit;
}

if (!extension_loaded('soap')) {
    http_response_code(501);
    header('Content-Type: text/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><error>PHP ext-soap extension is not enabled. Run with /opt/lampp/bin/php.</error>';
    exit;
}

// Write resolved WSDL to a temp file so SoapServer validates the live endpoint URL
$tmpWsdl = sys_get_temp_dir() . '/g4_taxi_service_' . md5($endpointUrl) . '.wsdl';
file_put_contents($tmpWsdl, str_replace('__ENDPOINT_URL__', htmlspecialchars($endpointUrl, ENT_XML1, 'UTF-8'), (string) file_get_contents($wsdlFile)));

$server = new SoapServer($tmpWsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);
$server->setClass(TaxiSoapService::class);
$server->handle();
