<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: tests/core_self_test.php
 */

/**
 * Self-test suite verifying Group 4's Plain-PHP OOP Core, Router, Validator,
 * XML serializer, Fare calculator, and Consumer payload decoding — no DB required.
 */

require_once dirname(__DIR__) . '/src/autoload.php';

use App\Consumers\ExternalServiceClient;
use App\Core\OpenApiSpec;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Validator;
use App\Models\Booking;
use App\Models\TaxiService;

$passed = 0;
$failed = 0;

function check(string $name, bool $cond, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        echo "[PASS] $name" . PHP_EOL;
        $passed++;
    } else {
        echo "[FAIL] $name" . ($detail ? " — $detail" : '') . PHP_EOL;
        $failed++;
    }
}

// 1. Router dynamic parameter extraction
$router = new Router();
$router->get('/services/{id}', fn() => 'ok');
$router->patch('/bookings/{code}/status', fn() => 'status');
$m1 = $router->match('GET', '/services/42');
check('Router matches GET /services/{id}', $m1 !== null && ($m1['params']['id'] ?? '') === '42');
$m2 = $router->match('PATCH', '/bookings/TX-G4-20261221-0001/status');
check('Router matches PATCH /bookings/{code}/status', $m2 !== null && ($m2['params']['code'] ?? '') === 'TX-G4-20261221-0001');
check('Router rejects wrong HTTP method', $router->match('DELETE', '/services/42') === null);

// 2. Validator rules
$v = (new Validator())
    ->required(['email' => 'bad', 'password' => '123'], ['email', 'password', 'full_name'])
    ->email(['email' => 'bad'], 'email')
    ->minLength(['password' => '123'], 'password', 6);
check('Validator catches missing, email, and minLength errors', $v->fails() && count($v->errors()) === 3);

$vOk = (new Validator())
    ->required(['email' => 'a@b.com', 'fare' => 150], ['email', 'fare'])
    ->email(['email' => 'a@b.com'], 'email')
    ->numericRange(['fare' => 150], 'fare', 0, 1000);
check('Validator accepts valid input', !$vOk->fails());

// 3. XML serialization (Lab 2 compatibility)
$xml = Response::toXml([
    'success' => true,
    'items' => [['id' => 1, 'title' => 'Sedan & AC']],
], 'response');
$parsedXml = simplexml_load_string($xml);
check('Response::toXml outputs well-formed escaped XML', $parsedXml !== false && (string) $parsedXml->items->item->title === 'Sedan & AC');

// 4. Fare calculation & Booking code format
$fare = TaxiService::calculateFare(150.0, 26.0, 18.5, 1.0);
check('TaxiService::calculateFare sedan 18.5km = 631.00', $fare === 631.00, "got $fare");
$suvFare = TaxiService::calculateFare(250.0, 32.0, 52.0, 1.35);
check('TaxiService::calculateFare SUV 52km x1.35 = 2583.90', $suvFare === 2583.90, "got $suvFare");
$code = Booking::generateCode();
check('Booking::generateCode matches TX-G4-YYYYMMDD-XXXX', (bool) preg_match('/^TX-G4-\d{8}-[A-F0-9]{4}$/', $code), "got $code");

// 5. ExternalServiceClient body decoder (JSON + XML)
$decodedJson = ExternalServiceClient::decodeBody('{"success":true,"data":[{"id":1}]}');
check('ExternalServiceClient decodes JSON', is_array($decodedJson) && $decodedJson['success'] === true);
$decodedXml = ExternalServiceClient::decodeBody('<tours><tour><id>7</id><name>Jugol</name></tour></tours>');
check('ExternalServiceClient decodes XML', is_array($decodedXml) && ($decodedXml['tour']['name'] ?? '') === 'Jugol');

// 6. HEAD routing & XML request body parsing (chap 2-REST)
check('Router matches HEAD on GET route', $router->match('HEAD', '/services/9') !== null);
$xmlBody = Request::parseXmlBody('<request><service_id>1</service_id><distance_km>18.5</distance_km></request>');
check('Request::parseXmlBody parses XML body', is_array($xmlBody) && ($xmlBody['service_id'] ?? '') === '1' && ($xmlBody['distance_km'] ?? '') === '18.5');

// 7. OpenAPI 3.0.3 spec integrity
$spec = OpenApiSpec::build('http://127.0.0.1:8080');
check('OpenApiSpec::build outputs valid 3.0.3 spec', ($spec['openapi'] ?? '') === '3.0.3' && isset($spec['paths']['/bookings']['post']) && isset($spec['paths']['/services']['get']));

echo PHP_EOL . sprintf('Summary: %d passed, %d failed', $passed, $failed) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
