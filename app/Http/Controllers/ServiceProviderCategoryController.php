<?php

namespace App\Http\Controllers;

use App\Models\ServiceProviderCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ServiceProviderCategoryController extends Controller
{
    public function index()
    {
        $categories = ServiceProviderCategory::withCount('providers')
            ->orderBy('name')
            ->get();

        return Inertia::render('service-provider-categories/Index', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:service_provider_categories,name'],
            'icon' => ['nullable', 'string', 'max:100'],
        ]);

        ServiceProviderCategory::create([
            'name' => $validated['name'],
            'icon' => $validated['icon'] ?? 'build',
        ]);

        return redirect()->route('service-provider-categories.index')
            ->with('success', 'Categoría creada exitosamente');
    }

    public function update(Request $request, ServiceProviderCategory $serviceProviderCategory)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:service_provider_categories,name,' . $serviceProviderCategory->id],
            'icon' => ['nullable', 'string', 'max:100'],
        ]);

        $serviceProviderCategory->update([
            'name' => $validated['name'],
            'icon' => $validated['icon'] ?? $serviceProviderCategory->icon,
        ]);

        return redirect()->route('service-provider-categories.index')
            ->with('success', 'Categoría actualizada exitosamente');
    }

    public function destroy(ServiceProviderCategory $serviceProviderCategory)
    {
        if ($serviceProviderCategory->providers()->exists()) {
            return redirect()->route('service-provider-categories.index')
                ->with('error', 'No se puede eliminar una categoría que tiene proveedores asignados');
        }

        $serviceProviderCategory->delete();

        return redirect()->route('service-provider-categories.index')
            ->with('success', 'Categoría eliminada exitosamente');
    }
}
