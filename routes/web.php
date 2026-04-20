<?php

use App\Http\Controllers\CondominiumController;
use App\Http\Controllers\CondoAdminController;
use App\Http\Controllers\CondominiumAdminController;
use App\Http\Controllers\AdminStatusController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
})->name('home');

Route::middleware(['auth', 'verified', 'platform.admin'])->group(function () {
    Route::get('dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    // Rutas de Condominios
    Route::resource('condominiums', CondominiumController::class);

    // Rutas de Administradores Globales
    Route::resource('condo-admins', CondoAdminController::class);
    Route::post('check-admin-status', [AdminStatusController::class, 'checkStatus'])->name('admin.check-status');

    // Rutas de Administradores de Condominio (Pivote)
    Route::post('condominiums/{condominium}/admins-assign', [CondominiumController::class, 'assign'])->name('condominiums.admins.assign');
    Route::delete('condominiums/{condominium}/admins-remove/{user}', [CondominiumController::class, 'removeAdmin'])->name('condominiums.admins.remove');

    Route::post('condominiums/{condominium}/admins', [CondominiumAdminController::class, 'store'])->name('condominiums.admins.store');
    Route::delete('condominiums/{condominium}/admins/{user}', [CondominiumAdminController::class, 'destroy'])->name('condominiums.admins.destroy');


    // Categorías de Proveedores de Servicios
    Route::resource('service-provider-categories', App\Http\Controllers\ServiceProviderCategoryController::class)->except(['show', 'create', 'edit']);
});

require __DIR__ . '/settings.php';
