<?php
declare(strict_types=1);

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
