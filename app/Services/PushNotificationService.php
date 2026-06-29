<?php

namespace App\Services;

use App\Models\User;
use App\Models\Notification;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
class PushNotificationService
{
    private ?string $accessToken = null;
    private ?int $tokenExpiresAt = null;

    /**
     * Send push notification to a specific user.
     */
    public function sendToUser(int $userId, string $title, string $body, array $data = [], ?int $condominiumId = null): array
    {
        $user = User::find($userId);
        if (!$user)
            return ['success' => false, 'message' => 'User no encontrado'];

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
            return $this->sendFcm($user->fcm_token, $title, $body, $data);
        }

        return [
            'success' => false,
            'message' => 'User has no FCM token',
        ];
    }

    /**
     * Send push notification to ALL residents of a condominium.
     */
    public function sendToCondominium(int $condominiumId, string $title, string $body, array $data = []): void
    {
        $users = User::whereHas('profiles', function ($q) use ($condominiumId) {
            $q->where('condominium_id', $condominiumId)
            ;
        })
            ->where('id', '!=', auth()->id())
            ->get();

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

    /*
     // anterior
    private function sendFcm(string $token, string $title, string $body, array $data = []): void
    {
        try {
            $accessToken = $this->getAccessToken();
            if (!$accessToken)
                return;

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
                        'apns' => [
                            'headers' => [
                                'apns-priority' => '10', // Entrega inmediata
                            ],
                            'payload' => [
                                'aps' => [
                                    'sound' => 'default',
                                    'badge' => 1,
                                    'content-available' => 1, // Permite procesamiento en background
                                ],
                            ],
                        ],
                    ],
                ]);

            if ($response->failed()) {
                $responseBody = $response->json();
                $errorCode = $responseBody['error']['details'][0]['errorCode'] ?? '';
                $statusCode = $response->status();

                // Si el token es inválido o el dispositivo fue desregistrado, limpiar de la BD
                if ($statusCode === 404 || $errorCode === 'UNREGISTERED') {
                    User::where('fcm_token', $token)->update(['fcm_token' => null]);
                    Log::info('FCM token invalidado y limpiado', [
                        'token_prefix' => substr($token, 0, 20) . '...',
                    ]);
                } else {
                    Log::warning('FCM send failed', [
                        'status' => $statusCode,
                        'body' => $response->body(),
                        'token_prefix' => substr($token, 0, 20) . '...',
                    ]);
                }
            }

        } catch (\Exception $e) {
            Log::error('FCM send error: ' . $e->getMessage());
        }
    }
    */


    public function sendFcm(string $token, string $title, string $body, array $data = []): array
    {
        try {
            $accessToken = $this->getAccessToken();
            if (!$accessToken)
                return [];

            $credentialsPath = base_path('firebase-credentials.json');
            $credentials = json_decode(file_get_contents($credentialsPath), true);
            $projectId = $credentials['project_id'];

            // 1. Armar el payload base SIEMPRE con el formato HTTP v1
            $message = [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'sound' => 'default',
                        'channel_id' => 'condolink_notifications',
                    ],
                ],
                'apns' => [
                    'headers' => [
                        'apns-priority' => '10',
                    ],
                    'payload' => [
                        'aps' => [
                            'sound' => 'default',
                            'badge' => 1,
                            'content-available' => 1,
                        ],
                    ],
                ],
            ];

            // 2. CORRECCIÓN: Solo agregar 'data' si realmente hay datos. 
            // Si se envía, obligamos a que sea un objeto (JSON {}) convirtiéndolo a stdClass
            if (!empty($data)) {
                $message['data'] = (object) array_map('strval', $data);
            }

            $response = Http::withToken($accessToken)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => $message,
                ]);



            if ($response->failed()) {
                $responseBody = $response->json();
                $errorCode = $responseBody['error']['details'][0]['errorCode'] ?? $responseBody['error']['status'] ?? '';
                $statusCode = $response->status();

                // 3. CORRECCIÓN: Agregar INVALID_ARGUMENT a la lista de limpieza
                if ($statusCode === 404 || in_array($errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT'])) {
                    User::where('fcm_token', $token)->update(['fcm_token' => null]);
                    Log::info('FCM token inválido limpiado', [
                        'token' => substr($token, 0, 10) . '...',
                        'reason' => $errorCode
                    ]);
                } else {
                    Log::warning('FCM send failed', [
                        'status' => $statusCode,
                        'error' => $responseBody,
                    ]);
                }

                return [
                    'success' => $response->successful(),
                    'status' => $response->status(),
                    'firebase_project_id' => $projectId,
                    'firebase_response' => $response->json(),
                    'firebase_raw_response' => $response->body(),
                ];
            }
            return [
                'success' => true,
                'status' => $response->status(),
                'firebase_response' => $response->json(),
            ];
        } catch (\Exception $e) {
            Log::error('FCM send error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }


    /**
     * Get OAuth2 access token for FCM v1 API using service account credentials.
     */
    /* private function getAccessToken(): ?string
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
     */



    /*
   private function getAccessToken(): ?string
   {
       return Cache::remember('fcm_oauth_access_token', 3500, function () {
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
               return $token['access_token'] ?? null;
           } catch (\Exception $e) {
               Log::error('FCM getAccessToken error: ' . $e->getMessage());
               return null;
           }
       });
   }
   */

    private function getAccessToken(): ?string
    {
        // Intentar desde cache primero
        $cached = Cache::get('fcm_oauth_access_token');
        if ($cached)
            return $cached;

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
            $accessToken = $token['access_token'] ?? null;

            // ✅ Solo cachear si el token es válido
            if ($accessToken) {
                Cache::put('fcm_oauth_access_token', $accessToken, 3500);
            }

            return $accessToken;
        } catch (\Exception $e) {
            Log::error('FCM getAccessToken error: ' . $e->getMessage());
            return null;
        }
    }


}
