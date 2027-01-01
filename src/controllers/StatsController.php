<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/controllers/StatsController.php
 */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\Analytics;

class StatsController
{
    public function summary(Request $req): void
    {
        Auth::requireUser($req, ['ADMIN', 'MANAGER']);
        Response::success($req, Analytics::summary(), 'Analytics summary retrieved.');
    }
}
