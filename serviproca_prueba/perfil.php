<?php
require_once 'config.php';
requireLogin();

$mensaje = '';
$error = '';

// Obtener datos del usuario actual
try {
    $pdo = conectarDB();
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Obtener estadísticas del usuario
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM cotizaciones WHERE usuario_id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $total_cotizaciones = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM informes WHERE usuario_id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $total_informes = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM calendario WHERE usuario_id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $total_trabajos = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    $usuario = null;
    $total_cotizaciones = $total_informes = $total_trabajos = 0;
}

// Procesar actualización de perfil
if ($_POST && isset($_POST['accion'])) {
    try {
        $pdo = conectarDB();
        
        if ($_POST['accion'] == 'actualizar_perfil') {
            $nombre = trim($_POST['nombre']);
            $email = trim($_POST['email']);
            
            if (empty($nombre)) {
                $error = 'El nombre es obligatorio';
            } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'El formato del email no es válido';
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ? WHERE id = ?");
                $stmt->execute([$nombre, $email, $_SESSION['usuario_id']]);
                
                $_SESSION['nombre'] = $nombre;
                $mensaje = 'Perfil actualizado correctamente';
                
                // Recargar datos del usuario
                $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
                $stmt->execute([$_SESSION['usuario_id']]);
                $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        }
        
        if ($_POST['accion'] == 'cambiar_password') {
            $password_actual = $_POST['password_actual'];
            $password_nuevo = $_POST['password_nuevo'];
            $password_confirmar = $_POST['password_confirmar'];
            
            if (empty($password_actual) || empty($password_nuevo)) {
                $error = 'Todos los campos de contraseña son obligatorios';
            } elseif (strlen($password_nuevo) < 6) {
                $error = 'La nueva contraseña debe tener al menos 6 caracteres';
            } elseif ($password_nuevo !== $password_confirmar) {
                $error = 'Las contraseñas nuevas no coinciden';
            } elseif (!password_verify($password_actual, $usuario['password'])) {
                $error = 'La contraseña actual es incorrecta';
            } else {
                $password_hash = password_hash($password_nuevo, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
                $stmt->execute([$password_hash, $_SESSION['usuario_id']]);
                
                $mensaje = 'Contraseña cambiada correctamente';
            }
        }
        
    } catch (Exception $e) {
        $error = 'Error del sistema. Intente nuevamente.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .perfil-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .stats-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.2s ease;
        }
        .stats-card:hover {
            transform: translateY(-2px);
        }
        .avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-right: 1rem;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-tools"></i> SERVIPROCA
            </a>
            <span class="navbar-text text-white">
                <i class="fas fa-user-cog"></i> Mi Perfil
            </span>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home"></i> Inicio
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Alertas -->
        <?php if ($mensaje): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Header del perfil -->
        <div class="perfil-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="d-flex align-items-center">
                        <div class="avatar">
                            <i class="fas <?= $_SESSION['rol'] == 'admin' ? 'fa-user-shield' : 'fa-user' ?>"></i>
                        </div>
                        <div>
                            <h2 class="mb-1"><?= $usuario['nombre'] ?></h2>
                            <p class="mb-0 opacity-75">@<?= $usuario['usuario'] ?></p>
                            <small class="opacity-75">
                                <?= $_SESSION['rol'] == 'admin' ? 'Administrador' : 'Usuario' ?> • 
                                Miembro desde <?= date('M Y', strtotime($usuario['fecha_creacion'])) ?>
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-end">
                    <span class="badge bg-success fs-6">Activo</span>
                    <?php if ($_SESSION['rol'] == 'admin'): ?>
                        <br><br>
                        <a href="usuarios.php" class="btn btn-light btn-sm">
                            <i class="fas fa-users-cog"></i> Gestionar Usuarios
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Estadísticas del usuario -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stats-card text-center p-3">
                    <div class="text-primary">
                        <i class="fas fa-calculator fa-2x"></i>
                    </div>
                    <h3 class="mt-2"><?= $total_cotizaciones ?></h3>
                    <small class="text-muted">Cotizaciones Creadas</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card text-center p-3">
                    <div class="text-success">
                        <i class="fas fa-file-alt fa-2x"></i>
                    </div>
                    <h3 class="mt-2"><?= $total_informes ?></h3>
                    <small class="text-muted">Informes Generados</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card text-center p-3">
                    <div class="text-info">
                        <i class="fas fa-calendar-check fa-2x"></i>
                    </div>
                    <h3 class="mt-2"><?= $total_trabajos ?></h3>
                    <small class="text-muted">Trabajos Programados</small>
                </div>
            </div>
        </div>

        <!-- Formularios de configuración -->
        <div class="row">
            <!-- Actualizar perfil -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5><i class="fas fa-user-edit"></i> Actualizar Perfil</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="accion" value="actualizar_perfil">
                            
                            <div class="mb-3">
                                <label class="form-label">Nombre Completo</label>
                                <input type="text" class="form-control" name="nombre" 
                                       value="<?= htmlspecialchars($usuario['nombre']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?= htmlspecialchars($usuario['email']) ?>" 
                                       placeholder="correo@ejemplo.com">
                                <small class="text-muted">Para recuperación de contraseña</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Usuario</label>
                                <input type="text" class="form-control" 
                                       value="<?= htmlspecialchars($usuario['usuario']) ?>" 
                                       disabled>
                                <small class="text-muted">El nombre de usuario no se puede cambiar</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Rol</label>
                                <input type="text" class="form-control" 
                                       value="<?= $_SESSION['rol'] == 'admin' ? 'Administrador' : 'Usuario' ?>" 
                                       disabled>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Actualizar Perfil
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Cambiar contraseña -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-warning text-white">
                        <h5><i class="fas fa-key"></i> Cambiar Contraseña</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" onsubmit="return validarPassword()">
                            <input type="hidden" name="accion" value="cambiar_password">
                            
                            <div class="mb-3">
                                <label class="form-label">Contraseña Actual</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password_actual" 
                                           name="password_actual" required>
                                    <button class="btn btn-outline-secondary" type="button" 
                                            onclick="togglePasswordVisibility('password_actual')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Nueva Contraseña</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password_nuevo" 
                                           name="password_nuevo" required minlength="6">
                                    <button class="btn btn-outline-secondary" type="button" 
                                            onclick="togglePasswordVisibility('password_nuevo')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Mínimo 6 caracteres</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Confirmar Nueva Contraseña</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password_confirmar" 
                                           name="password_confirmar" required>
                                    <button class="btn btn-outline-secondary" type="button" 
                                            onclick="togglePasswordVisibility('password_confirmar')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <small id="passwordMatch" class="text-muted">Las contraseñas deben coincidir</small>
                            </div>
                            
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-key"></i> Cambiar Contraseña
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información adicional -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle"></i> Información de la Cuenta</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Fecha de Registro:</strong> <?= date('d/m/Y H:i', strtotime($usuario['fecha_creacion'])) ?></p>
                                <p><strong>Último Acceso:</strong> 
                                    <?= $usuario['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($usuario['ultimo_acceso'])) : 'Nunca' ?>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Estado:</strong> <span class="badge bg-success">Activo</span></p>
                                <p><strong>Permisos:</strong> <?= $_SESSION['rol'] == 'admin' ? 'Administrador completo' : 'Usuario estándar' ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePasswordVisibility(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        function validarPassword() {
            const nuevo = document.getElementById('password_nuevo').value;
            const confirmar = document.getElementById('password_confirmar').value;
            
            if (nuevo !== confirmar) {
                alert('Las contraseñas nuevas no coinciden');
                return false;
            }
            
            if (nuevo.length < 6) {
                alert('La nueva contraseña debe tener al menos 6 caracteres');
                return false;
            }
            
            return true;
        }
        
        // Validar contraseñas en tiempo real
        document.getElementById('password_confirmar').addEventListener('keyup', function() {
            const nuevo = document.getElementById('password_nuevo').value;
            const confirmar = this.value;
            const matchElement = document.getElementById('passwordMatch');
            
            if (confirmar === '') {
                matchElement.textContent = 'Las contraseñas deben coincidir';
                matchElement.className = 'text-muted';
            } else if (nuevo === confirmar) {
                matchElement.textContent = '✓ Las contraseñas coinciden';
                matchElement.className = 'text-success';
            } else {
                matchElement.textContent = '✗ Las contraseñas no coinciden';
                matchElement.className = 'text-danger';
            }
        });
    </script>
</body>
</html>