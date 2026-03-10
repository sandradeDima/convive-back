<?php

namespace App\Http\Controllers\Api\Resident;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Notification;
use App\Models\UnitExpense;
use App\Models\Unit;
use Illuminate\Http\Request;

class ResidentDashboardController extends Controller
{
    use ResolvesCondominium;
    /**
     * Return dashboard summary for the resident home screen.
     * - Total debt (pending + en_revision expenses)
     * - Pending count
     * - Moroso status
     * - Last 5 notifications
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $condominium = $this->getCondominium($request);

        if (!$condominium) {
            return response()->json([
                'data' => [
                    'total_debt' => 0,
                    'pending_count' => 0,
                    'is_moroso' => false,
                    'notifications' => [],
                ],
            ]);
        }

        // Find units assigned to this resident
        $unitIds = Unit::where('condominium_id', $condominium->id)
            ->whereHas('residents', fn($q) => $q->where('users.id', $user->id))
            ->pluck('id');

        $totalDebt = 0;
        $pendingCount = 0;
        $isMoroso = false;

        if ($unitIds->isNotEmpty()) {
            $pendingExpenses = UnitExpense::whereIn('unit_id', $unitIds)
                ->whereIn('status', ['pendiente', 'en_revision'])
                ->get();

            $totalDebt = $pendingExpenses->sum('amount');
            $pendingCount = $pendingExpenses->where('status', 'pendiente')->count();
            $overdueCount = $pendingExpenses
                ->where('status', 'pendiente')
                ->filter(fn($e) => $e->due_date < now())
                ->count();
            $isMoroso = $overdueCount >= 2;
        }

        // Last 5 notifications using custom Notification model
        $notifications = Notification::forUser($user->id)
            ->unread()
            ->latest()
            ->take(5)
            ->get()
            ->map(fn($n) => [
                'id' => $n->id,
                'title' => $n->title,
                'body' => $n->body,
                'type' => $n->type ?? 'general',
                'created_at' => $n->created_at->toIso8601String(),
                'read_at' => $n->read_at,
            ]);

        return response()->json([
            'data' => [
                'total_debt' => round($totalDebt, 2),
                'pending_count' => $pendingCount,
                'is_moroso' => $isMoroso,
                'notifications' => $notifications,
            ],
        ]);
    }
}
