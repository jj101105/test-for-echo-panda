<?php

use App\Http\Controllers\FirebaseAuthController;
use App\Http\Middleware\VerifyFirebaseToken;
use Illuminate\Support\Facades\Route;

Route::post('/auth/firebase', [FirebaseAuthController::class, 'me'])->middleware(VerifyFirebaseToken::class);
// Public sync endpoint: frontend fetches Firestore user doc and posts it + idToken here
Route::post('/auth/sync', [FirebaseAuthController::class, 'sync']);
