<?php

namespace App\Services;

use App\Models\User;
use App\Models\Notification;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushNotificationService
{
    private ?string $accessToken = null;
    private ?int $tokenExpiresAt = null;

    /**
     * Send push notification to a specific user.
     */
    public function sendToUser(int $userId, string $title, string $body, array $data = [], ?int $condominiumId = null): void
    {
        $user = User::find($userId);
        if (!$user) return;

        // Always save in-app notification
        Notification::create([
            'user_id' => $userId,
            'condominium_id' => $condominiumId,
            'title' => $title,
            'body' => $body,
            'type' => $data['type'] ?? 'general',
            'data' => $data,
        ]);

        // Send FCM push only if token exists
        if ($user->fcm_token) {
            $this->sendFcm($user->fcm_token, $title, $body, $data);
        }
    }

    /**
     * Send push notification to ALL residents of a condominium.
     */
    public function sendToCondominium(int $condominiumId, string $title, string $body, array $data = []): void
    {
        $users = User::whereHas('profiles', function ($q) use ($condominiumId) {
            $q->where('condominium_id', $condominiumId);
        })->get();

        foreach ($users as $user) {
            Notification::create([
                'user_id' => $user->id,
                'condominium_id' => $condominiumId,
                'title' => $title,
                'body' => $body,
                'type' => $data['type'] ?? 'general',
                'data' => $data,
            ]);

            if ($user->fcm_token) {
                $this->sendFcm($user->fcm_token, $title, $body, $data);
            }
        }
    }

    /**
     * Send push notification to residents of a specific unit.
     */
    public function sendToUnit(int $unitId, string $title, string $body, array $data = [], ?int $condominiumId = null): void
    {
        $users = User::whereHas('profiles', function ($q) use ($unitId) {
            $q->where('unit_id', $unitId)->where('role', 'resident');
        })->get();

        foreach ($users as $user) {
            Notification::create([
                'user_id' => $user->id,
                'condominium_id' => $condominiumId,
                'title' => $title,
                'body' => $body,
                'type' => $data['type'] ?? 'general',
                'data' => $data,
            ]);

            if ($user->fcm_token) {
                $this->sendFcm($user->fcm_token, $title, $body, $data);
            }
        }
    }

    /**
     * Send FCM push notification via HTTP v1 API.
     */
    private function sendFcm(string $token, string $title, string $body, array $data = []): void
    {
        try {
            $accessToken = $this->getAccessToken();
            if (!$accessToken) return;

            $credentialsPath = base_path('firebase-credentials.json');
            $credentials = json_decode(file_get_contents($credentialsPath), true);
            $projectId = $credentials['project_id'];

            $response = Http::withToken($accessToken)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => array_map('strval', $data),
                        'android' => [
                            'priority' => 'high',
                            'notification' => [
                                'sound' => 'default',
                                'channel_id' => 'condolink_notifications',
                            ],
                        ],
                    ],
                ]);

            if ($response->failed()) {
                Log::warning('FCM send failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'token_prefix' => substr($token, 0, 20) . '...',
                ]);
            }
        } catch (\Exception $e) {
            Log::error('FCM send error: ' . $e->getMessage());
        }
    }

    /**
     * Get OAuth2 access token for FCM v1 API using service account credentials.
     */
    private function getAccessToken(): ?string
    {
        // Return cached token if still valid
        if ($this->accessToken && $this->tokenExpiresAt && time() < $this->tokenExpiresAt - 60) {
            return $this->accessToken;
        }

        try {
            $credentialsPath = base_path('firebase-credentials.json');

            if (!file_exists($credentialsPath)) {
                Log::error('Firebase credentials file not found: ' . $credentialsPath);
                return null;
            }

            $credentials = new ServiceAccountCredentials(
                'https://www.googleapis.com/auth/firebase.messaging',
                json_decode(file_get_contents($credentialsPath), true)
            );

            $token = $credentials->fetchAuthToken();

            $this->accessToken = $token['access_token'] ?? null;
            $this->tokenExpiresAt = time() + ($token['expires_in'] ?? 3600);

            return $this->accessToken;
        } catch (\Exception $e) {
            Log::error('FCM getAccessToken error: ' . $e->getMessage());
            return null;
        }
    }
}
