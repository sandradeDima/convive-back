<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Condominium;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    use ResolvesCondominium;

    /**
     * Get condominium info + admin data.
     */
    public function show(Request $request)
    {
        $condominium = $this->getCondominium($request);
        if (!$condominium) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $user = $request->user();

        return response()->json([
            'data' => [
                'condominium' => [
                    'id' => $condominium->id,
                    'name' => $condominium->name,
                    'address' => $condominium->address,
                    'email' => $condominium->email,
                    'phone' => $condominium->phone,
                    'logo_url' => $condominium->logo_path ? asset('storage/' . $condominium->logo_path) : null,
                    'payment_qr_url' => $condominium->payment_qr_path ? asset('storage/' . $condominium->payment_qr_path) : null,
                    'plan_type' => $condominium->plan_type,
                ],
                'admin' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ],
        ]);
    }

    /**
     * Update condominium info.
     */
    public function update(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:500',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
        ]);

        $condominium = $this->getCondominium($request);
        if (!$condominium) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        $condominium->update([
            'name' => $request->name,
            'address' => $request->address,
            'email' => $request->email,
            'phone' => $request->phone,
        ]);

        return response()->json([
            'message' => 'Información actualizada correctamente',
            'data' => [
                'id' => $condominium->id,
                'name' => $condominium->name,
                'address' => $condominium->address,
                'email' => $condominium->email,
                'phone' => $condominium->phone,
                'logo_url' => $condominium->logo_path ? asset('storage/' . $condominium->logo_path) : null,
                'payment_qr_url' => $condominium->payment_qr_path ? asset('storage/' . $condominium->payment_qr_path) : null,
            ],
        ]);
    }

    /**
     * Upload/update condominium logo.
     */
    public function uploadLogo(Request $request)
    {
        $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $condominium = $this->getCondominium($request);
        if (!$condominium) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        // Delete old logo
        if ($condominium->logo_path && Storage::disk('public')->exists($condominium->logo_path)) {
            Storage::disk('public')->delete($condominium->logo_path);
        }

        $path = $request->file('logo')->store('condominiums', 'public');

        $condominium->update(['logo_path' => $path]);

        return response()->json([
            'message' => 'Logo actualizado correctamente',
            'data' => [
                'logo_url' => asset('storage/' . $path),
            ],
        ]);
    }

    /**
     * Change admin password.
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'La contraseña actual es incorrecta',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return response()->json([
            'message' => 'Contraseña actualizada correctamente',
        ]);
    }

    /**
     * Upload/update payment QR image.
     */
    public function uploadPaymentQR(Request $request)
    {
        $request->validate([
            'payment_qr' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $condominium = $this->getCondominium($request);
        if (!$condominium) {
            return response()->json(['message' => 'No condominium assigned'], 403);
        }

        // Delete old QR
        if ($condominium->payment_qr_path && Storage::disk('public')->exists($condominium->payment_qr_path)) {
            Storage::disk('public')->delete($condominium->payment_qr_path);
        }

        $path = $request->file('payment_qr')->store('condominiums/qr', 'public');

        $condominium->update(['payment_qr_path' => $path]);

        return response()->json([
            'message' => 'QR de pago actualizado correctamente',
            'data' => [
                'payment_qr_url' => asset('storage/' . $path),
            ],
        ]);
    }
}
