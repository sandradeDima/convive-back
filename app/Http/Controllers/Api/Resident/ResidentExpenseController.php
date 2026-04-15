<?php

namespace App\Http\Controllers\Api\Resident;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\PaymentReceipt;
use App\Models\Profile;
use App\Models\UnitExpense;
use App\Models\Unit;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;

class ResidentExpenseController extends Controller
{
    use ResolvesCondominium;
    /**
     * List expenses for the authenticated resident's unit(s).
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Get condominium
        $condominium = $this->getCondominium($request);
        if (!$condominium) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        // Find units assigned to this resident
        $unitIds = Unit::where('condominium_id', $condominium->id)
            ->whereHas('residents', fn($q) => $q->where('users.id', $user->id))
            ->pluck('id');

        if ($unitIds->isEmpty()) {
            return response()->json([
                'data' => [
                    'pending'   => [],
                    'paid'      => [],
                    'is_moroso' => false,
                ],
            ]);
        }

        // Get pending expenses
        $pendingExpenses = UnitExpense::whereIn('unit_id', $unitIds)
            ->where('status', 'pendiente')
            ->with('unit:id,name')
            ->orderBy('due_date')
            ->get();

        $pending = $pendingExpenses->map(fn($e) => $this->formatExpense($e));

        // Get expenses in review (voucher uploaded, waiting admin approval)
        $inReview = UnitExpense::whereIn('unit_id', $unitIds)
            ->where('status', 'en_revision')
            ->with('unit:id,name')
            ->orderBy('due_date')
            ->get()
            ->map(fn($e) => $this->formatExpense($e));

        // Get paid expenses (last 6 months)
        $paid = UnitExpense::whereIn('unit_id', $unitIds)
            ->where('status', 'pagado')
            ->with('unit:id,name')
            ->where('paid_at', '>=', now()->subMonths(6))
            ->orderByDesc('paid_at')
            ->get()
            ->map(fn($e) => $this->formatExpense($e));

        // Morosidad: 2+ pending expenses = moroso
        $overdueCount = $pendingExpenses->where('due_date', '<', now())->count();
        $isMoroso = $overdueCount >= 2;

        return response()->json([
            'data' => [
                'pending'        => $pending,
                'in_review'      => $inReview,
                'paid'           => $paid,
                'is_moroso'      => $isMoroso,
                'overdue_count'  => $overdueCount,
                'pending_count'  => $pendingExpenses->count(),
            ],
        ]);
    }

    /**
     * Upload a payment voucher for selected expenses.
     */
    public function uploadVoucher(Request $request)
    {
        $request->validate([
            'voucher'     => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'expense_ids' => 'required|string', // comma-separated IDs
        ]);

        $user = $request->user();

        $condominium = $this->getCondominium($request);
        if (!$condominium) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        // Find resident's unit
        $unit = Unit::where('condominium_id', $condominium->id)
            ->whereHas('residents', fn($q) => $q->where('users.id', $user->id))
            ->first();

        // Parse expense IDs
        $expenseIds = array_filter(explode(',', $request->expense_ids));

        // Validate expenses belong to this user's unit
        $expenses = UnitExpense::whereIn('id', $expenseIds)
            ->where('unit_id', $unit?->id)
            ->where('status', 'pendiente')
            ->get();

        if ($expenses->isEmpty()) {
            return response()->json(['message' => 'No valid pending expenses found'], 422);
        }

        $totalAmount = $expenses->sum('amount');

        // Build concept string
        $concepts = $expenses->pluck('concept')->implode(', ');

        // Store voucher file
        $path = $request->file('voucher')->store(
            "payment_receipts/{$condominium->id}",
            'public'
        );

        // Create payment receipt
        $receipt = PaymentReceipt::create([
            'condominium_id' => $condominium->id,
            'unit_id'        => $unit?->id,
            'user_id'        => $user->id,
            'concept'        => $concepts,
            'amount'         => $totalAmount,
            'image_path'     => $path,
            'status'         => 'pendiente', // Admin will review
        ]);

        // Link expenses to receipt (mark them as submitted/en_revision)
        foreach ($expenses as $expense) {
            $expense->update([
                'status'             => 'en_revision',
                'payment_receipt_id' => $receipt->id,
            ]);
        }
  
      

        $pushService = new PushNotificationService();
            foreach (
                Profile::active()
                    ->admins()
                    ->where('condominium_id', $condominium->id)
                    ->cursor() as $profile
            ) {
                try {
                    $pushService->sendToUser(
                        $profile->user_id,
                        '✅ Pago realizado',
                        "{$user->name} del {$condominium->name} - {$unit->name} realizó el pago de {$receipt->amount} Bs.",
                        ['type' => 'expense'],
                        $condominium->id
                    );
                } catch (\Exception $e) {}
            }

         

        return response()->json([
            'message' => 'Comprobante enviado exitosamente',
            'data' => [
                'receipt_id'     => $receipt->id,
                'expenses_count' => $expenses->count(),
                'total_amount'   => $totalAmount,
            ],
        ], 201);
    }

    private function formatExpense(UnitExpense $expense): array
    {
        return [
            'id'        => $expense->id,
            'concept'   => $expense->concept,
            'amount'    => (float) $expense->amount,
            'due_date'  => $expense->due_date->toDateString(),
            'status'    => $expense->status,
            'paid_at'   => $expense->paid_at?->toIso8601String(),
            'unit_name' => $expense->unit?->name ?? 'N/A',
        ];
    }
}
