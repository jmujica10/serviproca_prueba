<?php
require_once 'config.php';
requireLogin();

// Obtener información del usuario
$usuario_actual = $_SESSION['nombre'];
$rol_usuario = $_SESSION['rol'];

// Procesar cambios de configuración de módulos
if (isset($_POST['toggle_modulo'])) {
    $modulo = $_POST['modulo'];
    $estado = $_POST['estado'] === '1' ? 1 : 0;
    
    try {
        $pdo = conectarDB();
        // Verificar si existe configuración para este usuario
        $stmt = $pdo->prepare("SELECT id FROM configuracion_modulos WHERE usuario_id = ? AND modulo = ?");
        $stmt->execute([$_SESSION['usuario_id'], $modulo]);
        
        if ($stmt->fetch()) {
            // Actualizar
            $stmt = $pdo->prepare("UPDATE configuracion_modulos SET activo = ? WHERE usuario_id = ? AND modulo = ?");
            $stmt->execute([$estado, $_SESSION['usuario_id'], $modulo]);
        } else {
            // Crear nuevo
            $stmt = $pdo->prepare("INSERT INTO configuracion_modulos (usuario_id, modulo, activo) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['usuario_id'], $modulo, $estado]);
        }
        
        $mensaje_config = "Configuración actualizada correctamente";
    } catch (Exception $e) {
        $mensaje_config = "Error al actualizar configuración";
    }
}

// Obtener configuración de módulos del usuario
$modulos_config = [];
try {
    $pdo = conectarDB();
    $stmt = $pdo->prepare("SELECT modulo, activo FROM configuracion_modulos WHERE usuario_id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($resultados as $config) {
        $modulos_config[$config['modulo']] = $config['activo'];
    }
} catch (Exception $e) {
    // Si no existe la tabla, crear configuración por defecto
    $modulos_config = [];
}

// Función para verificar si un módulo está activo
function moduloActivo($modulo, $modulos_config) {
    return isset($modulos_config[$modulo]) ? $modulos_config[$modulo] : 1; // Por defecto activo
}

// Obtener estadísticas básicas para el dashboard
try {
    $pdo = conectarDB();
    
    // Contar clientes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes WHERE activo = 1");
    $total_clientes = $stmt->fetch()['total'];
    
    // Contar repuestos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM repuestos WHERE activo = 1");
    $total_repuestos = $stmt->fetch()['total'];
    
    // Contar informes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM informes");
    $total_informes = $stmt->fetch()['total'];
    
    // Trabajos de hoy
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM calendario WHERE fecha_trabajo = CURDATE() AND estado = 'pendiente'");
    $trabajos_hoy = $stmt->fetch()['total'];
    
    // Próximos trabajos (siguiente semana)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM calendario WHERE fecha_trabajo BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND estado = 'pendiente'");
    $proximas_citas = $stmt->fetch()['total'];
    
    // Solo para administradores
    if ($rol_usuario === 'admin') {
        // Contar cotizaciones del mes
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM cotizaciones WHERE MONTH(fecha_cotizacion) = MONTH(CURDATE()) AND YEAR(fecha_cotizacion) = YEAR(CURDATE())");
        $cotizaciones_mes = $stmt->fetch()['total'];
        
        // Contar facturas del mes
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM facturas WHERE MONTH(fecha_factura) = MONTH(CURDATE()) AND YEAR(fecha_factura) = YEAR(CURDATE())");
        $facturas_mes = $stmt->fetch()['total'];
        
        // Cobros pendientes
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM informes WHERE estado_pago = 'pendiente'");
        $cobros_pendientes = $stmt->fetch()['total'];
    } else {
        $cotizaciones_mes = $facturas_mes = $cobros_pendientes = 0;
    }
    
} catch (Exception $e) {
    $total_clientes = $total_repuestos = $cotizaciones_mes = $facturas_mes = $proximas_citas = $total_informes = $trabajos_hoy = $cobros_pendientes = 0;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - Panel Principal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
        .menu-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-radius: 15px;
            border: none;
            height: 180px;
            cursor: pointer;
            position: relative;
        }
        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .menu-card.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
        }
        .menu-card.disabled:hover {
            transform: none;
            box-shadow: none;
        }
        .menu-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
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
       .welcome-section {
    background: linear-gradient(270deg, #0A192F, #112240, #0A192F);
    background-size: 600% 600%;
    color: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
    border-radius: 15px;
    animation: gradientShift 15s ease infinite;
}

@keyframes gradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

        .text-purple {
            color: #6f42c1 !important;
        }
        .text-orange {
            color: #fd7e14 !important;
        }
        .btn-edit-modules {
            position: fixed;
            top: 50%;
            right: 20px;
            z-index: 1050;
            border-radius: 50px;
            width: 50px;
            height: 50px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .module-disabled-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }
        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            -webkit-transition: .4s;
            transition: .4s;
            border-radius: 34px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            -webkit-transition: .4s;
            transition: .4s;
            border-radius: 50%;
        }
        input:checked + .slider {
            background-color: #2196F3;
        }
        input:checked + .slider:before {
            -webkit-transform: translateX(26px);
            -ms-transform: translateX(26px);
            transform: translateX(26px);
        }
        .navbar.bg-dark {
    background-color: #0A192F !important;
}
.btn-edit-modules {
  background-color: #0A192F !important;
  border-color: #0A192F !important;
  color: white !important;
}

.btn-edit-modules:hover {
  background-color: #112240 !important; /* un poco más claro al hacer hover */
  border-color: #112240 !important;
  color: white !important;
}


    </style>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <span class="navbar-brand">
                <i class="fas fa-tools"></i> SERVIPROCA
            </span>
            
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user"></i> <?= $_SESSION['nombre'] ?>
                        <span class="badge bg-<?= $rol_usuario === 'admin' ? 'danger' : 'info' ?> ms-1">
                            <?= $rol_usuario === 'admin' ? 'Admin' : 'Técnico' ?>
                        </span>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="perfil.php"><i class="fas fa-user-cog"></i> Mi Perfil</a></li>
                        <?php if ($rol_usuario === 'admin'): ?>
                            <li><a class="dropdown-item" href="usuarios.php"><i class="fas fa-users-cog"></i> Gestionar Usuarios</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Botón flotante para editar módulos -->
    <button class="btn btn-primary btn-edit-modules" data-bs-toggle="modal" data-bs-target="#modalEditarModulos" title="Configurar Módulos">
        <i class="fas fa-cog"></i>
    </button>

    <!-- Contenido Principal -->
    <div class="container mt-4">
        <!-- Mensaje de configuración -->
        <?php if (isset($mensaje_config)): ?>
            <div class="alert alert-<?= strpos($mensaje_config, 'Error') !== false ? 'danger' : 'success' ?> alert-dismissible fade show">
                <i class="fas fa-<?= strpos($mensaje_config, 'Error') !== false ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                <?= $mensaje_config ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Sección de Bienvenida -->
        <div class="welcome-section text-center">
            <h1>
                <i class="fas fa-<?= $rol_usuario === 'admin' ? 'crown' : 'tools' ?>"></i> 
                Bienvenido al Sistema SERVIPROCA
            </h1>
            <p class="mb-0">
                <?php if ($rol_usuario === 'admin'): ?>
                    Sistema de Gestión Completo para Servicios de Aire Acondicionado
                <?php else: ?>
                    Panel de Técnico - Informes, Calendario y Repuestos
                <?php endif; ?>
            </p>
            <small class="opacity-75">Usuario: <?= $usuario_actual ?> | Último acceso: <?= date('d/m/Y H:i') ?></small>
        </div>

        <!-- Estadísticas Rápidas -->
        <div class="row mb-4">
            <?php if ($rol_usuario === 'admin'): ?>
            <!-- Estadísticas completas para administrador -->
            <div class="col-md-2">
                <div class="card stats-card text-center p-3">
                    <div class="text-primary">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                    <h4 class="mt-2"><?= $total_clientes ?></h4>
                    <small class="text-muted">Clientes</small>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card stats-card text-center p-3">
                    <div class="text-orange">
                        <i class="fas fa-dollar-sign fa-2x"></i>
                    </div>
                    <h4 class="mt-2"><?= $cobros_pendientes ?></h4>
                    <small class="text-muted">Cobros Pendientes</small>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card stats-card text-center p-3">
                    <div class="text-warning">
                        <i class="fas fa-file-invoice fa-2x"></i>
                    </div>
                    <h4 class="mt-2"><?= $cotizaciones_mes ?></h4>
                    <small class="text-muted">Cotizaciones</small>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card stats-card text-center p-3">
                    <div class="text-info">
                        <i class="fas fa-file-alt fa-2x"></i>
                    </div>
                    <h4 class="mt-2"><?= $total_informes ?></h4>
                    <small class="text-muted">Informes</small>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card stats-card text-center p-3">
                    <div class="text-danger">
                        <i class="fas fa-calendar-day fa-2x"></i>
                    </div>
                    <h4 class="mt-2"><?= $trabajos_hoy ?></h4>
                    <small class="text-muted">Trabajos Hoy</small>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card stats-card text-center p-3">
                    <div class="text-purple">
                        <i class="fas fa-calendar-check fa-2x"></i>
                    </div>
                    <h4 class="mt-2"><?= $proximas_citas ?></h4>
                    <small class="text-muted">Próximos 7 días</small>
                </div>
            </div>
            <?php else: ?>
            <!-- Estadísticas básicas para técnico -->
            <div class="col-md-3">
                <div class="card stats-card text-center p-3">
                    <div class="text-primary">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                    <h4 class="mt-2"><?= $total_clientes ?></h4>
                    <small class="text-muted">Clientes</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card text-center p-3">
                    <div class="text-info">
                        <i class="fas fa-file-alt fa-2x"></i>
                    </div>
                    <h4 class="mt-2"><?= $total_informes ?></h4>
                    <small class="text-muted">Informes Realizados</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card text-center p-3">
                    <div class="text-danger">
                        <i class="fas fa-calendar-day fa-2x"></i>
                    </div>
                    <h4 class="mt-2"><?= $trabajos_hoy ?></h4>
                    <small class="text-muted">Trabajos Hoy</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card text-center p-3">
                    <div class="text-warning">
                        <i class="fas fa-cogs fa-2x"></i>
                    </div>
                    <h4 class="mt-2"><?= $total_repuestos ?></h4>
                    <small class="text-muted">Repuestos A/C</small>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Menú Principal -->
        <div class="row g-4">
            <?php if ($rol_usuario === 'admin'): ?>
            <!-- Menú completo para administrador -->
            
            <!-- Cotizar -->
            <?php if (moduloActivo('cotizar', $modulos_config)): ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-primary text-white" onclick="location.href='cotizaciones.php'">
                    <i class="fas fa-calculator menu-icon"></i>
                    <h4>Cotizar</h4>
                    <p class="mb-0">Crear cotizaciones para clientes</p>
                </div>
            </div>
            <?php else: ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-primary text-white disabled">
                    <i class="fas fa-calculator menu-icon"></i>
                    <h4>Cotizar</h4>
                    <p class="mb-0">Crear cotizaciones para clientes</p>
                    <div class="module-disabled-overlay">
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Clientes -->
            <?php if (moduloActivo('clientes', $modulos_config)): ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-success text-white" onclick="location.href='clientes.php'">
                    <i class="fas fa-users menu-icon"></i>
                    <h4>Clientes</h4>
                    <p class="mb-0">Gestionar clientes e informes</p>
                </div>
            </div>
            <?php else: ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-success text-white disabled">
                    <i class="fas fa-users menu-icon"></i>
                    <h4>Clientes</h4>
                    <p class="mb-0">Gestionar clientes e informes</p>
                    <div class="module-disabled-overlay">
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Repuestos A/C -->
            <?php if (moduloActivo('repuestos', $modulos_config)): ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-warning text-white" onclick="location.href='repuestos.php'">
                    <i class="fas fa-cogs menu-icon"></i>
                    <h4>Repuestos A/C</h4>
                    <p class="mb-0">Inventario de aire acondicionado</p>
                </div>
            </div>
            <?php else: ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-warning text-white disabled">
                    <i class="fas fa-cogs menu-icon"></i>
                    <h4>Repuestos A/C</h4>
                    <p class="mb-0">Inventario de aire acondicionado</p>
                    <div class="module-disabled-overlay">
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Calendario -->
            <?php if (moduloActivo('calendario', $modulos_config)): ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-info text-white" onclick="location.href='calendario.php'">
                    <i class="fas fa-calendar-alt menu-icon"></i>
                    <h4>Calendario</h4>
                    <p class="mb-0">Trabajos y mantenimientos</p>
                </div>
            </div>
            <?php else: ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-info text-white disabled">
                    <i class="fas fa-calendar-alt menu-icon"></i>
                    <h4>Calendario</h4>
                    <p class="mb-0">Trabajos y mantenimientos</p>
                    <div class="module-disabled-overlay">
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Facturar -->
            <?php if (moduloActivo('facturar', $modulos_config)): ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-danger text-white" onclick="location.href='facturar.php'">
                    <i class="fas fa-file-invoice-dollar menu-icon"></i>
                    <h4>Facturar</h4>
                    <p class="mb-0">Generar facturas y cobros</p>
                </div>
            </div>
            <?php else: ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-danger text-white disabled">
                    <i class="fas fa-file-invoice-dollar menu-icon"></i>
                    <h4>Facturar</h4>
                    <p class="mb-0">Generar facturas y cobros</p>
                    <div class="module-disabled-overlay">
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Informes (siempre activo) -->
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-dark text-white" onclick="location.href='informes.php'">
                    <i class="fas fa-chart-bar menu-icon"></i>
                    <h4>Informes</h4>
                    <p class="mb-0">Reportes de trabajos realizados</p>
                </div>
            </div>

            <!-- Cobros -->
            <?php if (moduloActivo('cobros', $modulos_config)): ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 text-white" style="background: linear-gradient(135deg, #fd7e14 0%, #ff6b35 100%);" onclick="location.href='cobros.php'">
                    <i class="fas fa-dollar-sign menu-icon"></i>
                    <h4>Cobros</h4>
                    <p class="mb-0">Trabajos pendientes de pago</p>
                </div>
            </div>
            <?php else: ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 text-white disabled" style="background: linear-gradient(135deg, #fd7e14 0%, #ff6b35 100%);">
                    <i class="fas fa-dollar-sign menu-icon"></i>
                    <h4>Cobros</h4>
                    <p class="mb-0">Trabajos pendientes de pago</p>
                    <div class="module-disabled-overlay">
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Gestión de Usuarios -->
            <?php if (moduloActivo('usuarios', $modulos_config)): ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-secondary text-white" onclick="location.href='usuarios.php'">
                    <i class="fas fa-users-cog menu-icon"></i>
                    <h4>Usuarios</h4>
                    <p class="mb-0">Gestionar técnicos y accesos</p>
                </div>
            </div>
            <?php else: ?>
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-secondary text-white disabled">
                    <i class="fas fa-users-cog menu-icon"></i>
                    <h4>Usuarios</h4>
                    <p class="mb-0">Gestionar técnicos y accesos</p>
                    <div class="module-disabled-overlay">
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <!-- Menú limitado para técnico -->
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-dark text-white" onclick="location.href='informes.php'">
                    <i class="fas fa-chart-bar menu-icon"></i>
                    <h4>Informes</h4>
                    <p class="mb-0">Crear y gestionar informes de trabajos</p>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-info text-white" onclick="location.href='calendario.php'">
                    <i class="fas fa-calendar-alt menu-icon"></i>
                    <h4>Calendario</h4>
                    <p class="mb-0">Ver y programar trabajos</p>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card menu-card text-center p-4 bg-warning text-white" onclick="location.href='repuestos.php'">
                    <i class="fas fa-cogs menu-icon"></i>
                    <h4>Repuestos A/C</h4>
                    <p class="mb-0">Consultar inventario disponible</p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Sección de actividad reciente -->
        <div class="row mt-5">
            <!-- Trabajos de Hoy -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5><i class="fas fa-clock"></i> Trabajos de Hoy</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            $stmt = $pdo->query("
                                SELECT c.*, cl.nombre as cliente_nombre 
                                FROM calendario c 
                                LEFT JOIN clientes cl ON c.cliente_id = cl.id 
                                WHERE c.fecha_trabajo = CURDATE() AND c.estado = 'pendiente'
                                ORDER BY c.hora_inicio 
                                LIMIT 5
                            ");
                            $trabajos_hoy_lista = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (Exception $e) {
                            $trabajos_hoy_lista = [];
                        }
                        ?>
                        
                        <?php if (!empty($trabajos_hoy_lista)): ?>
                            <?php foreach ($trabajos_hoy_lista as $trabajo): ?>
                                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                    <div>
                                        <strong><?= date('H:i', strtotime($trabajo['hora_inicio'])) ?></strong> - 
                                        <?= $trabajo['cliente_nombre'] ?>
                                        <br><small class="text-muted"><?= $trabajo['tipo_trabajo'] ?></small>
                                    </div>
                                    <span class="badge bg-warning">Pendiente</span>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-center mt-3">
                                <a href="calendario.php" class="btn btn-sm btn-outline-primary">Ver Calendario Completo</a>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="fas fa-calendar-times fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-0">No hay trabajos programados para hoy</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Sección diferenciada por rol -->
            <div class="col-md-6">
                <?php if ($rol_usuario === 'admin'): ?>
                <!-- Cobros Pendientes para Admin -->
                <div class="card">
                    <div class="card-header text-white" style="background: linear-gradient(135deg, #fd7e14 0%, #ff6b35 100%);">
                        <h5><i class="fas fa-dollar-sign"></i> Cobros Pendientes</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            $stmt = $pdo->query("
                                SELECT i.*, c.nombre as cliente_nombre, i.monto_pendiente
                                FROM informes i 
                                LEFT JOIN clientes c ON i.cliente_id = c.id 
                                WHERE i.estado_pago = 'pendiente'
                                ORDER BY i.fecha_informe DESC
                                LIMIT 5
                            ");
                            $cobros_lista = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (Exception $e) {
                            $cobros_lista = [];
                        }
                        ?>
                        
                        <?php if (!empty($cobros_lista)): ?>
                            <?php foreach ($cobros_lista as $cobro): ?>
                                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                    <div>
                                        <strong><?= $cobro['cliente_nombre'] ?></strong>
                                        <br><small class="text-muted"><?= date('d/m/Y', strtotime($cobro['fecha_informe'])) ?> - <?= $cobro['titulo'] ?></small>
                                    </div>
                                    <div class="text-end">
                                        <?php if ($cobro['monto_pendiente']): ?>
                                            <div class="fw-bold text-danger">$<?= number_format($cobro['monto_pendiente'], 0) ?></div>
                                        <?php endif; ?>
                                        <span class="badge bg-warning">Pendiente</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-center mt-3">
                                <a href="cobros.php" class="btn btn-sm btn-outline-warning">Ver Todos los Cobros</a>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                <p class="text-muted mb-0">No hay cobros pendientes</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php else: ?>
                <!-- Próximos Trabajos para Técnico -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5><i class="fas fa-calendar-week"></i> Próximos Trabajos</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            $stmt = $pdo->query("
                                SELECT c.*, cl.nombre as cliente_nombre 
                                FROM calendario c 
                                LEFT JOIN clientes cl ON c.cliente_id = cl.id 
                                WHERE c.fecha_trabajo BETWEEN DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                                AND c.estado = 'pendiente'
                                ORDER BY c.fecha_trabajo, c.hora_inicio 
                                LIMIT 5
                            ");
                            $proximos_trabajos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (Exception $e) {
                            $proximos_trabajos = [];
                        }
                        ?>
                        
                        <?php if (!empty($proximos_trabajos)): ?>
                            <?php foreach ($proximos_trabajos as $trabajo): ?>
                                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                    <div>
                                        <strong><?= date('d/m', strtotime($trabajo['fecha_trabajo'])) ?> - <?= date('H:i', strtotime($trabajo['hora_inicio'])) ?></strong>
                                        <br><?= $trabajo['cliente_nombre'] ?>
                                        <br><small class="text-muted"><?= $trabajo['tipo_trabajo'] ?></small>
                                    </div>
                                    <span class="badge bg-info">Programado</span>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-center mt-3">
                                <a href="calendario.php" class="btn btn-sm btn-outline-info">Ver Calendario</a>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="fas fa-calendar-check fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-0">No hay trabajos próximos</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Accesos rápidos -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-bolt"></i> Accesos Rápidos</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php if ($rol_usuario === 'admin'): ?>
                            <!-- Accesos para administrador -->
                            <div class="col-md-3 mb-2">
                                <a href="clientes.php" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-user-plus"></i> Nuevo Cliente
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="calendario.php" class="btn btn-outline-info w-100">
                                    <i class="fas fa-calendar-plus"></i> Agendar Trabajo
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="usuarios.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-user-plus"></i> Nuevo Técnico
                                </a>
                            </div>
                            <div class="col-md-3 mb-2">
                                <a href="informes.php" class="btn btn-outline-success w-100">
                                    <i class="fas fa-file-plus"></i> Crear Informe
                                </a>
                            </div>
                            <?php else: ?>
                            <!-- Accesos para técnico -->
                            <div class="col-md-4 mb-2">
                                <a href="informes.php" class="btn btn-outline-success w-100">
                                    <i class="fas fa-file-plus"></i> Crear Informe
                                </a>
                            </div>
                            <div class="col-md-4 mb-2">
                                <a href="calendario.php" class="btn btn-outline-info w-100">
                                    <i class="fas fa-calendar-plus"></i> Agendar Trabajo
                                </a>
                            </div>
                            <div class="col-md-4 mb-2">
                                <a href="repuestos.php" class="btn btn-outline-warning w-100">
                                    <i class="fas fa-search"></i> Consultar Repuestos
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Editar Módulos -->
    <div class="modal fade" id="modalEditarModulos" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-cog"></i> Configurar Módulos del Dashboard
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        Activa o desactiva los módulos que necesites mostrar en el dashboard principal.
                    </div>

                    <form method="POST" id="formModulos">
                        <?php if ($rol_usuario === 'admin'): ?>
                        <!-- Módulos para administrador -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="card p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">
                                                <i class="fas fa-calculator text-primary"></i> Cotizar
                                            </h6>
                                            <small class="text-muted">Crear cotizaciones para clientes</small>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="modulos[cotizar]" value="1" 
                                                   <?= moduloActivo('cotizar', $modulos_config) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="card p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">
                                                <i class="fas fa-users text-success"></i> Clientes
                                            </h6>
                                            <small class="text-muted">Gestionar clientes e informes</small>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="modulos[clientes]" value="1" 
                                                   <?= moduloActivo('clientes', $modulos_config) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="card p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">
                                                <i class="fas fa-cogs text-warning"></i> Repuestos A/C
                                            </h6>
                                            <small class="text-muted">Inventario de aire acondicionado</small>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="modulos[repuestos]" value="1" 
                                                   <?= moduloActivo('repuestos', $modulos_config) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="card p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">
                                                <i class="fas fa-calendar-alt text-info"></i> Calendario
                                            </h6>
                                            <small class="text-muted">Trabajos y mantenimientos</small>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="modulos[calendario]" value="1" 
                                                   <?= moduloActivo('calendario', $modulos_config) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="card p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">
                                                <i class="fas fa-file-invoice-dollar text-danger"></i> Facturar
                                            </h6>
                                            <small class="text-muted">Generar facturas y cobros</small>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="modulos[facturar]" value="1" 
                                                   <?= moduloActivo('facturar', $modulos_config) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="card p-3 border-dark">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">
                                                <i class="fas fa-chart-bar text-dark"></i> Informes
                                            </h6>
                                            <small class="text-muted">Reportes de trabajos realizados</small>
                                            <br><small class="text-warning"><i class="fas fa-lock"></i> Siempre activo</small>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" checked disabled>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="card p-3" style="border-color: #fd7e14;">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">
                                                <i class="fas fa-dollar-sign" style="color: #fd7e14;"></i> Cobros
                                            </h6>
                                            <small class="text-muted">Trabajos pendientes de pago</small>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="modulos[cobros]" value="1" 
                                                   <?= moduloActivo('cobros', $modulos_config) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="card p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">
                                                <i class="fas fa-users-cog text-secondary"></i> Usuarios
                                            </h6>
                                            <small class="text-muted">Gestionar técnicos y accesos</small>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="modulos[usuarios]" value="1" 
                                                   <?= moduloActivo('usuarios', $modulos_config) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <!-- Módulos para técnico (limitados) -->
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle"></i>
                            Como técnico, tienes acceso a módulos básicos del sistema.
                        </div>
                        <?php endif; ?>

                        <div class="alert alert-light">
                            <small>
                                <i class="fas fa-lightbulb text-warning"></i>
                                <strong>Tip:</strong> Los módulos desactivados seguirán siendo accesibles por URL directa, 
                                pero no aparecerán en el dashboard principal.
                            </small>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="button" class="btn btn-primary" onclick="guardarConfiguracion()">
                        <i class="fas fa-save"></i> Guardar Configuración
                    </button>
                    <button type="button" class="btn btn-warning" onclick="restaurarDefecto()">
                        <i class="fas fa-undo"></i> Restaurar Todo
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Agregar efecto de click a las tarjetas activas
        document.querySelectorAll('.menu-card:not(.disabled)').forEach(card => {
            card.addEventListener('click', function(e) {
                // Efecto visual al hacer click
                this.style.transform = 'scale(0.98)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            });
        });

        // Prevenir clicks en tarjetas deshabilitadas
        document.querySelectorAll('.menu-card.disabled').forEach(card => {
            card.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Efecto de "rebote" para indicar que está deshabilitado
                this.style.transform = 'scale(1.02)';
                setTimeout(() => {
                    this.style.transform = 'scale(1)';
                }, 200);
                
                // Mostrar tooltip o mensaje
                const tooltip = document.createElement('div');
                tooltip.className = 'alert alert-warning position-fixed';
                tooltip.style.cssText = 'top: 20px; right: 20px; z-index: 9999; opacity: 0; transition: opacity 0.3s;';
                tooltip.innerHTML = '<i class="fas fa-lock"></i> Módulo deshabilitado. Actívalo desde el botón de configuración.';
                document.body.appendChild(tooltip);
                
                setTimeout(() => tooltip.style.opacity = '1', 10);
                setTimeout(() => {
                    tooltip.style.opacity = '0';
                    setTimeout(() => document.body.removeChild(tooltip), 300);
                }, 3000);
            });
        });

        // Función para guardar configuración
        function guardarConfiguracion() {
            const form = document.getElementById('formModulos');
            const formData = new FormData();
            
            // Obtener todos los checkboxes de módulos
            const checkboxes = form.querySelectorAll('input[name^="modulos["]');
            checkboxes.forEach(checkbox => {
                const moduleName = checkbox.name.match(/modulos\[(.+)\]/)[1];
                formData.append('toggle_modulo', '1');
                formData.append('modulo', moduleName);
                formData.append('estado', checkbox.checked ? '1' : '0');
                
                // Enviar cada cambio por separado
                fetch('', {
                    method: 'POST',
                    body: new URLSearchParams({
                        'toggle_modulo': '1',
                        'modulo': moduleName,
                        'estado': checkbox.checked ? '1' : '0'
                    })
                });
            });
            
            // Cerrar modal y recargar página
            setTimeout(() => {
                bootstrap.Modal.getInstance(document.getElementById('modalEditarModulos')).hide();
                location.reload();
            }, 500);
        }

        // Función para restaurar configuración por defecto
        function restaurarDefecto() {
            if (confirm('¿Estás seguro de que quieres activar todos los módulos?')) {
                const checkboxes = document.querySelectorAll('input[name^="modulos["]');
                checkboxes.forEach(checkbox => {
                    if (!checkbox.disabled) {
                        checkbox.checked = true;
                    }
                });
                
                // Mostrar mensaje de confirmación
                const alert = document.createElement('div');
                alert.className = 'alert alert-success position-fixed';
                alert.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
                alert.innerHTML = '<i class="fas fa-check"></i> Todos los módulos han sido activados';
                document.body.appendChild(alert);
                
                setTimeout(() => document.body.removeChild(alert), 3000);
            }
        }

        // Eliminar todas las ventanas nuevas en cobros
        document.addEventListener('DOMContentLoaded', function() {
            // Eliminar target="_blank" de todos los enlaces
            const links = document.querySelectorAll('a[target="_blank"]');
            links.forEach(link => {
                link.removeAttribute('target');
            });
            
            // Interceptar todos los clicks en botones de "Ver Informe"
            const botonesVerInforme = document.querySelectorAll('[onclick*="window.open"]');
            botonesVerInforme.forEach(boton => {
                const onclick = boton.getAttribute('onclick');
                if (onclick && onclick.includes('generar_pdf_informe.php')) {
                    // Extraer la URL del window.open
                    const urlMatch = onclick.match(/generar_pdf_informe\.php\?id=\d+/);
                    if (urlMatch) {
                        const url = urlMatch[0];
                        boton.setAttribute('onclick', `window.location.href='${url}'`);
                    }
                }
            });
        });
    </script>
</body>
</html>