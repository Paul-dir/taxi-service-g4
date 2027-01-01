<?php
declare(strict_types=1);

/*
 * GROUP NAME: Group 4
 * GROUP MEMBERS: Eden Sahlie (0347/15), Marta Tesema (0702/15),
 *                Pawulos Diriba (0864/15), Sinishaw Bezabih (0947/15),
 *                Yoseph Tadesse (1089/15)
 * COURSE: Web Services (SEng 4121) — Taxi Service Management System
 * FILE: src/controllers/AuthController.php
 */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\User;

class AuthController
{
    public function register(Request $req): void
    {
        $v = (new Validator())
            ->required($req->body, ['full_name', 'email', 'password'])
            ->email($req->body, 'email')
            ->minLength($req->body, 'password', 6)
            ->inArray($req->body, 'role', ['CUSTOMER', 'DRIVER']);

        if ($v->fails()) {
            Response::error($req, 'Validation failed.', 400, 'VALIDATION_ERROR', $v->errors());
        }

        if (User::findByEmail((string) $req->input('email'))) {
            Response::error($req, 'An account with this email already exists.', 409, 'EMAIL_EXISTS');
        }

        // Prevent public privilege escalation: only CUSTOMER or DRIVER allowed on self-signup
        $role = strtoupper((string) $req->input('role', 'CUSTOMER'));
        if (!in_array($role, ['CUSTOMER', 'DRIVER'], true)) {
            $role = 'CUSTOMER';
        }

        $userId = User::create([
            'full_name'            => $req->input('full_name'),
            'email'                => $req->input('email'),
            'password'             => $req->input('password'),
            'phone'                => $req->input('phone'),
            'role'                 => $role,
            'professional_details' => $req->input('professional_details'),
        ]);

        $token = Auth::issueToken($userId);
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['user_id'] = $userId;
        }

        Response::success($req, [
            'token' => $token,
            'user'  => User::findPublicById($userId),
        ], 'Account registered successfully.', 201);
    }

    public function login(Request $req): void
    {
        $v = (new Validator())
            ->required($req->body, ['email', 'password'])
            ->email($req->body, 'email');

        if ($v->fails()) {
            Response::error($req, 'Validation failed.', 400, 'VALIDATION_ERROR', $v->errors());
        }

        $user = User::findByEmail((string) $req->input('email'));
        if (!$user || !(bool) $user['is_active'] || !password_verify((string) $req->input('password'), $user['password_hash'])) {
            Response::error($req, 'Invalid email or password.', 401, 'INVALID_CREDENTIALS');
        }

        $token = Auth::issueToken((int) $user['id']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
        }

        Response::success($req, [
            'token' => $token,
            'user'  => User::findPublicById((int) $user['id']),
        ], 'Login successful.');
    }

    public function logout(Request $req): void
    {
        Auth::revokeToken($req->bearerToken());
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }
        Response::success($req, null, 'Logged out successfully.');
    }

    public function profile(Request $req): void
    {
        $user = Auth::requireUser($req);
        Response::success($req, $user, 'Profile retrieved.');
    }

    public function updateProfile(Request $req): void
    {
        $user = Auth::requireUser($req);
        $v = (new Validator())->required($req->body, ['full_name']);
        if ($v->fails()) {
            Response::error($req, 'Validation failed.', 400, 'VALIDATION_ERROR', $v->errors());
        }

        User::updateProfile((int) $user['id'], [
            'full_name'            => $req->input('full_name'),
            'phone'                => $req->input('phone', $user['phone']),
            'professional_details' => $req->input('professional_details', $user['professional_details']),
        ]);

        Response::success($req, User::findPublicById((int) $user['id']), 'Profile updated successfully.');
    }
}
