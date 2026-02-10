<!DOCTYPE html>
<html>
<head>
    <title>Acceso Administrativo Concedido</title>
</head>
<body>
    <h1>Hola, {{ $user->name }}</h1>
    <p>Ahora tienes acceso administrativo al condominio <strong>{{ $condominium->name }}</strong> en Condolink.</p>
    
    <p>Puedes acceder con tus credenciales actuales.</p>

    <p>¡Gracias por usar Condolink!</p>
</body>
</html>
