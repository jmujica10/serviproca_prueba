<?php
require_once 'config.php';  // Tu conexión a BD y configuración
session_start();

$error = '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            $pdo = conectarDB();

            // Buscar usuario con ese correo y activo
            $stmt = $pdo->prepare("SELECT id, nombre FROM usuarios WHERE email = ? AND activo = 1");
            $stmt->execute([$email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario) {
                // Generar token y expiración (1 hora)
                $token = bin2hex(random_bytes(32));
                $expiracion = date('Y-m-d H:i:s', strtotime('+1 hour'));

                // Guardar token y expiración en la BD
                $stmt = $pdo->prepare("UPDATE usuarios SET token_recuperacion = ?, token_expiracion = ? WHERE id = ?");
                $stmt->execute([$token, $expiracion, $usuario['id']]);

                // Preparar email con enlace de recuperación
                $url_recovery = "http://localhost/serviproca_prueba/reset_password.php?token=$token";

                $asunto = "Recuperación de Contraseña - Serviproca";
                $mensaje_email = "Hola " . htmlspecialchars($usuario['nombre']) . ",\n\n";
                $mensaje_email .= "Recibimos una solicitud para restablecer tu contraseña. Si fuiste tú, haz clic en el siguiente enlace:\n\n";
                $mensaje_email .= "$url_recovery\n\n";
                $mensaje_email .= "Este enlace es válido por 1 hora.\n\n";
                $mensaje_email .= "Si no solicitaste este cambio, ignora este mensaje.\n\n";
                $mensaje_email .= "Saludos,\nEquipo Serviproca";

                $headers = "From: no-reply@serviproca.com\r\n";

                // Enviar email (requiere servidor mail configurado)
                if (mail($email, $asunto, $mensaje_email, $headers)) {
                    $mensaje = "Se ha enviado un enlace de recuperación a tu correo electrónico.";
                } else {
                    $error = "Error al enviar el correo. Intenta más tarde.";
                }
            } else {
                $error = "No existe una cuenta activa con ese correo.";
            }
        } catch (Exception $e) {
            $error = "Error del sistema: " . $e->getMessage();
        }
    } else {
        $error = "Por favor ingresa un correo válido.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recuperar Contraseña - Serviproca</title>
    <style>
        body {
            background-color: #0A192F;
            color: white;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .container {
            background-color: #112240;
            padding: 2rem;
            border-radius: 12px;
            width: 350px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        input[type="email"], button {
            width: 100%;
            padding: 0.6rem;
            margin-top: 1rem;
            border-radius: 6px;
            border: none;
            outline: none;
        }
        button {
            background-color: #64FFDA;
            color: #0A192F;
            font-weight: bold;
            cursor: pointer;
        }
        button:hover {
            background-color: #52E0C4;
        }
        .error {
            color: #FF6B6B;
            margin-top: 1rem;
        }
        .mensaje {
            color: #64FFDA;
            margin-top: 1rem;
        }
        a {
            color: #64FFDA;
            text-decoration: none;
            display: block;
            margin-top: 1rem;
            text-align: center;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Recuperar Contraseña</h2>
        <form method="POST" novalidate>
            <label for="email">Correo electrónico registrado</label>
            <input type="email" id="email" name="email" placeholder="tucorreo@ejemplo.com" required>
            <button type="submit">Enviar enlace</button>
        </form>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($mensaje): ?>
            <div class="mensaje"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>

        <a href="login.php">← Volver a iniciar sesión</a>
    </div>
</body>
</html>
