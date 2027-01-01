<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/controllers/ConsumerController.php
 */

namespace App\Controllers;

use App\Consumers\ExternalRegistry;
use App\Consumers\HotelServiceAdapter;
use App\Consumers\RestaurantServiceAdapter;
use App\Consumers\TaxiServiceAdapter;
use App\Consumers\TourServiceAdapter;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

/**
 * Consumer Orchestrator exposing clean endpoints for Group 4's Provider Peer Registry
 * and the Separate Tourist Testing Web Page (/tourist/).
 */
class ConsumerController
{
    public function listPeers(Request $req): void
    {
        $domain = $req->queryParam('domain');
        $peers = ExternalRegistry::all($domain ? (string) $domain : null);
        Response::success($req, $peers, 'Peer service registry retrieved.', 200, ['total' => count($peers)]);
    }

    public function savePeer(Request $req): void
    {
        Auth::requireUser($req, ['ADMIN', 'MANAGER']);
        $v = (new Validator())
            ->required($req->body, ['domain', 'group_code', 'group_name', 'base_url'])
            ->inArray($req->body, 'domain', ['TOUR', 'HOTEL', 'RESTAURANT', 'TAXI'])
            ->inArray($req->body, 'protocol', ['REST_JSON', 'REST_XML', 'SOAP']);
        if ($v->fails()) {
            Response::error($req, 'Validation failed.', 400, 'VALIDATION_ERROR', $v->errors());
        }

        $id = ExternalRegistry::upsert($req->body);
        Response::success($req, ExternalRegistry::findById($id), 'Peer endpoint saved.', 201);
    }

    public function updatePeer(Request $req, array $params): void
    {
        Auth::requireUser($req, ['ADMIN', 'MANAGER']);
        $id = (int) ($params['id'] ?? 0);
        $existing = ExternalRegistry::findById($id);
        if (!$existing) {
            Response::error($req, 'Peer service not found.', 404, 'NOT_FOUND');
        }
        ExternalRegistry::update($id, array_merge($existing, $req->body));
        Response::success($req, ExternalRegistry::findById($id), 'Peer endpoint updated.');
    }

    public function deletePeer(Request $req, array $params): void
    {
        Auth::requireUser($req, ['ADMIN', 'MANAGER']);
        $id = (int) ($params['id'] ?? 0);
        ExternalRegistry::delete($id);
        Response::success($req, ['id' => $id], 'Peer endpoint removed.');
    }

    public function checkHealth(Request $req, array $params): void
    {
        Auth::requireUser($req, ['ADMIN', 'MANAGER']);
        $result = ExternalRegistry::checkHealth((int) ($params['id'] ?? 0));
        Response::success($req, $result, 'Peer health check completed.');
    }

    public function tours(Request $req): void
    {
        $group = $req->queryParam('group');
        $res = (new TourServiceAdapter())->listTours($group ? (string) $group : null, $req->query);
        Response::success($req, $res, $res['message']);
    }

    public function bookTour(Request $req): void
    {
        $user = Auth::requireUser($req);
        $res = (new TourServiceAdapter())->bookTicket(
            $req->input('target_group'),
            $req->body,
            (int) $user['id']
        );
        Response::success($req, $res, $res['message'], $res['ok'] ? 201 : 502);
    }

    public function hotels(Request $req): void
    {
        $group = $req->queryParam('group');
        $res = (new HotelServiceAdapter())->listHotels($group ? (string) $group : null, $req->query);
        Response::success($req, $res, $res['message']);
    }

    public function bookHotel(Request $req): void
    {
        $user = Auth::requireUser($req);
        $res = (new HotelServiceAdapter())->reserveRoom(
            $req->input('target_group'),
            $req->body,
            (int) $user['id']
        );
        Response::success($req, $res, $res['message'], $res['ok'] ? 201 : 502);
    }

    public function restaurants(Request $req): void
    {
        $group = $req->queryParam('group');
        $res = (new RestaurantServiceAdapter())->listRestaurants($group ? (string) $group : null, $req->query);
        Response::success($req, $res, $res['message']);
    }

    public function bookRestaurant(Request $req): void
    {
        $user = Auth::requireUser($req);
        $res = (new RestaurantServiceAdapter())->bookSeat(
            $req->input('target_group'),
            $req->body,
            (int) $user['id']
        );
        Response::success($req, $res, $res['message'], $res['ok'] ? 201 : 502);
    }

    public function taxis(Request $req): void
    {
        $group = (string) $req->queryParam('group', 'G4');
        $res = (new TaxiServiceAdapter())->listTaxis($group, $req->query);
        Response::success($req, $res, $res['message']);
    }

    public function bookTaxi(Request $req): void
    {
        $user = Auth::requireUser($req);
        $group = (string) $req->input('target_group', 'G4');
        try {
            $res = (new TaxiServiceAdapter())->orderTaxi($group, $req->body, (int) $user['id']);
            Response::success($req, $res, $res['message'], $res['ok'] ? 201 : 502);
        } catch (\RuntimeException $e) {
            $code = in_array($e->getCode(), [400, 404, 409], true) ? $e->getCode() : 500;
            Response::error($req, $e->getMessage(), $code, 'TAXI_BOOKING_ERROR');
        }
    }

    public function logs(Request $req): void
    {
        $user = Auth::requireUser($req);
        $scopedUserId = in_array($user['role'], ['ADMIN', 'MANAGER'], true) ? null : (int) $user['id'];
        Response::success($req, ExternalRegistry::recentBookingLogs($scopedUserId), 'External booking logs retrieved.');
    }
}
