<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\ServiceProvider;
use App\Models\ServiceProviderCategory;
use Illuminate\Http\Request;

class ServiceProviderController extends Controller
{
    use ResolvesCondominium;
    /**
     * List all providers for the condominium.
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
     * Create a new provider.
     */
    public function store(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'phone'        => ['required', 'string', 'max:50'],
            'email'        => ['nullable', 'email', 'max:255'],
            'description'  => ['nullable', 'string', 'max:2000'],
            'categories'   => ['required', 'array', 'min:1'],
            'categories.*' => ['integer', 'exists:service_provider_categories,id'],
        ]);

        $provider = ServiceProvider::create([
            'condominium_id' => $condominiumId,
            'name'           => $validated['name'],
            'phone'          => $validated['phone'],
            'email'          => $validated['email'] ?? null,
            'description'    => $validated['description'] ?? null,
        ]);

        $provider->categories()->attach($validated['categories']);
        $provider->load(['categories', 'reviews']);

        return response()->json([
            'message' => 'Provider created successfully',
            'data'    => $this->formatProvider($provider),
        ], 201);
    }

    /**
     * Update an existing provider.
     */
    public function update(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);
        $provider = ServiceProvider::forCondominium($condominiumId)->find($id);

        if (!$provider) {
            return response()->json(['message' => 'Provider not found'], 404);
        }

        $validated = $request->validate([
            'name'         => ['sometimes', 'string', 'max:255'],
            'phone'        => ['sometimes', 'string', 'max:50'],
            'email'        => ['nullable', 'email', 'max:255'],
            'description'  => ['nullable', 'string', 'max:2000'],
            'categories'   => ['sometimes', 'array', 'min:1'],
            'categories.*' => ['integer', 'exists:service_provider_categories,id'],
        ]);

        $provider->update(collect($validated)->except('categories')->toArray());

        if (isset($validated['categories'])) {
            $provider->categories()->sync($validated['categories']);
        }

        $provider->load(['categories', 'reviews']);

        return response()->json([
            'message' => 'Provider updated successfully',
            'data'    => $this->formatProvider($provider),
        ]);
    }

    /**
     * Delete a provider.
     */
    public function destroy(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);
        $provider = ServiceProvider::forCondominium($condominiumId)->find($id);

        if (!$provider) {
            return response()->json(['message' => 'Provider not found'], 404);
        }

        $provider->delete();

        return response()->json(['message' => 'Provider deleted successfully']);
    }

    /**
     * List all global categories.
     */
    public function categories()
    {
        $categories = ServiceProviderCategory::orderBy('name')->get();

        return response()->json([
            'message' => 'Categories retrieved successfully',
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
