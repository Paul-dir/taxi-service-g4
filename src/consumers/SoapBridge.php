<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/consumers/SoapBridge.php
 */

namespace App\Consumers;

/**
 * Optional SOAP/WSDL Bridge (Lab 3 evolution using PHP ext-soap).
 * Allows Group 4 to consume peer groups that implement SOAP instead of REST.
 */
class SoapBridge
{
    /**
     * Calls a SOAP operation on a WSDL endpoint.
     *
     * @return array{ok:bool, status:int, data:mixed, error:?string}
     */
    public static function call(string $wsdlUrl, string $operation, array $params = [], int $timeout = 5): array
    {
        if (!extension_loaded('soap')) {
            return [
                'ok'     => false,
                'status' => 501,
                'data'   => null,
                'error'  => 'PHP ext-soap extension is not enabled on this server (run via XAMPP /opt/lampp/bin/php or enable php-soap).',
            ];
        }

        try {
            $client = new \SoapClient($wsdlUrl, [
                'connection_timeout' => $timeout,
                'exceptions'         => true,
                'cache_wsdl'         => WSDL_CACHE_NONE,
            ]);
            $result = $client->__soapCall($operation, [$params]);
            $asArray = json_decode((string) json_encode($result), true);
            return [
                'ok'     => true,
                'status' => 200,
                'data'   => $asArray,
                'error'  => null,
            ];
        } catch (\Throwable $e) {
            return [
                'ok'     => false,
                'status' => 502,
                'data'   => null,
                'error'  => 'SOAP call failed: ' . $e->getMessage(),
            ];
        }
    }
}
