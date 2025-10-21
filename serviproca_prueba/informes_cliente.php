<?php
require_once 'config.php';
requireLogin();

// Verificar que se proporcione el ID del cliente
if (!isset($_GET['cliente_id']) || empty($_GET['cliente_id'])) {
    header("Location: clientes.php");
    exit();
}

$cliente_id = (int)$_GET['cliente_id'];

try {
    $pdo = conectarDB();
    
    // Obtener información del cliente
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
    $stmt->execute([$cliente_id]);
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cliente) {
        header("Location: clientes.php?error=Cliente no encontrado");
        exit();
    }
    
    // Obtener informes del cliente con información de aires
    $sql = "SELECT i.*, 
                   m.nombre as marca_aire, 
                   cap.capacidad as capacidad_aire, cap.btu as btu_aire,
                   modelo.nombre as modelo_aire, modelo.tipo as tipo_aire,
                   u.nombre as usuario_nombre
            FROM informes i 
            LEFT JOIN marcas_aires m ON i.marca_aire_id = m.id
            LEFT JOIN capacidades_aires cap ON i.capacidad_aire_id = cap.id
            LEFT JOIN modelos_aires modelo ON i.modelo_aire_id = modelo.id
            LEFT JOIN usuarios u ON i.usuario_id = u.id
            WHERE i.cliente_id = ? 
            ORDER BY i.fecha_informe DESC, i.fecha_creacion DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cliente_id]);
    $informes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = "Error al cargar datos: " . $e->getMessage();
    $cliente = null;
    $informes = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informes de <?= htmlspecialchars($cliente['nombre'] ?? 'Cliente') ?> - SERVIPROCA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .informe-card {
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .informe-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        .tipo-instalacion { border-left: 4px solid #28a745; }
        .tipo-mantenimiento { border-left: 4px solid #007bff; }
        .tipo-reparacion { border-left: 4px solid #dc3545; }
        .tipo-limpieza { border-left: 4px solid #17a2b8; }
        .tipo-inspeccion { border-left: 4px solid #ffc107; }
        .tipo-diagnostico { border-left: 4px solid #6f42c1; }
        .tipo-otros { border-left: 4px solid #6c757d; }
        .aire-info {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            border-radius: 4px;
            padding: 8px;
            margin-top: 8px;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-snowflake"></i> SERVIPROCA
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"><i class="fas fa-home"></i> Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="clientes.php"><i class="fas fa-users"></i> Clientes</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="informes.php"><i class="fas fa-file-alt"></i> Informes</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if ($cliente): ?>
        <!-- Header del cliente -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h2><i class="fas fa-clipboard-list text-primary"></i> Informes de Trabajo</h2>
                <h4 class="text-muted"><?= htmlspecialchars($cliente['nombre']) ?></h4>
                <p class="text-muted">
                    <i class="fas fa-phone"></i> <?= htmlspecialchars($cliente['telefono']) ?>
                    <?php if ($cliente['email']): ?>
                    | <i class="fas fa-envelope"></i> <?= htmlspecialchars($cliente['email']) ?>
                    <?php endif; ?>
                </p>
            </div>
            <div class="col-md-4 text-end">
                <a href="clientes.php" class="btn btn-outline-secondary mb-2">
                    <i class="fas fa-arrow-left"></i> Volver a Clientes
                </a><br>
                <span class="badge bg-info fs-6">
                    <i class="fas fa-clipboard-list"></i> <?= count($informes) ?> informes registrados
                </span>
            </div>
        </div>

        <!-- Información del cliente -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0"><i class="fas fa-user"></i> Información del Cliente</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Nombre:</strong> <?= htmlspecialchars($cliente['nombre']) ?></p>
                        <p><strong>Teléfono:</strong> <?= htmlspecialchars($cliente['telefono']) ?></p>
                        <?php if ($cliente['email']): ?>
                        <p><strong>Email:</strong> <?= htmlspecialchars($cliente['email']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <?php if ($cliente['ciudad']): ?>
                        <p><strong>Ciudad:</strong> <?= htmlspecialchars($cliente['ciudad']) ?></p>
                        <?php endif; ?>
                        <?php if ($cliente['cedula_ruc']): ?>
                        <p><strong>Cédula/RUC:</strong> <?= htmlspecialchars($cliente['cedula_ruc']) ?></p>
                        <?php endif; ?>
                        <p><strong>Tipo:</strong> <span class="badge bg-secondary"><?= ucfirst($cliente['tipo_cliente']) ?></span></p>
                    </div>
                    <?php if ($cliente['direccion']): ?>
                    <div class="col-12">
                        <p><strong>Dirección:</strong> <?= htmlspecialchars($cliente['direccion']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Lista de Informes -->
        <?php if (count($informes) > 0): ?>
            <div class="row">
                <?php foreach ($informes as $informe): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="card informe-card h-100 tipo-<?= $informe['tipo_informe'] ?>">
                            <div class="card-header bg-<?= $informe['estado'] == 'finalizado' ? 'success' : ($informe['estado'] == 'borrador' ? 'warning' : 'info') ?> text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">
                                        <i class="fas fa-wrench"></i> 
                                        <?= ucfirst($informe['tipo_informe']) ?>
                                    </h6>
                                    <small><?= date('d/m/Y', strtotime($informe['fecha_informe'])) ?></small>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-12">
                                        <h6 class="card-title mb-1"><?= htmlspecialchars($informe['titulo']) ?></h6>
                                        <p class="text-muted mb-1">
                                            <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($informe['fecha_informe'])) ?>
                                            <?php if ($informe['duracion_trabajo']): ?>
                                            | <i class="fas fa-clock"></i> <?= htmlspecialchars($informe['duracion_trabajo']) ?>
                                            <?php endif; ?>
                                        </p>
                                        
                                        <!-- Información del aire acondicionado -->
                                        <?php if ($informe['marca_aire'] || $informe['capacidad_aire'] || $informe['modelo_aire']): ?>
                                        <div class="aire-info">
                                            <small class="text-primary"><i class="fas fa-snowflake"></i> <strong>Aire Acondicionado:</strong></small><br>
                                            <small>
                                                <?php if ($informe['marca_aire']): ?>
                                                    <strong>Marca:</strong> <?= htmlspecialchars($informe['marca_aire']) ?>
                                                <?php endif; ?>
                                                
                                                <?php if ($informe['capacidad_aire']): ?>
                                                    <?= $informe['marca_aire'] ? ' | ' : '' ?>
                                                    <strong>Capacidad:</strong> <?= htmlspecialchars($informe['capacidad_aire']) ?>
                                                    <?= $informe['btu_aire'] ? ' (' . htmlspecialchars($informe['btu_aire']) . ')' : '' ?>
                                                <?php endif; ?>
                                                
                                                <?php if ($informe['modelo_aire']): ?>
                                                    <?= ($informe['marca_aire'] || $informe['capacidad_aire']) ? '<br>' : '' ?>
                                                    <strong>Modelo:</strong> <?= htmlspecialchars($informe['modelo_aire']) ?>
                                                    <?= $informe['tipo_aire'] ? ' (' . ucfirst(str_replace('_', ' ', $informe['tipo_aire'])) . ')' : '' ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($informe['descripcion']): ?>
                                        <p class="mt-2"><small><?= nl2br(htmlspecialchars(substr($informe['descripcion'], 0, 100))) ?><?= strlen($informe['descripcion']) > 100 ? '...' : '' ?></small></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <span class="badge bg-<?= $informe['estado'] == 'finalizado' ? 'success' : ($informe['estado'] == 'borrador' ? 'warning' : 'info') ?>">
                                        <?= ucfirst($informe['estado']) ?>
                                    </span>
                                    <small class="text-muted">Por: <?= htmlspecialchars($informe['usuario_nombre']) ?></small>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="d-grid gap-2">
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-outline-primary btn-sm" onclick="verPDFInforme(<?= $informe['id'] ?>)" title="Ver PDF">
                                            <i class="fas fa-eye"></i> Ver PDF
                                        </button>
                                        <button class="btn btn-outline-success btn-sm" onclick="descargarPDFInforme(<?= $informe['id'] ?>)" title="Descargar PDF">
                                            <i class="fas fa-download"></i> Descargar PDF
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No hay informes para este cliente</h4>
                <p class="text-muted">Este cliente aún no tiene informes de trabajos realizados</p>
                <a href="informes.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Crear Primer Informe
                </a>
            </div>
        <?php endif; ?>

        <?php else: ?>
        <!-- Error al cargar cliente -->
        <div class="alert alert-danger">
            <h4><i class="fas fa-exclamation-triangle"></i> Error</h4>
            <p><?= htmlspecialchars($error ?? 'Cliente no encontrado') ?></p>
            <a href="clientes.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Volver a Clientes
            </a>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verPDFInforme(id) {
            window.open(`generar_pdf_informe.php?id=${id}`, '_blank');
        }
        
        function descargarPDFInforme(id) {
            window.open(`generar_pdf_informe.php?id=${id}`, '_blank');
        }
    </script>
</body>
</html>