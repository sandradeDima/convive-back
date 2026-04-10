<!DOCTYPE html>
<html>

<head>
    <title>Bienvenido a Convive</title>
</head>

<body>
    <h1>Hola, {{ $user->name }}</h1>
    <p>Has sido registrado como residente principal de la <strong>Unidad {{ $unit->name }}</strong> en el condominio
        <strong>{{ $condominium->name }}</strong>.
    </p>

    <p>Tus credenciales para acceder a la aplicación Convive son:</p>
    <ul>
        <li><strong>Email:</strong> {{ $user->email }}</li>
        <li><strong>Contraseña temporal:</strong> {{ $tempPassword }}</li>
    </ul>

    <p>Por seguridad, se te pedirá cambiar tu contraseña al iniciar sesión por primera vez.</p>

    <p>Desde la app podrás:</p>
    <ul>
        <li>Ver el estado de tus expensas</li>
        <li>Registrar comprobantes de pago</li>
        <li>Crear reclamos</li>
        <li>Reservar áreas comunes</li>
        <li>Recibir notificaciones del condominio</li>
    </ul>

    <p>Puedes descargar la aplicación aquí: <a href="#">[Enlace de Descarga]</a></p>

    <p>¡Bienvenido a bordo!</p>
</body>

</html>