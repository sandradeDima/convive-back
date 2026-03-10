<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    use ResolvesCondominium;

    public function index(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $query = Transaction::where('condominium_id', $condoId)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc');

        // Optional type filter
        if ($request->has('type') && in_array($request->type, ['ingreso', 'egreso'])) {
            $query->where('type', $request->type);
        }

        // Optional limit for recent transactions
        $limit = $request->get('limit', 50);
        $transactions = $query->take($limit)->get();

        // Calculate summary
        $allTransactions = Transaction::where('condominium_id', $condoId);
        $totalIncome = (clone $allTransactions)->income()->sum('amount');
        $totalExpenses = (clone $allTransactions)->expense()->sum('amount');

        return response()->json([
            'data' => $transactions,
            'summary' => [
                'total_income' => (float) $totalIncome,
                'total_expenses' => (float) $totalExpenses,
                'balance' => (float) ($totalIncome - $totalExpenses),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'type' => 'required|in:ingreso,egreso',
            'category' => 'required|string|max:255',
            'description' => 'required|string|max:500',
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
        ]);

        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $transaction = Transaction::create([
            'condominium_id' => $condoId,
            'type' => $request->type,
            'category' => $request->category,
            'description' => $request->description,
            'amount' => $request->amount,
            'transaction_date' => $request->transaction_date,
        ]);

        return response()->json([
            'message' => 'Transacción registrada correctamente',
            'data' => $transaction,
        ], 201);
    }

    public function destroy(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);
        $transaction = Transaction::where('id', $id)
            ->where('condominium_id', $condoId)
            ->firstOrFail();

        $transaction->delete();

        return response()->json(['message' => 'Transacción eliminada']);
    }
}
