<?php

namespace App\Http\Controllers;

use App\Models\ServiceProviderCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ServiceProviderCategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $categories = ServiceProviderCategory::withCount('providers')
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('service-provider-categories/Index', [
            'categories' => $categories,
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:service_provider_categories,name'],
            'icon' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'El nombre de la categoría es obligatorio.',
            'name.unique' => 'Esta categoría ya existe.',
            'name.max' => 'El nombre no puede tener más de 255 caracteres.',
            'icon.max' => 'El icono es demasiado largo.',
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
