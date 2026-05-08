<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\FirebaseService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class VerifyFirebaseToken
{
    public function handle(Request $request, Closure $next)
    {
        // Try several places for the Firebase ID token: Bearer header, request body, or X-ID-TOKEN header
        $idToken = $request->bearerToken() ?? $request->input('idToken') ?? $request->header('X-ID-TOKEN');
        if (! $idToken) {
            Log::warning('VerifyFirebaseToken: missing id token', ['ip' => $request->ip(), 'url' => $request->fullUrl()]);
            return response()->json(['message' => 'Missing Firebase ID token'], 401);
        }

        try {
            $service = new FirebaseService();
            $verified = $service->verifyIdToken($idToken);

            $uid = $verified->claims()->get('sub');
            $email = $verified->claims()->get('email') ?? null;
            $name = $verified->claims()->get('name') ?? $email ?? 'Unknown';

            $role = $service->getRoleFromFirestore($uid) ?? 'normal';

            $user = User::updateOrCreate(
                ['firebase_uid' => $uid],
                ['name' => $name, 'email' => $email, 'role' => $role]
            );

            Auth::login($user);
            $request->attributes->set('firebase_uid', $uid);
            $request->attributes->set('role', $role);

            Log::info('VerifyFirebaseToken: user synced', ['uid' => $uid, 'email' => $email, 'role' => $role, 'user_id' => $user->id]);
        } catch (\Throwable $e) {
            Log::error('VerifyFirebaseToken: token verification failed', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Invalid Firebase token', 'error' => $e->getMessage()], 401);
        }

        return $next($request);
    }
}
