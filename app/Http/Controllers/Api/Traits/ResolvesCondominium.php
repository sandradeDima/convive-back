<?php

namespace App\Http\Controllers\Api\Traits;

use App\Models\Condominium;
use Illuminate\Http\Request;

/**
 * Resolves the active condominium for the authenticated user.
 * Checks for X-Condominium-Id header first (sent by the Flutter app),
 * then falls back to the user's first condominium.
 * Platform admins (is_platform_admin) can access any condominium.
 */
trait ResolvesCondominium
{
    /**
     * Get the active condominium for the request.
     * Returns null if the user has no condominiums.
     */
    protected function getCondominium(Request $request): ?Condominium
    {
        $user = $request->user();
        $headerCondoId = $request->header('X-Condominium-Id');

        // Platform admin can access any condominium
        if ($user->is_platform_admin) {
            if ($headerCondoId) {
                $condominium = Condominium::find($headerCondoId);
                if ($condominium) {
                    return $condominium;
                }
            }
            // Fallback to first condominium in the system
            return Condominium::first();
        }

        if ($headerCondoId) {
            // Verify the user actually belongs to this condominium
            $condominium = $user->condominiums()->where('condominiums.id', $headerCondoId)->first();
            if ($condominium) {
                return $condominium;
            }
        }

        // Fallback to first condominium
        return $user->condominiums()->first();
    }

    /**
     * Get the active condominium ID for the request.
     * Returns null if no condominium found.
     */
    protected function getCondominiumId(Request $request): ?int
    {
        return $this->getCondominium($request)?->id;
    }
}
