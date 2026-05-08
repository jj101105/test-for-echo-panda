<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class FirebaseAuthController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();

        $redirect = '/';
        if ($user) {
            if ($user->role === 'artist') {
                $redirect = '/admin/dashboard';
            } elseif ($user->role === 'admin') {
                $redirect = Config::get('app.admin_url', env('FRONTEND_ADMIN_URL', 'http://127.0.0.1:8082/admin/dashboard'));
            }
        }

        return response()->json([
            'user' => $user,
            'role' => $user?->role,
            'redirect' => $redirect,
        ]);
    }

    /**
     * Verify idToken and upsert user with provided userData (from frontend Firestore)
     * Accepts JSON: { idToken: string, userData: { name, email, role, firebase_uid } }
     */
    public function sync(Request $request)
    {
        $idToken = $request->input('idToken') ?? $request->bearerToken() ?? $request->header('X-ID-TOKEN');
        if (! $idToken) {
            return response()->json(['message' => 'Missing idToken'], 400);
        }

        try {
            $service = new \App\Services\FirebaseService();
            $verified = $service->verifyIdToken($idToken);
            $uid = $verified->claims()->get('sub');

            $userData = $request->input('userData', []);
            $email = $userData['email'] ?? $verified->claims()->get('email') ?? null;
            $name = $userData['name'] ?? $verified->claims()->get('name') ?? ($email ?? 'Unknown');
            $role = $userData['role'] ?? 'normal';

            $user = \App\Models\User::updateOrCreate(
                ['firebase_uid' => $uid],
                ['name' => $name, 'email' => $email, 'role' => $role]
            );

            $redirect = '/';
            if ($role === 'artist') {
                $redirect = '/admin/dashboard';
            } elseif ($role === 'admin') {
                $redirect = Config::get('app.admin_url', env('FRONTEND_ADMIN_URL', 'http://127.0.0.1:8082/admin/dashboard'));
            }

            return response()->json(['message' => 'synced', 'user' => $user, 'role' => $role, 'redirect' => $redirect]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'verification_failed', 'error' => $e->getMessage()], 401);
        }
    }
}
