<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Rutas públicas
Route::get('/status', function () {
    return response()->json([
        'status' => 'ok v2',
        'server' => 'Condolink API',
        'timestamp' => now()->toIso8601String(),
    ]);
});

Route::post('/login', [App\Http\Controllers\Api\AuthController::class, 'login']);
Route::post('/forgot-password', [App\Http\Controllers\Api\AuthController::class, 'forgotPassword']);
Route::post('/auth/activate', [App\Http\Controllers\Api\Auth\ActivationController::class, 'activate']);
Route::post('/activate-account', [App\Http\Controllers\Api\AuthController::class, 'activateAccount']);

// Rutas protegidas por Passport
Route::middleware('auth:api')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Notifications (shared by admin and resident)
    Route::get('notifications', [App\Http\Controllers\Api\NotificationController::class, 'index']);
    Route::get('notifications/unread-count', [App\Http\Controllers\Api\NotificationController::class, 'unreadCount']);
    Route::post('notifications/{id}/read', [App\Http\Controllers\Api\NotificationController::class, 'markAsRead']);
    Route::post('notifications/read-all', [App\Http\Controllers\Api\NotificationController::class, 'markAllAsRead']);

    // FCM Token
    /*  Route::post('fcm-token', function (Request $request) {
          $request->validate(['fcm_token' => 'required|string']);
          $request->user()->update(['fcm_token' => $request->fcm_token]);
          return response()->json(['message' => 'Token registrado']);
      });
    */
    // FCM Token (Sincronización Exclusiva)
    Route::post('fcm-token', function (Illuminate\Http\Request $request) {
        $request->validate(['fcm_token' => 'required|string']);

        $token = $request->fcm_token;
        $currentUser = $request->user();

        // 1. Limpiar el token si lo tiene OTRO usuario (Evita el cruce de notificaciones)
        \App\Models\User::where('fcm_token', $token)
            ->where('id', '!=', $currentUser->id)
            ->update(['fcm_token' => null]);

        // 2. Asignar el token exclusivamente al usuario actual
        $currentUser->update(['fcm_token' => $token]);

        return response()->json(['message' => 'Token registrado y sincronizado exitosamente']);
    });

    // Logout (Limpieza obligatoria)
    Route::post('logout', function (Illuminate\Http\Request $request) {
        $user = $request->user();

        // 1. Quitar el token FCM para que el dispositivo deje de recibir notificaciones de este usuario
        $user->update(['fcm_token' => null]);

        // 2. Revocar el token de acceso de Passport
        $user->token()->revoke();

        return response()->json(['message' => 'Sesión cerrada correctamente']);
    });


    // Units resource routes
    Route::apiResource('units', App\Http\Controllers\Api\UnitController::class);

    // Unit sub-resources
    Route::post('/units/{unit}/residents', [App\Http\Controllers\Api\UnitController::class, 'addResident']);
    Route::delete('/units/{unit}/residents/{resident}', [App\Http\Controllers\Api\UnitController::class, 'removeResident']);
    Route::put('/units/{unit}/residents/{resident}', [App\Http\Controllers\Api\UnitController::class, 'updateResident']);
    Route::post('/units/{unit}/residents/{resident}/set-primary', [App\Http\Controllers\Api\UnitController::class, 'setPrimaryResident']);
    Route::post('/units/{unit}/pets', [App\Http\Controllers\Api\UnitController::class, 'addPet']);
    Route::post('/units/{unit}/vehicles', [App\Http\Controllers\Api\UnitController::class, 'addVehicle']);
    Route::delete('/units/{unit}/pets/{pet_id}', [App\Http\Controllers\Api\UnitController::class, 'remove_pet']);
    Route::delete('/units/{unit}/vehicles/{vehicleId}', [App\Http\Controllers\Api\UnitController::class, 'remove_vehicle']);



    Route::post('/admin/invite', [App\Http\Controllers\Api\Admin\InviteController::class, 'store']);

    // ── Admin Routes ───────────────────────────────────
    Route::prefix('admin')->group(function () {
        // Common Areas CRUD
        Route::apiResource('common-areas', App\Http\Controllers\Api\Admin\CommonAreaController::class);
        Route::post('common-areas/{commonArea}/update', [App\Http\Controllers\Api\Admin\CommonAreaController::class, 'update']);

        // Reservations
        Route::get('reservations', [App\Http\Controllers\Api\Admin\ReservationController::class, 'index']);
        Route::get('reservations/history', [App\Http\Controllers\Api\Admin\ReservationController::class, 'history']);
        Route::get('reservations/{id}', [App\Http\Controllers\Api\Admin\ReservationController::class, 'show']);
        Route::post('reservations/{id}/approve', [App\Http\Controllers\Api\Admin\ReservationController::class, 'approve']);
        Route::post('reservations/{id}/reject', [App\Http\Controllers\Api\Admin\ReservationController::class, 'reject']);

        // Orders & Packages
        Route::get('order-packages', [App\Http\Controllers\Api\Admin\OrderPackageController::class, 'index']);
        Route::get('order-packages/{id}', [App\Http\Controllers\Api\Admin\OrderPackageController::class, 'show']);
        Route::post('order-packages', [App\Http\Controllers\Api\Admin\OrderPackageController::class, 'store']);
        Route::post('order-packages/{id}/deliver', [App\Http\Controllers\Api\Admin\OrderPackageController::class, 'markDelivered']);

        // Polls / Surveys
        Route::get('polls', [App\Http\Controllers\Api\Admin\PollController::class, 'index']);
        Route::get('polls/history', [App\Http\Controllers\Api\Admin\PollController::class, 'history']);
        Route::get('polls/{id}', [App\Http\Controllers\Api\Admin\PollController::class, 'show']);
        Route::post('polls', [App\Http\Controllers\Api\Admin\PollController::class, 'store']);
        Route::post('polls/{id}/close', [App\Http\Controllers\Api\Admin\PollController::class, 'close']);

        // Service Providers
        Route::get('service-provider-categories', [App\Http\Controllers\Api\Admin\ServiceProviderController::class, 'categories']);
        Route::apiResource('service-providers', App\Http\Controllers\Api\Admin\ServiceProviderController::class);

        // Complaints
        Route::get('complaints', [App\Http\Controllers\Api\Admin\ComplaintController::class, 'index']);
        Route::get('complaints/{id}', [App\Http\Controllers\Api\Admin\ComplaintController::class, 'show']);
        Route::post('complaints/{id}/status', [App\Http\Controllers\Api\Admin\ComplaintController::class, 'updateStatus']);

        // Documents
        Route::get('documents', [App\Http\Controllers\Api\Admin\DocumentController::class, 'index']);
        Route::post('documents', [App\Http\Controllers\Api\Admin\DocumentController::class, 'store']);
        Route::delete('documents/{id}', [App\Http\Controllers\Api\Admin\DocumentController::class, 'destroy']);

        // Settings
        Route::get('settings', [App\Http\Controllers\Api\Admin\SettingsController::class, 'show']);
        Route::put('settings', [App\Http\Controllers\Api\Admin\SettingsController::class, 'update']);
        Route::post('settings/logo', [App\Http\Controllers\Api\Admin\SettingsController::class, 'uploadLogo']);
        Route::post('settings/payment-qr', [App\Http\Controllers\Api\Admin\SettingsController::class, 'uploadPaymentQR']);
        Route::post('settings/password', [App\Http\Controllers\Api\Admin\SettingsController::class, 'changePassword']);

        // Charges
        Route::get('charges', [App\Http\Controllers\Api\Admin\ChargeController::class, 'index']);
        Route::post('charges', [App\Http\Controllers\Api\Admin\ChargeController::class, 'store']);
        Route::put('charges/{id}', [App\Http\Controllers\Api\Admin\ChargeController::class, 'update']);
        Route::put('charges/{id}/toggle', [App\Http\Controllers\Api\Admin\ChargeController::class, 'toggle']);
        Route::delete('charges/{id}', [App\Http\Controllers\Api\Admin\ChargeController::class, 'destroy']);
        Route::get('charge_list_devolution_user/{id}', [App\Http\Controllers\Api\Admin\ChargeController::class, 'charge_list_devolution_user']);





        // Charge Overrides (unit-specific charges)
        Route::get('charges/{chargeId}/overrides', [App\Http\Controllers\Api\Admin\ChargeController::class, 'overrides']);
        Route::post('charges/{chargeId}/overrides', [App\Http\Controllers\Api\Admin\ChargeController::class, 'storeOverride']);
        Route::delete('charges/{chargeId}/overrides/{unitId}', [App\Http\Controllers\Api\Admin\ChargeController::class, 'destroyOverride']);

        // Notices (Avisos y Comunicados)
        Route::get('notices', [App\Http\Controllers\Api\Admin\NoticeController::class, 'index']);
        Route::get('notices/units', [App\Http\Controllers\Api\Admin\NoticeController::class, 'units']);
        Route::post('notices', [App\Http\Controllers\Api\Admin\NoticeController::class, 'store']);
        Route::get('notices/{id}', [App\Http\Controllers\Api\Admin\NoticeController::class, 'show']);
        Route::delete('notices/{id}', [App\Http\Controllers\Api\Admin\NoticeController::class, 'destroy']);

        // Porters (Porteros)
        Route::get('porters', [App\Http\Controllers\Api\Admin\PorterController::class, 'index']);
        Route::post('porters', [App\Http\Controllers\Api\Admin\PorterController::class, 'store']);
        Route::put('porters/{id}', [App\Http\Controllers\Api\Admin\PorterController::class, 'update']);
        Route::delete('porters/{id}', [App\Http\Controllers\Api\Admin\PorterController::class, 'destroy']);

        // Transactions (Cash Flow)
        Route::get('transactions', [App\Http\Controllers\Api\Admin\TransactionController::class, 'index']);
        Route::post('transactions', [App\Http\Controllers\Api\Admin\TransactionController::class, 'store']);
        Route::delete('transactions/{id}', [App\Http\Controllers\Api\Admin\TransactionController::class, 'destroy']);

        // Dashboard
        Route::get('dashboard/stats', [App\Http\Controllers\Api\Admin\DashboardController::class, 'stats']);

        // Unit Finance
        Route::get('unit-finance', [App\Http\Controllers\Api\Admin\UnitFinanceController::class, 'index']);
        Route::get('unit-finance/{id}', [App\Http\Controllers\Api\Admin\UnitFinanceController::class, 'show']);

        // Payment Receipts
        Route::get('payment-receipts', [App\Http\Controllers\Api\Admin\PaymentReceiptController::class, 'index']);
        Route::post('payment-receipts/{id}/approve', [App\Http\Controllers\Api\Admin\PaymentReceiptController::class, 'approve']);
        Route::post('payment-receipts/{id}/reject', [App\Http\Controllers\Api\Admin\PaymentReceiptController::class, 'reject']);
        Route::delete('payment-receipts/{id}', [App\Http\Controllers\Api\Admin\PaymentReceiptController::class, 'destroy']);
    });

    // ── Resident Routes ───────────────────────────────────
    Route::prefix('resident')->group(function () {
        Route::get('complaints', [App\Http\Controllers\Api\Resident\ResidentComplaintController::class, 'index']);
        Route::post('complaints', [App\Http\Controllers\Api\Resident\ResidentComplaintController::class, 'store']);

        // Documents (residents see same condo documents)
        Route::get('documents', [App\Http\Controllers\Api\Admin\DocumentController::class, 'index']);

        // Profile
        Route::get('profile', [App\Http\Controllers\Api\Resident\ResidentProfileController::class, 'show']);
        Route::put('profile', [App\Http\Controllers\Api\Resident\ResidentProfileController::class, 'update']);
        Route::post('profile/password', [App\Http\Controllers\Api\Resident\ResidentProfileController::class, 'changePassword']);

        // Polls
        Route::get('polls', [App\Http\Controllers\Api\Resident\ResidentPollController::class, 'index']);
        Route::post('polls/{id}/vote', [App\Http\Controllers\Api\Resident\ResidentPollController::class, 'vote']);

        // Service Providers
        Route::get('service-providers', [App\Http\Controllers\Api\Resident\ResidentServiceProviderController::class, 'index']);
        Route::get('service-providers/categories', [App\Http\Controllers\Api\Resident\ResidentServiceProviderController::class, 'categories']);
        Route::get('service-providers/{id}', [App\Http\Controllers\Api\Resident\ResidentServiceProviderController::class, 'show']);
        Route::post('service-providers/{id}/reviews', [App\Http\Controllers\Api\Resident\ResidentServiceProviderController::class, 'storeReview']);

        // Packages & Orders
        Route::get('packages', [App\Http\Controllers\Api\Resident\ResidentOrderPackageController::class, 'index']);
        Route::get('packages/{id}', [App\Http\Controllers\Api\Resident\ResidentOrderPackageController::class, 'show']);
        Route::post('packages/notify', [App\Http\Controllers\Api\Resident\ResidentOrderPackageController::class, 'notifyDelivery']);
        Route::post('packages/{id}/confirm', [App\Http\Controllers\Api\Resident\ResidentOrderPackageController::class, 'confirmReceived']);

        // Reservations
        Route::get('common-areas', [App\Http\Controllers\Api\Resident\ResidentReservationController::class, 'areas']);
        Route::get('reservations', [App\Http\Controllers\Api\Resident\ResidentReservationController::class, 'myReservations']);
        Route::get('reservations/slots/{areaId}', [App\Http\Controllers\Api\Resident\ResidentReservationController::class, 'occupiedSlots']);
        Route::post('reservations', [App\Http\Controllers\Api\Resident\ResidentReservationController::class, 'store']);
        Route::post('reservations/{id}/cancel', [App\Http\Controllers\Api\Resident\ResidentReservationController::class, 'cancel']);

        // Payment QR
        Route::get('payment-qr', [App\Http\Controllers\Api\Resident\ResidentReservationController::class, 'paymentQR']);

        // Expenses
        Route::get('expenses', [App\Http\Controllers\Api\Resident\ResidentExpenseController::class, 'index']);
        Route::post('expenses/upload-voucher', [App\Http\Controllers\Api\Resident\ResidentExpenseController::class, 'uploadVoucher']);

        // Visitor Invitations
        Route::get('visitor-invitations', [App\Http\Controllers\Api\Resident\ResidentVisitorInvitationController::class, 'index']);
        Route::post('visitor-invitations', [App\Http\Controllers\Api\Resident\ResidentVisitorInvitationController::class, 'store']);
        Route::get('visitor-invitations/{id}', [App\Http\Controllers\Api\Resident\ResidentVisitorInvitationController::class, 'show']);
        Route::post('visitor-invitations/{id}/revoke', [App\Http\Controllers\Api\Resident\ResidentVisitorInvitationController::class, 'revoke']);

        // Dashboard
        Route::get('dashboard', [App\Http\Controllers\Api\Resident\ResidentDashboardController::class, 'index']);
    });

    // ── Porter Routes ────────────────────────────────────
    Route::prefix('porter')->group(function () {
        // Directory
        Route::get('directory', [App\Http\Controllers\Api\Porter\PorterDirectoryController::class, 'index']);

        // Packages
        Route::get('packages', [App\Http\Controllers\Api\Porter\PorterPackageController::class, 'index']);
        Route::post('packages', [App\Http\Controllers\Api\Porter\PorterPackageController::class, 'store']);
        Route::post('packages/{id}/deliver', [App\Http\Controllers\Api\Porter\PorterPackageController::class, 'deliver']);
        Route::get('packages/units', [App\Http\Controllers\Api\Porter\PorterPackageController::class, 'units']);

        // Access Control
        Route::get('access', [App\Http\Controllers\Api\Porter\PorterAccessController::class, 'index']);
        Route::post('access', [App\Http\Controllers\Api\Porter\PorterAccessController::class, 'store']);
        Route::post('access/{id}/exit', [App\Http\Controllers\Api\Porter\PorterAccessController::class, 'registerExit']);
        Route::get('access/stats', [App\Http\Controllers\Api\Porter\PorterAccessController::class, 'stats']);
        Route::post('access/scan', [App\Http\Controllers\Api\Porter\PorterAccessController::class, 'scanQR']);
    });
});


/*
Route::middleware('auth:api')->get('/test-push/{user_id}', function (int $user_id, App\Services\PushNotificationService $pushService) {
    $user = App\Models\User::find($user_id);

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Usuario no encontrado',
        ], 404);
    }

    if (empty($user->fcm_token)) {
        return response()->json([
            'success' => false,
            'message' => 'El usuario no tiene fcm_token guardado',
            'user_id' => $user->id,
        ], 422);
    }

    $firebaseResult = $pushService->sendToUser(
        $user->id,
        'Prueba backend',
        'Mensaje enviado desde Laravel',
        [
            'type' => 'test_push',
            'notification_title' => 'Prueba backend',
            'notification_body' => 'Mensaje enviado desde Laravel',
        ]
    );

    return response()->json([
        'success' => true,
        'message' => 'Se ejecutó el flujo actual de envío push',
        'user_id' => $user->id,
        'has_fcm_token' => true,
        'firebase_result' => $firebaseResult,
    ]);
});


Route::middleware('auth:api')->get('/firebase-diagnostics', function () {
    $credentialsPath = base_path('firebase-credentials.json');

    if (!file_exists($credentialsPath)) {
        return response()->json([
            'success' => false,
            'credentials_file_exists' => false,
            'credentials_path' => $credentialsPath,
            'message' => 'No se encontró firebase-credentials.json',
        ]);
    }

    if (!is_readable($credentialsPath)) {
        return response()->json([
            'success' => false,
            'credentials_file_exists' => true,
            'credentials_readable' => false,
            'message' => 'El archivo existe pero Laravel no puede leerlo',
        ]);
    }

    $credentials = json_decode(file_get_contents($credentialsPath), true);

    if (!is_array($credentials)) {
        return response()->json([
            'success' => false,
            'credentials_file_exists' => true,
            'credentials_readable' => true,
            'json_valid' => false,
            'message' => 'El archivo existe pero no es un JSON válido',
        ]);
    }

    return response()->json([
        'success' => true,
        'credentials_file_exists' => true,
        'credentials_readable' => true,
        'json_valid' => true,
        'project_id' => $credentials['project_id'] ?? null,
        'is_expected_project' => ($credentials['project_id'] ?? null) === 'convive-7e62a',
        'client_email_present' => !empty($credentials['client_email']),
        'private_key_present' => !empty($credentials['private_key']),
        'private_key_id_present' => !empty($credentials['private_key_id']),
    ]);
});

Route::post('/test-push2', function (\Illuminate\Http\Request $request) {
    $token = $request->input('fcm_token'); // El token que copiaste de Flutter

    $service = new \App\Services\PushNotificationService();
    $result = $service->sendFcm(
        $token,
        'Prueba desde Laravel',
        'Si ves esto, el backend funciona!',
        ['id' => 1, 'type' => 'test']
    );

    return response()->json(['result' => $result]);
});

*/