<?php

namespace App\Http\Controllers\Api\Resident;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\ServiceProvider;
use App\Models\ServiceProviderCategory;
use App\Models\ServiceProviderReview;
use App\Models\Unit;
use Illuminate\Http\Request;

class ResidentServiceProviderController extends Controller
{
    use ResolvesCondominium;

    /**
     * List all providers for the resident's condominium.
     */
    public function index(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $providers = ServiceProvider::forCondominium($condominiumId)
            ->with(['categories', 'reviews'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($p) => $this->formatProvider($p));

        return response()->json([
            'message' => 'Service providers retrieved successfully',
            'data'    => $providers,
        ]);
    }

    /**
     * Show provider detail with reviews.
     */
    public function show(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);

        $provider = ServiceProvider::forCondominium($condominiumId)
            ->with(['categories', 'reviews.user'])
            ->find($id);

        if (!$provider) {
            return response()->json(['message' => 'Provider not found'], 404);
        }

        return response()->json([
            'message' => 'Provider retrieved successfully',
            'data'    => $this->formatProviderDetail($provider),
        ]);
    }

    /**
     * Submit a review for a provider.
     */
    public function storeReview(Request $request, $id)
    {
        $user = $request->user();
        $condominiumId = $this->getCondominiumId($request);

        $provider = ServiceProvider::forCondominium($condominiumId)->find($id);

        if (!$provider) {
            return response()->json(['message' => 'Provider not found'], 404);
        }

        $validated = $request->validate([
            'rating'  => 'required|numeric|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        // Check if user already reviewed this provider
        $existing = ServiceProviderReview::where('service_provider_id', $provider->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            // Update existing review
            $existing->update([
                'rating'  => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]);
        } else {
            ServiceProviderReview::create([
                'service_provider_id' => $provider->id,
                'user_id'             => $user->id,
                'rating'              => $validated['rating'],
                'comment'             => $validated['comment'] ?? null,
            ]);
        }

        // Reload and return updated provider
        $provider->load(['categories', 'reviews.user']);

        return response()->json([
            'message' => $existing ? 'Reseña actualizada' : 'Reseña enviada correctamente',
            'data'    => $this->formatProviderDetail($provider),
        ]);
    }

    /**
     * List all categories.
     */
    public function categories()
    {
        $categories = ServiceProviderCategory::orderBy('name')->get();

        return response()->json([
            'message' => 'Categories retrieved',
            'data'    => $categories->map(fn($c) => [
                'id'   => $c->id,
                'name' => $c->name,
                'icon' => $c->icon,
            ]),
        ]);
    }

    // ── Helpers ─────────────────────────────────────────

    private function formatProvider(ServiceProvider $provider): array
    {
        return [
            'id'           => $provider->id,
            'name'         => $provider->name,
            'phone'        => $provider->phone,
            'email'        => $provider->email,
            'description'  => $provider->description,
            'photo_url'    => $provider->photo_url,
            'rating'       => $provider->average_rating,
            'review_count' => $provider->review_count,
            'categories'   => $provider->categories->map(fn($c) => [
                'id'   => $c->id,
                'name' => $c->name,
                'icon' => $c->icon,
            ]),
            'created_at' => $provider->created_at?->toIso8601String(),
        ];
    }

    private function formatProviderDetail(ServiceProvider $provider): array
    {
        $data = $this->formatProvider($provider);

        $data['reviews'] = $provider->reviews
            ->sortByDesc('created_at')
            ->values()
            ->map(fn($r) => [
                'id'          => $r->id,
                'author_name' => $r->user?->name ?? 'Anónimo',
                'rating'      => $r->rating,
                'comment'     => $r->comment,
                'date'        => $r->created_at?->toIso8601String(),
            ]);

        return $data;
    }
}
