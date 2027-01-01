<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/core/Database.php
 */

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Singleton PDO MySQL Database Wrapper with transaction helpers.
 */
class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $cfg = require dirname(__DIR__, 2) . '/config/database.php';

        try {
            self::$instance = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], $cfg['options']);
            return self::$instance;
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage(), 500, $e);
        }
    }

    public static function ping(): bool
    {
        try {
            self::getConnection()->query('SELECT 1');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
