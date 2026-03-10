<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\CommonArea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CommonAreaController extends Controller
{
    use ResolvesCondominium;
    public function index(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $areas = CommonArea::where('condominium_id', $condominiumId)
            ->orderBy('name')
            ->get()
            ->map(fn($a) => $this->appendImageUrl($a));

        return response()->json([
            'message' => 'Common areas retrieved successfully',
            'data'    => $areas,
        ]);
    }

    public function store(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'description'  => ['nullable', 'string'],
            'status'       => ['required', 'in:active,maintenance,inactive'],
            'pricing_type' => ['required', 'in:free,hourly,fixed'],
            'price'        => ['nullable', 'numeric', 'min:0'],
            'open_time'    => ['nullable', 'date_format:H:i'],
            'close_time'   => ['nullable', 'date_format:H:i'],
            'capacity'     => ['nullable', 'integer', 'min:1'],
            'conditions'   => ['nullable', 'string'],
            'image'        => ['nullable', 'image', 'max:5120'],
        ]);

        $validated['condominium_id'] = $condominiumId;

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')
                ->store('common_areas', 'public');
        }

        unset($validated['image']);

        $area = CommonArea::create($validated);

        return response()->json([
            'message' => 'Common area created successfully',
            'data'    => $this->appendImageUrl($area),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $area = CommonArea::find($id);

        if (!$area) {
            return response()->json(['message' => 'Common area not found'], 404);
        }

        $condominiumId = $this->getCondominiumId($request);
        if ($area->condominium_id !== $condominiumId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name'         => ['sometimes', 'required', 'string', 'max:255'],
            'description'  => ['nullable', 'string'],
            'status'       => ['sometimes', 'required', 'in:active,maintenance,inactive'],
            'pricing_type' => ['sometimes', 'required', 'in:free,hourly,fixed'],
            'price'        => ['nullable', 'numeric', 'min:0'],
            'open_time'    => ['nullable', 'date_format:H:i'],
            'close_time'   => ['nullable', 'date_format:H:i'],
            'capacity'     => ['nullable', 'integer', 'min:1'],
            'conditions'   => ['nullable', 'string'],
            'image'        => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            if ($area->image_path) {
                Storage::disk('public')->delete($area->image_path);
            }
            $validated['image_path'] = $request->file('image')
                ->store('common_areas', 'public');
        }

        unset($validated['image']);

        $area->update($validated);

        return response()->json([
            'message' => 'Common area updated successfully',
            'data'    => $this->appendImageUrl($area->fresh()),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $area = CommonArea::find($id);

        if (!$area) {
            return response()->json(['message' => 'Common area not found'], 404);
        }

        $condominiumId = $this->getCondominiumId($request);
        if ($area->condominium_id !== $condominiumId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($area->image_path) {
            Storage::disk('public')->delete($area->image_path);
        }

        $area->delete();

        return response()->json(['message' => 'Common area deleted successfully']);
    }

    /** Appends a full image_url based on the stored path. */
    private function appendImageUrl(CommonArea $area): array
    {
        $data = $area->toArray();
        $data['image_url'] = $area->image_path
            ? 'storage/' . $area->image_path
            : null;
        return $data;
    }
}
