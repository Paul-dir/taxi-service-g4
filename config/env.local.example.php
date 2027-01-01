<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: config/env.local.example.php
 */

/**
 * Copy this file to config/env.local.php and fill in your local MySQL credentials.
 * config/env.local.php is git-ignored so credentials are never committed.
 */
return [
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => 3306,
    'DB_NAME' => 'taxi_service_db',
    'DB_USER' => 'g4taxi',
    'DB_PASS' => 'CHANGE_ME',
];
