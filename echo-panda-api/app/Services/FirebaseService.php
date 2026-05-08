<?php

namespace App\Services;

use Kreait\Firebase\Factory as FirebaseFactory;

class FirebaseService
{
    private $auth;
    private $database;

    public function __construct()
    {
        $credentials = env('FIREBASE_CREDENTIALS');
        $factory = (new FirebaseFactory())->withServiceAccount($credentials);
        $this->auth = $factory->createAuth();
        $this->database = $factory->createDatabase();
    }

    public function verifyIdToken(string $idToken)
    {
        return $this->auth->verifyIdToken($idToken);
    }

    public function getRoleFromFirestore(string $uid): ?string
    {
        try {
            $snapshot = $this->database->getReference('users/' . $uid)->getSnapshot();
            if (! $snapshot->exists()) {
                return null;
            }
            $data = $snapshot->getValue();
            return $data['role'] ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
