<?php

use App\Models\ServiceProviderCategory;
use App\Models\ServiceProvider;
use App\Models\ServiceProviderReview;
use App\Models\User;
use App\Models\Condominium;

// ── Create Global Categories ──────────────────────────
$categories = [
    ['name' => 'Electricidad',       'icon' => 'electrical_services'],
    ['name' => 'Plomería',           'icon' => 'plumbing'],
    ['name' => 'Pintura',            'icon' => 'format_paint'],
    ['name' => 'Cerrajería',         'icon' => 'lock'],
    ['name' => 'Aire Acondicionado', 'icon' => 'ac_unit'],
    ['name' => 'Jardinería',         'icon' => 'grass'],
    ['name' => 'Limpieza',           'icon' => 'cleaning_services'],
    ['name' => 'Carpintería',        'icon' => 'carpenter'],
];

$categoryModels = [];
foreach ($categories as $cat) {
    $categoryModels[] = ServiceProviderCategory::firstOrCreate(
        ['name' => $cat['name']],
        ['icon' => $cat['icon']]
    );
}

echo "Created " . count($categoryModels) . " categories\n";

// ── Get first condominium ──────────────
$condo = Condominium::first();
if (!$condo) {
    echo "No condominium found!\n";
    return;
}
echo "Using condominium: {$condo->name} (ID: {$condo->id})\n";

// ── Create Service Providers ──────────────
$providersData = [
    [
        'name' => 'Juan Carlos Electricidad',
        'phone' => '+58 412-555-1234',
        'email' => 'juancarlos@email.com',
        'description' => 'Electricista certificado con más de 15 años de experiencia en instalaciones residenciales y comerciales.',
        'categories' => ['Electricidad'],
    ],
    [
        'name' => 'Plomería Express',
        'phone' => '+58 414-555-5678',
        'email' => 'plomeriaexpress@email.com',
        'description' => 'Servicio de plomería 24 horas. Emergencias, reparaciones y mantenimiento preventivo.',
        'categories' => ['Plomería'],
    ],
    [
        'name' => 'Pinturas y Acabados López',
        'phone' => '+58 416-555-9012',
        'email' => 'pinturaslopez@email.com',
        'description' => 'Expertos en pintura interior y exterior. Trabajos garantizados y materiales de primera calidad.',
        'categories' => ['Pintura'],
    ],
    [
        'name' => 'Cerrajería Segura',
        'phone' => '+58 424-555-3456',
        'email' => 'cerrajeriasegura@email.com',
        'description' => 'Apertura de puertas, cambio de cerraduras, instalación de sistemas de seguridad.',
        'categories' => ['Cerrajería'],
    ],
    [
        'name' => 'Aires Acondicionados Pro',
        'phone' => '+58 412-555-7890',
        'email' => 'airespro@email.com',
        'description' => 'Instalación, mantenimiento y reparación de aires acondicionados de todas las marcas.',
        'categories' => ['Aire Acondicionado'],
    ],
    [
        'name' => 'Jardines Verdes',
        'phone' => '+58 414-555-2345',
        'email' => 'jardinesverdes@email.com',
        'description' => 'Mantenimiento de jardines, diseño paisajístico, poda y fumigación.',
        'categories' => ['Jardinería'],
    ],
    [
        'name' => 'Servicios Integrales Casa',
        'phone' => '+58 416-555-8888',
        'email' => 'integralescasa@email.com',
        'description' => 'Ofrecemos servicios integrales para el hogar: electricidad, plomería y pintura.',
        'categories' => ['Electricidad', 'Plomería', 'Pintura'],
    ],
];

$users = User::take(3)->get();

foreach ($providersData as $pData) {
    $provider = ServiceProvider::create([
        'condominium_id' => $condo->id,
        'name' => $pData['name'],
        'phone' => $pData['phone'],
        'email' => $pData['email'],
        'description' => $pData['description'],
    ]);

    // Attach categories
    $catIds = collect($categoryModels)
        ->filter(fn($c) => in_array($c->name, $pData['categories']))
        ->pluck('id')
        ->toArray();
    $provider->categories()->attach($catIds);

    // Add random reviews
    $numReviews = rand(1, 3);
    foreach ($users->take($numReviews) as $user) {
        ServiceProviderReview::create([
            'service_provider_id' => $provider->id,
            'user_id' => $user->id,
            'rating' => rand(35, 50) / 10,
            'comment' => collect([
                'Excelente trabajo, muy profesional y puntual.',
                'Buen servicio, resolvió el problema rápido.',
                'Muy atento y cuidadoso con los detalles.',
                'Llegó a tiempo y el trabajo quedó impecable.',
                'Buena atención, precios justos.',
            ])->random(),
        ]);
    }

    echo "Created provider: {$provider->name} ({$numReviews} reviews)\n";
}

echo "\nDone! Created " . count($providersData) . " providers with reviews.\n";
