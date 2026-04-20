<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\PaymentReceipt;
use App\Models\Transaction;
use App\Models\UnitExpense;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentReceiptController extends Controller
{
    use ResolvesCondominium;

    /**
     * List all payment receipts for the condominium.
     */
    public function index(Request $request)
    {
        $condoId = $this->getCondominiumId($request);
        if (!$condoId) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $status = $request->query('status'); // pendiente, aprobado, rechazado

        $query = PaymentReceipt::where('condominium_id', $condoId)
            ->with(['unit:id,name', 'user:id,name'])
            ->orderBy('created_at', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        $receipts = $query->get()->map(function ($receipt) {
            return [
                'id' => $receipt->id,
                'unit_name' => $receipt->unit?->name ?? 'N/A',
                'resident_name' => $receipt->user?->name ?? 'N/A',
                'concept' => $receipt->concept,
                'amount' => $receipt->amount,
                'image_url' => $receipt->image_path
                    ? 'storage/' . $receipt->image_path
                    : null,
                'status' => $receipt->status,
                'notes' => $receipt->notes,
                'admin_notes' => $receipt->admin_notes,
                'created_at' => $receipt->created_at->toIso8601String(),
                'reviewed_at' => $receipt->reviewed_at?->toIso8601String(),
            ];
        });

        $summary = [
            'total' => $receipts->count(),
            'pendiente' => $receipts->where('status', 'pendiente')->count(),
            'aprobado' => $receipts->where('status', 'aprobado')->count(),
            'rechazado' => $receipts->where('status', 'rechazado')->count(),
        ];

        return response()->json([
            'data' => $receipts->values(),
            'summary' => $summary,
        ]);
    }

    /**
     * Approve a receipt and create an income transaction.
     */
    public function approve(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);
        $receipt = PaymentReceipt::where('id', $id)
            ->where('condominium_id', $condoId)
            ->firstOrFail();

        $receipt->update([
            'status' => 'aprobado',
            'admin_notes' => $request->admin_notes,
            'reviewed_at' => now(),
        ]);

        // Mark linked expenses as paid
        UnitExpense::where('payment_receipt_id', $receipt->id)
            ->where('status', 'en_revision')
            ->update([
                'status' => 'pagado',
                'paid_at' => now(),
            ]);

        // Auto-register income transaction
        Transaction::create([
            'condominium_id' => $condoId,
            'type' => 'ingreso',
            'category' => $receipt->concept,
            'description' => "Pago aprobado - {$receipt->unit?->name}",
            'amount' => $receipt->amount,
            'transaction_date' => now(),
        ]);

        // Push notification: receipt approved
        try {
            $pushService = new PushNotificationService();
            $pushService->sendToUser(
                $receipt->user_id,
                '✅ Pago aprobado',
                "Tu comprobante de Bs {$receipt->amount} fue aprobado",
                ['type' => 'expense'],
                $condoId
            );
        } catch (\Exception $e) {
        }

        return response()->json([
            'message' => 'Comprobante aprobado y registrado como ingreso',
            'data' => $receipt,
        ]);
    }

    /**
     * Reject a receipt.
     */
    public function reject(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);
        $receipt = PaymentReceipt::where('id', $id)
            ->where('condominium_id', $condoId)
            ->firstOrFail();

        $receipt->update([
            'status' => 'rechazado',
            'admin_notes' => $request->admin_notes,
            'reviewed_at' => now(),
        ]);

        // Revert linked expenses back to pending
        UnitExpense::where('payment_receipt_id', $receipt->id)
            ->where('status', 'en_revision')
            ->update([
                'status' => 'pendiente',
                'payment_receipt_id' => null,
            ]);

        // Push notification: receipt rejected
        try {
            $pushService = new PushNotificationService();
            $reason = $request->admin_notes ? ": {$request->admin_notes}" : '';
            $pushService->sendToUser(
                $receipt->user_id,
                '❌ Pago rechazado',
                "Tu comprobante de Bs {$receipt->amount} fue rechazado{$reason}",
                ['type' => 'expense'],
                $condoId
            );
        } catch (\Exception $e) {
        }

        return response()->json([
            'message' => 'Comprobante rechazado',
            'data' => $receipt,
        ]);
    }

    /**
     * Delete a receipt.
     */
    public function destroy(Request $request, $id)
    {
        $condoId = $this->getCondominiumId($request);
        $receipt = PaymentReceipt::where('id', $id)
            ->where('condominium_id', $condoId)
            ->firstOrFail();

        if ($receipt->image_path) {
            Storage::disk('public')->delete($receipt->image_path);
        }

        $receipt->delete();

        return response()->json(['message' => 'Comprobante eliminado']);
    }
}
