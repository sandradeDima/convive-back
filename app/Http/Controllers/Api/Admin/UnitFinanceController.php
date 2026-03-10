<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Unit;
use App\Models\UnitExpense;
use Illuminate\Http\Request;

class UnitFinanceController extends Controller
{
    use ResolvesCondominium;

    public function index(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $units = Unit::where('condominium_id', $condoId)
            ->with(['profiles.user' => function ($q) {
                $q->select('id', 'name', 'email');
            }])
            ->orderBy('name')
            ->get()
            ->map(function ($unit) {
                $residents = $unit->profiles
                    ->where('role', 'resident')
                    ->map(fn($p) => $p->user?->name)
                    ->filter()
                    ->values();

                // Real debt from unit_expenses
                $pendingExpenses = UnitExpense::where('unit_id', $unit->id)
                    ->whereIn('status', ['pendiente', 'en_revision'])
                    ->get();

                $totalDebt = $pendingExpenses->sum('amount');
                $monthsOwed = $pendingExpenses->count();
                $overdueCount = $pendingExpenses->where('due_date', '<', now())->count();

                // Determine payment status
                $paymentStatus = 'al_dia';
                if ($totalDebt > 0) {
                    $paymentStatus = $overdueCount > 0 ? 'moroso' : 'pendiente';
                }

                return [
                    'id' => $unit->id,
                    'name' => $unit->name,
                    'floor' => $unit->floor,
                    'type' => $unit->type?->value ?? $unit->type,
                    'status' => $unit->status?->value ?? $unit->status,
                    'resident_name' => $residents->first() ?? 'Sin residente',
                    'resident_count' => $residents->count(),
                    'total_debt' => $totalDebt,
                    'months_owed' => $monthsOwed,
                    'payment_status' => $paymentStatus,
                ];
            });

        $summary = [
            'total_units' => $units->count(),
            'al_dia' => $units->where('payment_status', 'al_dia')->count(),
            'pendiente' => $units->where('payment_status', 'pendiente')->count(),
            'moroso' => $units->where('payment_status', 'moroso')->count(),
        ];

        return response()->json([
            'data' => $units->values(),
            'summary' => $summary,
        ]);
    }

    public function show(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $unit = Unit::where('id', $id)
            ->where('condominium_id', $condoId)
            ->with(['profiles.user' => function ($q) {
                $q->select('id', 'name', 'email');
            }])
            ->firstOrFail();

        $residents = $unit->profiles
            ->where('role', 'resident')
            ->map(fn($p) => [
                'name' => $p->user?->name ?? 'Sin nombre',
                'email' => $p->user?->email ?? '',
            ])
            ->values();

        // Unit expenses (debts)
        $expenses = UnitExpense::where('unit_id', $unit->id)
            ->orderBy('due_date', 'desc')
            ->get()
            ->map(function ($e) {
                return [
                    'id' => $e->id,
                    'concept' => $e->concept,
                    'amount' => $e->amount,
                    'due_date' => $e->due_date->toDateString(),
                    'status' => $e->status,
                    'paid_at' => $e->paid_at?->toIso8601String(),
                    'is_overdue' => $e->status === 'pendiente' && $e->due_date < now(),
                ];
            });

        $totalDebt = $expenses->whereIn('status', ['pendiente', 'en_revision'])->sum('amount');
        $overdueCount = $expenses->where('is_overdue', true)->count();
        $paymentStatus = 'al_dia';
        if ($totalDebt > 0) {
            $paymentStatus = $overdueCount > 0 ? 'moroso' : 'pendiente';
        }

        return response()->json([
            'data' => [
                'id' => $unit->id,
                'name' => $unit->name,
                'floor' => $unit->floor,
                'type' => $unit->type?->value ?? $unit->type,
                'status' => $unit->status?->value ?? $unit->status,
                'residents' => $residents,
                'total_debt' => $totalDebt,
                'payment_status' => $paymentStatus,
            ],
            'expenses' => $expenses->values(),
            'receipts' => \App\Models\PaymentReceipt::where('unit_id', $unit->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(fn($r) => [
                    'id' => $r->id,
                    'concept' => $r->concept,
                    'amount' => $r->amount,
                    'status' => $r->status,
                    'notes' => $r->notes,
                    'created_at' => $r->created_at->toIso8601String(),
                ])->values(),
            'complaints' => \DB::table('complaints')
                ->where('unit_id', $unit->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(fn($c) => [
                    'id' => $c->id,
                    'title' => $c->title,
                    'description' => $c->description,
                    'status' => $c->status,
                    'created_at' => $c->created_at,
                    'resolved_at' => $c->resolved_at,
                ])->values(),
        ]);
    }
}
