<?php

use App\Models\Notification;

// Get admin user (ID 2 based on previous seeds)
$userId = 2;
$condoId = 1;

echo "Limpiando notificaciones existentes...\n";
Notification::where('user_id', $userId)->delete();

echo "Creando notificaciones de prueba...\n";

$notifications = [
    [
        'title' => 'Pago de expensas pendiente',
        'body' => 'Las unidades 101, 102 y 666 tienen expensas vencidas de Febrero 2026. Revisa el estado de cuenta.',
        'type' => 'expense',
        'image_path' => null,
        'created_at' => now()->subMinutes(5),
    ],
    [
        'title' => 'Nuevo reclamo registrado',
        'body' => 'El residente de la unidad 200 ha reportado un problema con la tubería del piso 3. Requiere atención urgente.',
        'type' => 'complaint',
        'image_path' => null,
        'created_at' => now()->subMinutes(30),
    ],
    [
        'title' => 'Reserva del salón confirmada',
        'body' => 'La reserva del Salón de Eventos para el 15 de marzo ha sido aprobada automáticamente.',
        'type' => 'reservation',
        'image_path' => null,
        'created_at' => now()->subHours(2),
    ],
    [
        'title' => 'Mantenimiento de piscina',
        'body' => 'Se realizará mantenimiento preventivo en la piscina el próximo lunes 12 de marzo. La piscina estará cerrada todo el día.',
        'type' => 'general',
        'image_path' => 'notifications/piscina_mantenimiento.jpg',
        'created_at' => now()->subHours(5),
    ],
    [
        'title' => 'Paquete recibido',
        'body' => 'Se ha recibido un paquete de MercadoLibre para el residente de la unidad 103. Favor recoger en recepción.',
        'type' => 'package',
        'image_path' => null,
        'created_at' => now()->subHours(8),
    ],
    [
        'title' => 'Actualización de áreas comunes',
        'body' => 'Se han actualizado las fotos del gimnasio renovado. ¡Mira las mejoras!',
        'type' => 'general',
        'image_path' => 'notifications/gimnasio_nuevo.jpg',
        'created_at' => now()->subDay(),
    ],
];

foreach ($notifications as $n) {
    Notification::create([
        'user_id' => $userId,
        'condominium_id' => $condoId,
        'title' => $n['title'],
        'body' => $n['body'],
        'type' => $n['type'],
        'image_path' => $n['image_path'],
        'created_at' => $n['created_at'],
        'updated_at' => $n['created_at'],
    ]);
    echo "  ✅ {$n['title']}\n";
}

echo "\n✅ Listo! " . Notification::where('user_id', $userId)->count() . " notificaciones creadas\n";
