<?php

use App\Models\Complaint;
use App\Models\User;
use App\Models\Unit;
use App\Models\Condominium;

$condo = Condominium::first();
if (!$condo) {
    echo "No condominiums found!\n";
    return;
}

echo "Condominium: {$condo->name} (ID: {$condo->id})\n";

$units = Unit::where('condominium_id', $condo->id)->with('residents')->get();
$residents = [];
foreach ($units as $unit) {
    foreach ($unit->residents as $resident) {
        $residents[] = ['user' => $resident, 'unit' => $unit];
    }
}

if (empty($residents)) {
    echo "No residents found! Using admin user.\n";
    $adminUser = User::first();
    $residents = [['user' => $adminUser, 'unit' => $units->first()]];
}

echo "Found " . count($residents) . " residents\n";

Complaint::where('condominium_id', $condo->id)->delete();

$complaints = [
    ['title' => 'Ruido excesivo en horario nocturno', 'description' => 'Se reporta ruido excesivo proveniente de la unidad vecina durante las horas de la noche. El ruido incluye musica alta y conversaciones en voz elevada.', 'status' => 'pendiente'],
    ['title' => 'Fuga de agua en pasillo del tercer piso', 'description' => 'Hay una fuga de agua en el pasillo del tercer piso cerca del elevador. El agua se esta acumulando y puede causar accidentes.', 'status' => 'atendido', 'resolution_note' => 'Se reparo la tuberia danada. El equipo de mantenimiento realizo la intervencion el mismo dia del reporte.', 'resolved_at' => now()->subDays(2)],
    ['title' => 'Iluminacion deficiente en estacionamiento', 'description' => 'Las luces del estacionamiento B no funcionan correctamente. Varias lamparas estan fundidas y el area queda muy oscura durante la noche.', 'status' => 'pendiente'],
    ['title' => 'Ascensor fuera de servicio', 'description' => 'El ascensor del edificio A esta fuera de servicio desde hace 2 dias. Esto afecta especialmente a personas mayores.', 'status' => 'atendido', 'resolution_note' => 'El tecnico realizo mantenimiento preventivo y correctivo. El ascensor se encuentra operativo nuevamente.', 'resolved_at' => now()->subDays(5)],
    ['title' => 'Mascota sin correa en areas comunes', 'description' => 'Se ha visto a un perro grande sin correa en las areas comunes en multiples ocasiones. Esto genera preocupacion entre los residentes con ninos.', 'status' => 'pendiente'],
    ['title' => 'Reclamo duplicado - ascensor', 'description' => 'Este reclamo fue duplicado del reporte del ascensor que ya fue atendido anteriormente.', 'status' => 'descartado', 'rejection_note' => 'Reclamo duplicado. El problema del ascensor ya fue resuelto.'],
    ['title' => 'Basura acumulada en area de contenedores', 'description' => 'Los contenedores de basura estan desbordados y hay residuos en el piso. El servicio de recoleccion no ha pasado en los ultimos 3 dias.', 'status' => 'pendiente'],
];

$daysAgo = [2, 4, 5, 8, 8, 12, 1];

foreach ($complaints as $i => $data) {
    $r = $residents[$i % count($residents)];
    $complaint = Complaint::create([
        'condominium_id' => $condo->id,
        'user_id' => $r['user']->id,
        'unit_id' => $r['unit']?->id,
        'title' => $data['title'],
        'description' => $data['description'],
        'status' => $data['status'],
        'resolution_note' => $data['resolution_note'] ?? null,
        'rejection_note' => $data['rejection_note'] ?? null,
        'resolved_at' => $data['resolved_at'] ?? null,
        'created_at' => now()->subDays($daysAgo[$i]),
        'updated_at' => now()->subDays($daysAgo[$i]),
    ]);
    echo "Created: {$complaint->title} [{$complaint->status}]\n";
}

echo "\nDone! Created " . count($complaints) . " complaints.\n";
