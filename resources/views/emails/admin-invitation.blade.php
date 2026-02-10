<!DOCTYPE html>
<html>
<head>
    <title>Invitación a Condolink</title>
</head>
<body>
    <h1>Hola, {{ $user->name }}</h1>
    <p>Has sido invitado a administrar el condominio <strong>{{ $condominium->name }}</strong> en Condolink.</p>
    
    <p>Tus credenciales temporales son:</p>
    <ul>
        <li><strong>Email:</strong> {{ $user->email }}</li>
        <li><strong>Contraseña temporal:</strong> {{ $tempPassword }}</li>
    </ul>

    <p>Por seguridad, se te pedirá cambiar tu contraseña al iniciar sesión por primera vez.</p>

    <p>Puedes descargar la aplicación aquí: <a href="#">[Enlace de Descarga]</a></p>

    <p>¡Bienvenido a bordo!</p>
</body>
</html>
