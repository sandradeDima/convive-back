<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Rutas públicas
Route::get('/status', function () {
    return response()->json([
        'status' => 'ok',
        'server' => 'Condolink API',
        'timestamp' => now()->toIso8601String(),
    ]);
});

Route::post('/login', [App\Http\Controllers\Api\AuthController::class, 'login']);
Route::post('/auth/activate', [App\Http\Controllers\Api\Auth\ActivationController::class, 'activate']);
Route::post('/activate-account', [App\Http\Controllers\Api\AuthController::class, 'activateAccount']);

// Rutas protegidas por Passport
Route::middleware('auth:api')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Units resource routes
    Route::apiResource('units', App\Http\Controllers\Api\UnitController::class);
    
    // Unit sub-resources
    Route::post('/units/{unit}/residents', [App\Http\Controllers\Api\UnitController::class, 'addResident']);
    Route::put('/units/{unit}/residents/{resident}', [App\Http\Controllers\Api\UnitController::class, 'updateResident']);
    Route::post('/units/{unit}/residents/{resident}/set-primary', [App\Http\Controllers\Api\UnitController::class, 'setPrimaryResident']);
    Route::post('/units/{unit}/pets', [App\Http\Controllers\Api\UnitController::class, 'addPet']);
    Route::post('/units/{unit}/vehicles', [App\Http\Controllers\Api\UnitController::class, 'addVehicle']);
    
    Route::post('/admin/invite', [App\Http\Controllers\Api\Admin\InviteController::class, 'store']);
});
