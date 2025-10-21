<?php
require_once 'config.php';
session_start();

$error = '';
$mensaje = '';
$mostrar_form = false;

// Obtener token de la URL
$token = $_GET['token'] ?? '';

if (!$token) {
    $error = "Token inválido.";
} else {
    try {
        $pdo = conectarDB();

        // Verificar token válido y no expirado
        $stmt = $pdo->prepare("SELECT id, nombre FROM usuarios WHERE token_recuperacion = ? AND token_expiracion > NOW() AND activo = 1");
        $stmt->execute([$token]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            $error = "Token inválido o expirado.";
        } else {
            $mostrar_form = true;

            // Procesar nuevo password
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $password1 = $_POST['password1'] ?? '';
                $password2 = $_POST['password2'] ?? '';

                if (!$password1 || !$password2) {
                    $error = "Por favor complete ambos campos de contraseña.";
                } elseif ($password1 !== $password2) {
                    $error = "Las contraseñas no coinciden.";
                } elseif (strlen($password1) < 6) {
                    $error = "La contraseña debe tener al menos 6 caracteres.";
                } else {
                    // Hashear la nueva contraseña
                    $hash = password_hash($password1, PASSWORD_DEFAULT);

                    // Actualizar contraseña y eliminar token
                    $stmt = $pdo->prepare("UPDATE usuarios SET password = ?, token_recuperacion = NULL, token_expiracion = NULL WHERE id = ?");
                    $stmt->execute([$hash, $usuario['id']]);

                    $mensaje = "Contraseña actualizada correctamente. Puedes iniciar sesión ahora.";
                    $mostrar_form = false;
                }
            }
        }
    } catch (Exception $e) {
        $error = "Error del sistema: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Restablecer Contraseña - Serviproca</title>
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
        input[type="password"], button {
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
        <h2>Restablecer Contraseña</h2>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($mensaje): ?>
            <div class="mensaje"><?= htmlspecialchars($mensaje) ?></div>
            <a href="login.php">Iniciar sesión</a>
        <?php endif; ?>

        <?php if ($mostrar_form): ?>
            <form method="POST" novalidate>
                <label for="password1">Nueva contraseña</label>
                <input type="password" id="password1" name="password1" placeholder="Nueva contraseña" required minlength="6" />
                
                <label for="password2">Confirmar contraseña</label>
                <input type="password" id="password2" name="password2" placeholder="Confirmar contraseña" required minlength="6" />

                <button type="submit">Actualizar contraseña</button>
            </form>
        <?php endif; ?>

        <a href="login.php">← Volver a iniciar sesión</a>
    </div>
</body>
</html>
