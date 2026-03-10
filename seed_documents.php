<?php

use App\Models\Document;
use App\Models\User;
use App\Models\Condominium;

$condo = Condominium::first();
if (!$condo) { echo "No condominiums!\n"; return; }

$admin = $condo->users()->first();
if (!$admin) { $admin = User::first(); }

echo "Condo: {$condo->name}, Admin: {$admin->name}\n";

Document::where('condominium_id', $condo->id)->delete();

// Create a dummy PDF file in storage
$storagePath = storage_path('app/public/documents');
if (!file_exists($storagePath)) mkdir($storagePath, 0755, true);

$dummyPdf = $storagePath . '/dummy.pdf';
if (!file_exists($dummyPdf)) {
    file_put_contents($dummyPdf, '%PDF-1.4 dummy');
}

$docs = [
    ['title' => 'Reglamento Interno de Convivencia', 'type' => 'reglamento', 'description' => 'Normas generales de convivencia para todos los residentes del condominio.', 'size' => 2516582, 'days' => 30],
    ['title' => 'Acta de Asamblea - Diciembre 2025', 'type' => 'acta', 'description' => 'Acta de la ultima asamblea ordinaria de copropietarios.', 'size' => 1258291, 'days' => 15],
    ['title' => 'Politicas de Uso de Areas Comunes', 'type' => 'reglamento', 'description' => 'Politicas para la reserva y uso de piscina, gimnasio y salon de eventos.', 'size' => 870400, 'days' => 60],
    ['title' => 'Presupuesto Anual 2026', 'type' => 'financiero', 'description' => 'Desglose del presupuesto aprobado para el anio 2026.', 'size' => 532480, 'days' => 10],
    ['title' => 'Comunicado: Mantenimiento de Ascensores', 'type' => 'comunicado', 'description' => 'Aviso sobre el mantenimiento programado de los ascensores.', 'size' => 327680, 'days' => 5],
];

foreach ($docs as $d) {
    $doc = Document::create([
        'condominium_id' => $condo->id,
        'uploaded_by' => $admin->id,
        'title' => $d['title'],
        'type' => $d['type'],
        'description' => $d['description'],
        'file_path' => 'documents/dummy.pdf',
        'file_name' => str_replace(' ', '_', strtolower($d['title'])) . '.pdf',
        'file_type' => 'pdf',
        'file_size' => $d['size'],
        'created_at' => now()->subDays($d['days']),
        'updated_at' => now()->subDays($d['days']),
    ]);
    echo "Created: {$doc->title}\n";
}

echo "\nDone! Created " . count($docs) . " documents.\n";
