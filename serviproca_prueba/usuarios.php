<?php
require_once 'config.php';
requireLogin();

// Solo administradores pueden acceder
if ($_SESSION['rol'] !== 'admin') {
    header('Location: index.php?error=acceso_denegado');
    exit;
}

$mensaje = '';
$error = '';

// === CLASE DE CIFRADO SERVIPROCA AGREGADA ===
class CifradoSERVIPROCA {
    private $clave = [0x5A, 0x3C, 0x9F, 0x12, 0x87, 0x45, 0xBC, 0x78];
    private static $contador = 0;
    
    public function cifrarComando($comando) {
        $byte_entrada = ord($comando);
        $clave_byte = $this->clave[0]; // Usar primera clave para comandos
        
        // XOR con clave
        $con_xor = $byte_entrada ^ $clave_byte;
        
        // Rotación de bits
        $rotacion = 2; // Rotación fija para comandos
        $cifrado = (($con_xor << $rotacion) | ($con_xor >> (8 - $rotacion))) & 0xFF;
        
        return [
            'original' => $comando,
            'cifrado' => sprintf('0x%02X', $cifrado),
            'decimal' => $cifrado,
            'accion' => $this->getDescripcionComando($comando)
        ];
    }
    
    private function getDescripcionComando($comando) {
        switch($comando) {
            case 'A': return 'Usuario creado - LED ON';
            case 'B': return 'Usuario eliminado - LED OFF';
            case 'T': return 'Test del sistema';
            default: return 'Comando desconocido';
        }
    }
}

// Procesar creación de nuevo usuario (MODIFICADO para incluir cifrado)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'crear_usuario') {
    try {
        $pdo = conectarDB();
        
        // Validar campos obligatorios
        if (empty($_POST['usuario']) || empty($_POST['password']) || empty($_POST['nombre']) || empty($_POST['rol'])) {
            $error = "Todos los campos obligatorios deben estar completos";
        } else {
            // Verificar que el usuario no exista
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ?");
            $stmt->execute([$_POST['usuario']]);
            
            if ($stmt->fetchColumn() > 0) {
                $error = "El nombre de usuario ya existe";
            } else {
                // Crear el usuario
                $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, password, nombre, email, rol, activo) VALUES (?, ?, ?, ?, ?, 1)");
                $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
                
                if ($stmt->execute([$_POST['usuario'], $password_hash, $_POST['nombre'], $_POST['email'], $_POST['rol']])) {
                    $tipo_usuario = $_POST['rol'] === 'admin' ? 'Administrador' : 'Técnico';
                    
                    // === INTEGRACIÓN CIFRADO ARDUINO ===
                    $cifrado = new CifradoSERVIPROCA();
                    $comando_arduino = $cifrado->cifrarComando('A'); // LED ON para usuario creado
                    
                    // Guardar información del cifrado en sesión
                    $_SESSION['ultimo_cifrado_usuario'] = [
                        'accion' => "Usuario {$tipo_usuario} creado exitosamente",
                        'usuario' => $_POST['usuario'],
                        'nombre' => $_POST['nombre'],
                        'comando_arduino' => $comando_arduino,
                        'timestamp' => date('H:i:s')
                    ];
                    
                    $mensaje = "{$tipo_usuario} '{$_POST['nombre']}' creado correctamente con cifrado SERVIPROCA";
                } else {
                    $error = "Error al crear el usuario";
                }
            }
        }
    } catch (Exception $e) {
        $error = "Error en la base de datos: " . $e->getMessage();
    }
}

// Procesar acciones (MODIFICADO para incluir cifrado en eliminación)
if (isset($_GET['accion'])) {
    try {
        $pdo = conectarDB();
        
        if ($_GET['accion'] === 'activar' && isset($_GET['id'])) {
            $stmt = $pdo->prepare("UPDATE usuarios SET activo = 1 WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $mensaje = "Usuario activado correctamente";
        }
        
        if ($_GET['accion'] === 'desactivar' && isset($_GET['id'])) {
            if ($_GET['id'] == $_SESSION['usuario_id']) {
                $error = "No puedes desactivar tu propia cuenta";
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET activo = 0 WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                $mensaje = "Usuario desactivado correctamente";
            }
        }
        
        if ($_GET['accion'] === 'hacer_admin' && isset($_GET['id'])) {
            $stmt = $pdo->prepare("UPDATE usuarios SET rol = 'admin' WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $mensaje = "Usuario promovido a administrador";
        }
        
        if ($_GET['accion'] === 'quitar_admin' && isset($_GET['id'])) {
            if ($_GET['id'] == $_SESSION['usuario_id']) {
                $error = "No puedes quitarte los permisos de administrador";
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET rol = 'usuario' WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                $mensaje = "Permisos de administrador removidos";
            }
        }
        
        if ($_GET['accion'] === 'eliminar' && isset($_GET['id'])) {
            if ($_GET['id'] == $_SESSION['usuario_id']) {
                $error = "No puedes eliminar tu propia cuenta";
            } else {
                // Verificar si el usuario tiene actividad (cotizaciones, informes, etc.)
                $stmt = $pdo->prepare("
                    SELECT 
                        (SELECT COUNT(*) FROM cotizaciones WHERE usuario_id = ?) as cotizaciones,
                        (SELECT COUNT(*) FROM informes WHERE usuario_id = ?) as informes,
                        (SELECT COUNT(*) FROM calendario WHERE usuario_id = ?) as trabajos
                ");
                $stmt->execute([$_GET['id'], $_GET['id'], $_GET['id']]);
                $actividad = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $total_actividad = $actividad['cotizaciones'] + $actividad['informes'] + $actividad['trabajos'];
                
                // === INTEGRACIÓN CIFRADO ARDUINO PARA ELIMINACIÓN ===
                $cifrado = new CifradoSERVIPROCA();
                $comando_arduino = $cifrado->cifrarComando('B'); // LED OFF para usuario eliminado
                
                // Obtener nombre del usuario para el log
                $stmt_nombre = $pdo->prepare("SELECT nombre FROM usuarios WHERE id = ?");
                $stmt_nombre->execute([$_GET['id']]);
                $usuario_nombre = $stmt_nombre->fetchColumn();
                
                if ($total_actividad > 0) {
                    // Si tiene actividad, solo desactivar en lugar de eliminar
                    $stmt = $pdo->prepare("UPDATE usuarios SET activo = 0 WHERE id = ?");
                    $stmt->execute([$_GET['id']]);
                    $mensaje = "Usuario desactivado (no eliminado debido a actividad existente: {$actividad['cotizaciones']} cotizaciones, {$actividad['informes']} informes, {$actividad['trabajos']} trabajos)";
                    
                    $comando_arduino['accion'] = 'Usuario desactivado - LED OFF';
                } else {
                    // Si no tiene actividad, eliminar completamente
                    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
                    if ($stmt->execute([$_GET['id']])) {
                        $mensaje = "Usuario eliminado permanentemente del sistema";
                    } else {
                        $error = "Error al eliminar el usuario";
                    }
                }
                
                // Guardar comando Arduino en sesión
                $_SESSION['ultimo_cifrado_usuario'] = [
                    'accion' => $total_actividad > 0 ? 'Usuario desactivado por seguridad' : 'Usuario eliminado permanentemente',
                    'usuario' => $usuario_nombre,
                    'comando_arduino' => $comando_arduino,
                    'timestamp' => date('H:i:s')
                ];
            }
        }
        
    } catch (Exception $e) {
        $error = "Error al procesar la acción: " . $e->getMessage();
    }
}

// Obtener lista de usuarios
try {
    $pdo = conectarDB();
    $stmt = $pdo->query("
        SELECT u.*, 
        (SELECT COUNT(*) FROM cotizaciones WHERE usuario_id = u.id) as total_cotizaciones,
        (SELECT COUNT(*) FROM informes WHERE usuario_id = u.id) as total_informes,
        (SELECT COUNT(*) FROM calendario WHERE usuario_id = u.id) as total_trabajos
        FROM usuarios u 
        ORDER BY u.activo DESC, u.rol DESC, u.nombre
    ");
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $usuarios = [];
}

// Obtener último cifrado si existe
$ultimo_cifrado = $_SESSION['ultimo_cifrado_usuario'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .usuario-card {
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            margin-bottom: 1.5rem;
        }
        .usuario-card:hover {
            transform: translateY(-3px);
        }
        .usuario-header {
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
        }
        .admin-header {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
            color: white;
        }
        .user-header {
            background: linear-gradient(135deg, #007bff 0%, #6f42c1 100%);
            color: white;
        }
        .inactive-header {
            background: linear-gradient(135deg, #6c757d 0%, #adb5bd 100%);
            color: white;
        }
        .stats-badge {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.875rem;
            margin: 0.25rem;
        }
        .btn-eliminar {
            background: linear-gradient(45deg, #dc3545, #ff6b6b);
            border: none;
            color: white;
        }
        .btn-eliminar:hover {
            background: linear-gradient(45deg, #c82333, #ff5252);
            color: white;
            transform: scale(1.05);
        }
        .activity-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 5px;
        }
        .high-activity { background-color: #28a745; }
        .medium-activity { background-color: #ffc107; }
        .low-activity { background-color: #dc3545; }
        .no-activity { background-color: #6c757d; }
        
        /* Estilos para validación de contraseña */
        .password-requirements {
            font-size: 0.875rem;
        }
        .requirement.valid {
            color: #28a745 !important;
        }
        .requirement.valid i {
            color: #28a745 !important;
        }
        .requirement.invalid {
            color: #dc3545 !important;
        }
        .requirement.invalid i {
            color: #dc3545 !important;
        }
        .password-strength-meter .progress-bar {
            transition: all 0.3s ease;
        }
        .strength-weak { background-color: #dc3545; }
        .strength-medium { background-color: #ffc107; }
        .strength-strong { background-color: #28a745; }
        .strength-very-strong { background-color: #20c997; }
        
        #password:invalid {
            border-color: #dc3545;
        }
        #password:valid {
            border-color: #28a745;
        }
        
        /* === ESTILOS AGREGADOS PARA CIFRADO === */
        .cifrado-panel {
            background: linear-gradient(45deg, #000 0%, #1a1a1a 100%);
            color: #00ff00;
            font-family: 'Courier New', monospace;
            padding: 20px;
            border-radius: 10px;
            border: 2px solid #00ff00;
            margin: 20px 0;
        }
        .arduino-command {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-weight: bold;
            display: inline-block;
            font-family: 'Courier New', monospace;
        }
        .cifrado-badge {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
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
                <i class="fas fa-users-cog"></i> Gestión de Usuarios
                <!-- === BADGE CIFRADO AGREGADO === -->
                <span class="cifrado-badge ms-2">
                    <i class="fas fa-lock"></i> Cifrado XOR
                </span>
            </span>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home"></i> Inicio
                </a>
                <a class="nav-link" href="control_arduino.php">
                    <i class="fas fa-microchip"></i> Control Arduino
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- === PANEL DE CIFRADO AGREGADO === -->
        <?php if ($ultimo_cifrado): ?>
            <div class="cifrado-panel">
                <div class="row">
                    <div class="col-12 mb-3">
                        <h5 class="text-success">
                            <i class="fas fa-microchip me-2"></i>Último Comando Arduino Generado
                        </h5>
                        <p class="mb-1"><strong>Acción:</strong> <?= $ultimo_cifrado['accion'] ?></p>
                        <small class="text-info">Generado a las <?= $ultimo_cifrado['timestamp'] ?></small>
                    </div>
                    <div class="col-md-4">
                        <strong>Usuario:</strong><br>
                        <span class="fs-5"><?= $ultimo_cifrado['usuario'] ?></span>
                        <?php if (isset($ultimo_cifrado['nombre'])): ?>
                            <br><small><?= $ultimo_cifrado['nombre'] ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <strong>Comando Arduino:</strong><br>
                        <div class="arduino-command mt-2">
                            <?= $ultimo_cifrado['comando_arduino']['cifrado'] ?> 
                            → '<?= $ultimo_cifrado['comando_arduino']['original'] ?>'
                        </div>
                    </div>
                    <div class="col-md-4">
                        <strong>Instrucciones:</strong><br>
                        <small>
                            1. Ve a Tinkercad<br>
                            2. Monitor Serial<br>
                            3. Escribe: <code><?= $ultimo_cifrado['comando_arduino']['original'] ?></code><br>
                            4. ¡Observa el LED!
                        </small>
                    </div>
                </div>
                <div class="col-12 mt-3">
                    <div class="alert alert-info mb-0">
                        <small>
                            <i class="fas fa-info-circle me-2"></i>
                            <strong><?= $ultimo_cifrado['comando_arduino']['accion'] ?></strong> 
                            - Sistema de cifrado SERVIPROCA activado
                        </small>
                    </div>
                </div>
            </div>
        <?php endif; ?>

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

        <!-- Header -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h2><i class="fas fa-users-cog text-primary"></i> Gestión de Usuarios</h2>
                <p class="text-muted">
                    Administrar cuentas de usuario del sistema
                    <!-- === DESCRIPCIÓN CIFRADO AGREGADA === -->
                    <span class="cifrado-badge ms-2">
                        <i class="fas fa-shield-alt"></i> Con cifrado XOR + rotación integrado
                    </span>
                </p>
            </div>
            <div class="col-md-4 text-end">
                <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#modalNuevoUsuario">
                    <i class="fas fa-user-plus"></i> Nuevo Usuario
                    <!-- === BADGE CIFRADO EN BOTÓN === -->
                    <small class="d-block" style="font-size: 0.7em;">
                        <i class="fas fa-microchip"></i> + Arduino
                    </small>
                </button>
            </div>
        </div>

        <!-- Estadísticas rápidas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="text-primary"><?= count($usuarios) ?></h3>
                        <small class="text-muted">Total Usuarios</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="text-success"><?= count(array_filter($usuarios, fn($u) => $u['activo'] == 1)) ?></h3>
                        <small class="text-muted">Activos</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="text-warning"><?= count(array_filter($usuarios, fn($u) => $u['rol'] == 'admin')) ?></h3>
                        <small class="text-muted">Administradores</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="text-info"><?= count(array_filter($usuarios, fn($u) => $u['rol'] == 'usuario')) ?></h3>
                        <small class="text-muted">Técnicos</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de usuarios (SIN CAMBIOS - tu código original) -->
        <div class="row">
            <?php foreach ($usuarios as $usuario): ?>
                <?php 
                // Calcular nivel de actividad
                $total_actividad = $usuario['total_cotizaciones'] + $usuario['total_informes'] + $usuario['total_trabajos'];
                $activity_class = $total_actividad > 20 ? 'high-activity' : 
                                 ($total_actividad > 5 ? 'medium-activity' : 
                                 ($total_actividad > 0 ? 'low-activity' : 'no-activity'));
                ?>
                
                <div class="col-md-6 mb-4">
                    <div class="card usuario-card">
                        <!-- Header del usuario -->
                        <div class="usuario-header <?= !$usuario['activo'] ? 'inactive-header' : ($usuario['rol'] == 'admin' ? 'admin-header' : 'user-header') ?>">
                            <div class="row align-items-center">
                                <div class="col-8">
                                    <h5 class="mb-1">
                                        <i class="fas <?= $usuario['rol'] == 'admin' ? 'fa-user-shield' : 'fa-user-cog' ?>"></i>
                                        <?= $usuario['nombre'] ?>
                                        <?php if ($usuario['id'] == $_SESSION['usuario_id']): ?>
                                            <small class="badge bg-light text-dark">Tú</small>
                                        <?php endif; ?>
                                    </h5>
                                    <p class="mb-0 opacity-75">
                                        <span class="activity-indicator <?= $activity_class ?>"></span>
                                        @<?= $usuario['usuario'] ?>
                                    </p>
                                </div>
                                <div class="col-4 text-end">
                                    <span class="badge <?= $usuario['activo'] ? 'bg-success' : 'bg-danger' ?>">
                                        <?= $usuario['activo'] ? 'Activo' : 'Inactivo' ?>
                                    </span>
                                    <br>
                                    <small class="opacity-75">
                                        <?= $usuario['rol'] == 'admin' ? 'Administrador' : 'Técnico' ?>
                                    </small>
                                </div>
                            </div>
                        </div>

                        <!-- Cuerpo del usuario -->
                        <div class="card-body">
                            <!-- Información básica -->
                            <div class="mb-3">
                                <?php if ($usuario['email']): ?>
                                    <div class="mb-2">
                                        <i class="fas fa-envelope text-muted"></i>
                                        <small><?= $usuario['email'] ?></small>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="mb-2">
                                    <i class="fas fa-calendar text-muted"></i>
                                    <small>Registrado: <?= date('d/m/Y', strtotime($usuario['fecha_creacion'])) ?></small>
                                </div>
                                
                                <?php if ($usuario['ultimo_acceso']): ?>
                                    <div>
                                        <i class="fas fa-clock text-muted"></i>
                                        <small>Último acceso: <?= date('d/m/Y H:i', strtotime($usuario['ultimo_acceso'])) ?></small>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Estadísticas de actividad -->
                            <div class="row mb-3">
                                <div class="col-4">
                                    <div class="text-center p-2 bg-light rounded">
                                        <h6 class="mb-0 text-primary"><?= $usuario['total_cotizaciones'] ?></h6>
                                        <small class="text-muted">Cotizaciones</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="text-center p-2 bg-light rounded">
                                        <h6 class="mb-0 text-success"><?= $usuario['total_informes'] ?></h6>
                                        <small class="text-muted">Informes</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="text-center p-2 bg-light rounded">
                                        <h6 class="mb-0 text-info"><?= $usuario['total_trabajos'] ?></h6>
                                        <small class="text-muted">Trabajos</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Indicador de actividad -->
                            <div class="alert alert-<?= $total_actividad > 10 ? 'success' : ($total_actividad > 0 ? 'warning' : 'secondary') ?> py-2 mb-3">
                                <small>
                                    <i class="fas fa-activity"></i>
                                    <strong>Actividad:</strong>
                                    <?php if ($total_actividad > 20): ?>
                                        <span class="text-success">Alta (<?= $total_actividad ?> registros)</span>
                                    <?php elseif ($total_actividad > 5): ?>
                                        <span class="text-warning">Media (<?= $total_actividad ?> registros)</span>
                                    <?php elseif ($total_actividad > 0): ?>
                                        <span class="text-danger">Baja (<?= $total_actividad ?> registros)</span>
                                    <?php else: ?>
                                        <span class="text-muted">Sin actividad</span>
                                    <?php endif; ?>
                                </small>
                            </div>

                            <!-- Acciones -->
                            <div class="d-grid gap-2">
                                <!-- Primera fila de botones -->
                                <div class="btn-group btn-group-sm">
                                    <?php if ($usuario['activo']): ?>
                                        <button class="btn btn-outline-danger" 
                                                onclick="confirmarAccion('desactivar', <?= $usuario['id'] ?>, '<?= addslashes($usuario['nombre']) ?>')"
                                                <?= $usuario['id'] == $_SESSION['usuario_id'] ? 'disabled title="No puedes desactivar tu propia cuenta"' : '' ?>>
                                            <i class="fas fa-user-slash"></i> Desactivar
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-outline-success" 
                                                onclick="confirmarAccion('activar', <?= $usuario['id'] ?>, '<?= addslashes($usuario['nombre']) ?>')">
                                            <i class="fas fa-user-check"></i> Activar
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($usuario['rol'] == 'admin'): ?>
                                        <button class="btn btn-outline-warning" 
                                                onclick="confirmarAccion('quitar_admin', <?= $usuario['id'] ?>, '<?= addslashes($usuario['nombre']) ?>')"
                                                <?= $usuario['id'] == $_SESSION['usuario_id'] ? 'disabled title="No puedes quitarte tus propios permisos"' : '' ?>>
                                            <i class="fas fa-user-minus"></i> Quitar Admin
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-outline-primary" 
                                                onclick="confirmarAccion('hacer_admin', <?= $usuario['id'] ?>, '<?= addslashes($usuario['nombre']) ?>')">
                                            <i class="fas fa-user-shield"></i> Hacer Admin
                                        </button>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Segunda fila - Botón eliminar (MODIFICADO con mención de Arduino) -->
                                <button class="btn btn-eliminar btn-sm" 
                                        onclick="confirmarEliminacion(<?= $usuario['id'] ?>, '<?= addslashes($usuario['nombre']) ?>', <?= $total_actividad ?>)"
                                        <?= $usuario['id'] == $_SESSION['usuario_id'] ? 'disabled title="No puedes eliminar tu propia cuenta"' : '' ?>>
                                    <i class="fas fa-trash-alt"></i> 
                                    <?= $total_actividad > 0 ? "Eliminar Usuario ({$total_actividad} registros)" : "Eliminar Usuario" ?>
                                    <small class="d-block" style="font-size: 0.7em;">
                                        <i class="fas fa-microchip"></i> + Comando Arduino
                                    </small>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($usuarios)): ?>
            <div class="text-center py-5">
                <i class="fas fa-users fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">No hay usuarios registrados</h4>
                <p class="text-muted mb-4">Crea el primer usuario del sistema</p>
                <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#modalNuevoUsuario">
                    <i class="fas fa-user-plus"></i> Crear Primer Usuario
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Nuevo Usuario (SIN CAMBIOS - tu código original) -->
    <div class="modal fade" id="modalNuevoUsuario" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus"></i> Crear Nuevo Usuario
                        <!-- === BADGE CIFRADO EN MODAL === -->
                        <span class="cifrado-badge ms-2">
                            <i class="fas fa-shield-alt"></i> Cifrado SERVIPROCA
                        </span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="crear_usuario">
                        
                        <!-- === ALERTA CIFRADO AGREGADA === -->
                        <div class="alert alert-info">
                            <h6><i class="fas fa-microchip me-2"></i>Sistema Integrado con Arduino</h6>
                            <p class="mb-0">
                                Al crear este usuario, se generará automáticamente un comando cifrado 
                                para encender el LED en tu simulación Arduino. 
                                <strong>¡Sistema SERVIPROCA completo!</strong>
                            </p>
                        </div>
                        
                        <!-- Información de Login -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary border-bottom pb-2">
                                    <i class="fas fa-key"></i> Información de Acceso
                                </h6>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre de Usuario <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-user"></i>
                                    </span>
                                    <input type="text" class="form-control" name="usuario" required 
                                           placeholder="Ej: juan.perez">
                                </div>
                                <div class="form-text">Solo letras, números y puntos. Sin espacios.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contraseña <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <input type="password" class="form-control" name="password" required 
                                           placeholder="Mínimo 8 caracteres" id="password"
                                           minlength="8"
                                           pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%^&*()_+\-=\[\]{};':&quot;\\|,.<>\/?]).{8,}$"
                                           oninput="validarPassword()"
                                           title="La contraseña debe tener al menos 8 caracteres, una mayúscula y un carácter especial">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword()">
                                        <i class="fas fa-eye" id="toggleIcon"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-info" onclick="generarPasswordSegura()" title="Generar contraseña segura">
                                        <i class="fas fa-magic"></i>
                                    </button>
                                </div>
                                <!-- Indicadores de validación -->
                                <div class="password-requirements mt-2">
                                    <small class="requirement" id="req-length">
                                        <i class="fas fa-times text-danger"></i> Mínimo 8 caracteres
                                    </small><br>
                                    <small class="requirement" id="req-uppercase">
                                        <i class="fas fa-times text-danger"></i> Una letra mayúscula
                                    </small><br>
                                    <small class="requirement" id="req-special">
                                        <i class="fas fa-times text-danger"></i> Un carácter especial (!@#$%^&*()_+-=[]{}|;':\",./<>?)
                                    </small>
                                </div>
                                <!-- Medidor de fortaleza -->
                                <div class="password-strength-meter mt-2">
                                    <div class="progress" style="height: 5px;">
                                        <div class="progress-bar" id="strength-bar" style="width: 0%"></div>
                                    </div>
                                    <small class="text-muted" id="strength-text">Fortaleza de la contraseña</small>
                                </div>
                            </div>
                        </div>

                        <!-- Información Personal -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary border-bottom pb-2">
                                    <i class="fas fa-user-circle"></i> Información Personal
                                </h6>
                            </div>
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-id-card"></i>
                                    </span>
                                    <input type="text" class="form-control" name="nombre" required 
                                           placeholder="Ej: Juan Pérez">
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Rol del Usuario <span class="text-danger">*</span></label>
                                <select class="form-select" name="rol" required id="rolSelect">
                                    <option value="">Seleccionar...</option>
                                    <option value="admin">👑 Administrador</option>
                                    <option value="usuario">🔧 Técnico</option>
                                </select>
                            </div>
                        </div>

                        <!-- Información de Contacto -->
                        <div class="row mb-3">
                            <div class="col-12">
                                <h6 class="text-primary border-bottom pb-2">
                                    <i class="fas fa-envelope"></i> Información de Contacto
                                </h6>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Email (Opcional)</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-at"></i>
                                    </span>
                                    <input type="email" class="form-control" name="email" 
                                           placeholder="ejemplo@serviproca.com">
                                </div>
                            </div>
                        </div>

                        <!-- Información sobre roles -->
                        <div class="alert alert-info" id="rolInfo" style="display: none;">
                            <div id="adminInfo" style="display: none;">
                                <h6><i class="fas fa-crown text-warning"></i> Administrador</h6>
                                <ul class="mb-0 small">
                                    <li>Acceso completo a todos los módulos</li>
                                    <li>Puede gestionar usuarios y técnicos</li>
                                    <li>Acceso a cotizaciones, facturación y reportes</li>
                                    <li>Control total del sistema</li>
                                </ul>
                            </div>
                            <div id="userInfo" style="display: none;">
                                <h6><i class="fas fa-tools text-info"></i> Técnico</h6>
                                <ul class="mb-0 small">
                                    <li>Acceso a informes de trabajos</li>
                                    <li>Gestión de calendario de trabajos</li>
                                    <li>Consulta de inventario de repuestos</li>
                                    <li>Interfaz simplificada para trabajo técnico</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Crear Usuario
                            <!-- === TEXTO CIFRADO EN BOTÓN === -->
                            <small class="d-block" style="font-size: 0.7em;">
                                <i class="fas fa-microchip"></i> + Generar comando Arduino
                            </small>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmarAccion(accion, id, nombre) {
            let mensaje = '';
            let confirmText = '';
            
            switch(accion) {
                case 'activar':
                    mensaje = `¿Activar el usuario "${nombre}"?`;
                    confirmText = 'Activar';
                    break;
                case 'desactivar':
                    mensaje = `¿Desactivar el usuario "${nombre}"?\n\nEl usuario no podrá acceder al sistema.`;
                    confirmText = 'Desactivar';
                    break;
                case 'hacer_admin':
                    mensaje = `¿Otorgar permisos de administrador a "${nombre}"?\n\nPodrá gestionar usuarios y acceder a todas las funciones.`;
                    confirmText = 'Hacer Administrador';
                    break;
                case 'quitar_admin':
                    mensaje = `¿Quitar permisos de administrador a "${nombre}"?\n\nSolo tendrá acceso como técnico.`;
                    confirmText = 'Quitar Permisos';
                    break;
            }
            
            if(confirm(mensaje)) {
                window.location.href = `?accion=${accion}&id=${id}`;
            }
        }

        // === FUNCIÓN MODIFICADA PARA INCLUIR ARDUINO ===
        function confirmarEliminacion(id, nombre, totalActividad) {
            let mensaje = '';
            
            if (totalActividad > 0) {
                mensaje = `⚠️ ATENCIÓN: El usuario "${nombre}" tiene actividad en el sistema.

📊 REGISTROS EXISTENTES:
• Cotizaciones, informes o trabajos programados: ${totalActividad}

🔒 POLÍTICA DE SEGURIDAD:
Por seguridad de los datos, usuarios con actividad NO se eliminan permanentemente.
En su lugar, se DESACTIVARÁN automáticamente.

🤖 SISTEMA ARDUINO:
Se enviará comando cifrado LED OFF al Arduino.

¿Continuar con la desactivación del usuario "${nombre}"?

✅ El usuario será desactivado (no eliminado)
❌ Sus registros permanecerán intactos
🔐 No podrá acceder al sistema
💡 LED se apagará en Tinkercad`;
            } else {
                mensaje = `🗑️ ELIMINAR PERMANENTEMENTE

¿Estás seguro de eliminar al usuario "${nombre}"?

⚠️ ESTA ACCIÓN NO SE PUEDE DESHACER

✅ El usuario será eliminado completamente
❌ No tiene registros en el sistema
🔥 No podrá recuperarse después
💡 Se enviará comando LED OFF al Arduino`;
            }
            
            if (confirm(mensaje)) {
                // Mostrar indicador de carga
                const button = event.target.closest('button');
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando + Arduino...';
                button.disabled = true;
                
                // Redirigir después de un breve delay para mostrar el indicador
                setTimeout(() => {
                    window.location.href = `?accion=eliminar&id=${id}`;
                }, 500);
            }
        }

        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                toggleIcon.className = 'fas fa-eye';
            }
        }

        // Función para validar contraseña en tiempo real
        function validarPassword() {
            const password = document.getElementById('password').value;
            const requirements = {
                length: password.length >= 8,
                uppercase: /[A-Z]/.test(password),
                special: /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password)
            };

            // Actualizar indicadores visuales
            updateRequirement('req-length', requirements.length);
            updateRequirement('req-uppercase', requirements.uppercase);
            updateRequirement('req-special', requirements.special);

            // Calcular fortaleza
            let strength = 0;
            if (requirements.length) strength += 25;
            if (requirements.uppercase) strength += 25;
            if (/[a-z]/.test(password)) strength += 25; // minúscula
            if (requirements.special) strength += 25;

            // Bonificaciones por longitud extra
            if (password.length >= 12) strength += 10;
            if (/[0-9]/.test(password)) strength += 10; // números

            strength = Math.min(strength, 100);

            // Actualizar barra de fortaleza
            updateStrengthBar(strength);

            // Validar formulario
            const submitButton = document.querySelector('button[type="submit"]');
            const allValid = requirements.length && requirements.uppercase && requirements.special;
            
            if (submitButton) {
                submitButton.disabled = !allValid;
                if (allValid) {
                    submitButton.classList.remove('btn-secondary');
                    submitButton.classList.add('btn-primary');
                } else {
                    submitButton.classList.remove('btn-primary');
                    submitButton.classList.add('btn-secondary');
                }
            }
        }

        function updateRequirement(elementId, isValid) {
            const element = document.getElementById(elementId);
            const icon = element.querySelector('i');
            
            if (isValid) {
                element.className = 'requirement valid';
                icon.className = 'fas fa-check text-success';
            } else {
                element.className = 'requirement invalid';
                icon.className = 'fas fa-times text-danger';
            }
        }

        function updateStrengthBar(strength) {
            const strengthBar = document.getElementById('strength-bar');
            const strengthText = document.getElementById('strength-text');
            
            strengthBar.style.width = strength + '%';
            
            // Remover clases anteriores
            strengthBar.classList.remove('strength-weak', 'strength-medium', 'strength-strong', 'strength-very-strong');
            
            if (strength < 30) {
                strengthBar.classList.add('strength-weak');
                strengthText.textContent = 'Contraseña muy débil';
                strengthText.className = 'text-danger';
            } else if (strength < 60) {
                strengthBar.classList.add('strength-medium');
                strengthText.textContent = 'Contraseña débil';
                strengthText.className = 'text-warning';
            } else if (strength < 80) {
                strengthBar.classList.add('strength-strong');
                strengthText.textContent = 'Contraseña fuerte';
                strengthText.className = 'text-success';
            } else {
                strengthBar.classList.add('strength-very-strong');
                strengthText.textContent = 'Contraseña muy fuerte';
                strengthText.className = 'text-success';
            }
        }

        // Generar contraseña segura
        function generarPasswordSegura() {
            const minusculas = 'abcdefghijklmnopqrstuvwxyz';
            const mayusculas = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            const numeros = '0123456789';
            const especiales = '!@#$%^&*()_+-=[]{}|;:,.<>?';
            
            let password = '';
            
            // Asegurar al menos un carácter de cada tipo requerido
            password += mayusculas[Math.floor(Math.random() * mayusculas.length)];
            password += minusculas[Math.floor(Math.random() * minusculas.length)];
            password += especiales[Math.floor(Math.random() * especiales.length)];
            password += numeros[Math.floor(Math.random() * numeros.length)];
            
            // Completar hasta 12 caracteres con caracteres aleatorios
            const todosCaracteres = minusculas + mayusculas + numeros + especiales;
            for (let i = password.length; i < 12; i++) {
                password += todosCaracteres[Math.floor(Math.random() * todosCaracteres.length)];
            }
            
            // Mezclar los caracteres
            password = password.split('').sort(() => 0.5 - Math.random()).join('');
            
            document.getElementById('password').value = password;
            validarPassword();
            
            // Mostrar contraseña temporalmente
            const passwordInput = document.getElementById('password');
            const originalType = passwordInput.type;
            passwordInput.type = 'text';
            
            setTimeout(() => {
                if (confirm('¿Quieres ocultar la contraseña generada?')) {
                    passwordInput.type = 'password';
                    document.getElementById('toggleIcon').className = 'fas fa-eye';
                }
            }, 3000);
        }

        // Mostrar información del rol seleccionado
        document.getElementById('rolSelect').addEventListener('change', function() {
            const rolInfo = document.getElementById('rolInfo');
            const adminInfo = document.getElementById('adminInfo');
            const userInfo = document.getElementById('userInfo');
            
            if (this.value === 'admin') {
                rolInfo.style.display = 'block';
                adminInfo.style.display = 'block';
                userInfo.style.display = 'none';
            } else if (this.value === 'usuario') {
                rolInfo.style.display = 'block';
                adminInfo.style.display = 'none';
                userInfo.style.display = 'block';
            } else {
                rolInfo.style.display = 'none';
            }
        });

        // Efecto visual para botones de eliminar
        document.querySelectorAll('.btn-eliminar').forEach(button => {
            button.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.02)';
                this.style.boxShadow = '0 6px 20px rgba(220, 53, 69, 0.4)';
            });
            
            button.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
                this.style.boxShadow = 'none';
            });
        });

        // Indicadores de actividad con tooltips
        document.querySelectorAll('.activity-indicator').forEach(indicator => {
            const card = indicator.closest('.usuario-card');
            const stats = card.querySelectorAll('.text-center h6');
            let tooltipText = '';
            
            if (stats.length >= 3) {
                const cotizaciones = stats[0].textContent;
                const informes = stats[1].textContent;
                const trabajos = stats[2].textContent;
                tooltipText = `Actividad: ${cotizaciones} cotizaciones, ${informes} informes, ${trabajos} trabajos`;
            }
            
            indicator.title = tooltipText;
        });

        // === FUNCIÓN AGREGADA PARA LIMPIAR SESIÓN DE CIFRADO ===
        // Limpiar el panel de cifrado después de un tiempo
        setTimeout(() => {
            const panelCifrado = document.querySelector('.cifrado-panel');
            if (panelCifrado) {
                panelCifrado.style.transition = 'opacity 1s ease';
                setTimeout(() => {
                    panelCifrado.style.opacity = '0.7';
                }, 10000); // Después de 10 segundos
            }
        }, 5000);
    </script>
</body>
</html>