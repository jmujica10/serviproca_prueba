<?php
require_once 'config.php';
require_once 'cifrado.php'; // Cifrado AES-256 para datos sensibles

$error = '';
$mensaje_logout = '';

// Si ya está logueado, redirigir al inicio
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Mensaje de logout
if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $mensaje_logout = 'Sesión cerrada correctamente. ¡Hasta pronto!';
}

// Procesar login
if ($_POST) {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($usuario) && !empty($password)) {
        try {
            $pdo = conectarDB();
            $stmt = $pdo->prepare("SELECT id, usuario, password, nombre, rol FROM usuarios WHERE usuario = ? AND activo = 1");
            $stmt->execute([$usuario]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Guardar sesión
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['usuario'] = $user['usuario'];
                $_SESSION['nombre'] = $user['nombre'];
                $_SESSION['rol'] = $user['rol'];

                // Descifrar teléfono si está almacenado cifrado
                if (!empty($user['telefono'])) {
                    $_SESSION['telefono'] = descifrar($user['telefono']);
                }
                
                // Actualizar último acceso
                $stmt = $pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);
                
                header('Location: index.php');
                exit;
            } else {
                $error = 'Usuario o contraseña incorrectos';
            }
        } catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
}

    } else {
        $error = 'Por favor complete todos los campos';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Empresa Aire</title>
    <style>
        body {
            background-color: #0A192F;
            font-family: Arial, sans-serif;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 1rem;
            box-sizing: border-box;
        }
        .login-container {
            background-color: #112240;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0px 4px 15px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 400px;
            text-align: center;
            animation: fadeIn 1s ease-in-out;
            box-sizing: border-box;
        }
        @keyframes fadeIn {
            from {opacity: 0; transform: scale(0.9);}
            to {opacity: 1; transform: scale(1);}
        }
        h1 {
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }
        .header-flex {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }
        .icon {
            font-size: 60px;
            animation: spin 3s linear infinite;
            flex-shrink: 0;
        }
        @keyframes spin {
            0% {transform: rotate(0deg);}
            100% {transform: rotate(360deg);}
        }
        .brand-text {
            text-align: left;
        }
        .brand-text h2 {
            font-size: 2rem;
            margin: 0;
            font-weight: 900;
            color: white;
            text-shadow: 0 0 3px rgba(255, 255, 255, 0.3);
        }
        .brand-text p {
            margin: 0;
            font-size: 1rem;
            font-style: italic;
            color: #A0CFFF;
        }
        input {
            width: 100%;
            padding: 0.75rem;
            margin: 0.5rem 0;
            border-radius: 6px;
            border: none;
            outline: none;
            font-size: 16px;
            box-sizing: border-box;
        }
        button {
            background-color: #64FFDA;
            color: #0A192F;
            font-weight: bold;
            padding: 0.75rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            box-sizing: border-box;
        }
        button:hover {
            background-color: #52E0C4;
        }
        .error {
            color: #FF6B6B;
            font-size: 14px;
            margin-top: 0.5rem;
        }
        .mensaje {
            color: #64FFDA;
            font-size: 14px;
            margin-top: 0.5rem;
        }
        .forgot-password {
            margin-top: 1rem;
            text-align: right;
        }
        .forgot-password a {
            color: #64FFDA;
            text-decoration: none;
            font-size: 14px;
        }
        .forgot-password a:hover {
            text-decoration: underline;
        }

        /* Media queries para dispositivos móviles */
        @media (max-width: 480px) {
            body {
                padding: 0.5rem;
            }
            .login-container {
                padding: 1.5rem;
                margin: 0;
            }
            .header-flex {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            .brand-text {
                text-align: center;
            }
            .brand-text h2 {
                font-size: 1.5rem;
            }
            .brand-text p {
                font-size: 0.9rem;
            }
            .icon {
                font-size: 50px;
            }
            h1 {
                font-size: 1.3rem;
            }
            input, button {
                padding: 1rem;
                font-size: 16px;
            }
        }

        @media (max-width: 320px) {
            .login-container {
                padding: 1rem;
            }
            .brand-text h2 {
                font-size: 1.3rem;
            }
            .brand-text p {
                font-size: 0.8rem;
            }
            .icon {
                font-size: 40px;
            }
        }

        /* Evitar zoom en iOS al hacer focus en inputs */
        @media screen and (-webkit-min-device-pixel-ratio: 0) {
            input[type="text"],
            input[type="password"] {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="header-flex">
            <div class="icon">❄️</div>
            <div class="brand-text">
                <h2>SERVIPROCA S.A</h2>
                <p>Especialistas en Aires Acondicionados</p>
            </div>
        </div>

        <h1>Iniciar Sesión</h1>

        <?php if ($mensaje_logout): ?>
            <p class="mensaje"><?= htmlspecialchars($mensaje_logout) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="usuario" placeholder="Usuario" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit">Ingresar</button>
        </form>

        <div class="forgot-password">
            <a href="recuperar_password.php">¿Olvidaste tu contraseña?</a>
        </div>
    </div>
</body>
</html>