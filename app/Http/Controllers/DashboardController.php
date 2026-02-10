<?php

namespace App\Http\Controllers;

use App\Models\Condominium;
use App\Models\User;
use App\Models\Unit;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the super admin dashboard.
     */
    public function index(): Response
    {
        return Inertia::render('Dashboard', [
            'total_condominiums' => Condominium::count(),
            'active_condominiums' => Condominium::active()->count(),
            'total_users' => User::count(),
            'total_units' => Unit::count(),
            'recent_condominiums' => Condominium::latest()
                ->take(5)
                ->get()
                ->map(fn($condo) => [
                    'id' => $condo->id,
                    'name' => $condo->name,
                    'plan_type' => $condo->plan_type,
                    'created_at' => $condo->created_at,
                    'logo_url' => $condo->logo_url,
                ]),
        ]);
    }
}
