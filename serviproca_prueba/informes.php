<?php
require_once 'config.php';
requireLogin();

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    try {
        $pdo = conectarDB();
        $stmt = $pdo->prepare("DELETE FROM informes WHERE id = ?");
        $stmt->execute([$_GET['eliminar']]);
        $mensaje = "Informe eliminado correctamente";
    } catch (Exception $e) {
        $error = "Error al eliminar: " . $e->getMessage();
    }
}

// Obtener informes con información del cliente y conteo de aires
try {
    $pdo = conectarDB();
    
    // Filtro por tipo
    $filtro_tipo = $_GET['tipo'] ?? '';
    $sql = "SELECT i.*, c.nombre as cliente_nombre, u.nombre as usuario_nombre,
                   m.nombre as marca_aire, cap.capacidad as capacidad_aire, 
                   modelo.nombre as modelo_aire,
                   (SELECT COUNT(*) FROM detalle_aires_informe WHERE informe_id = i.id) as total_aires
            FROM informes i 
            LEFT JOIN clientes c ON i.cliente_id = c.id 
            LEFT JOIN usuarios u ON i.usuario_id = u.id
            LEFT JOIN marcas_aires m ON i.marca_aire_id = m.id
            LEFT JOIN capacidades_aires cap ON i.capacidad_aire_id = cap.id
            LEFT JOIN modelos_aires modelo ON i.modelo_aire_id = modelo.id";
    
    $params = [];
    if ($filtro_tipo) {
        $sql .= " WHERE i.tipo_informe = ?";
        $params[] = $filtro_tipo;
    }
    
    $sql .= " ORDER BY i.fecha_informe DESC, i.fecha_creacion DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $informes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Total de informes finalizados
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM informes WHERE estado = 'finalizado'");
    $total_informes_finalizados = $stmt->fetch()['total'];
    
    // Obtener clientes para el formulario
    $stmt = $pdo->query("SELECT id, nombre FROM clientes WHERE activo = 1 ORDER BY nombre");
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener marcas, capacidades y modelos para los aires
    $stmt = $pdo->query("SELECT id, nombre FROM marcas_aires ORDER BY nombre");
    $marcas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("SELECT id, capacidad FROM capacidades_aires ORDER BY capacidad");
    $capacidades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("SELECT id, nombre, tipo FROM modelos_aires ORDER BY nombre");
    $modelos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $informes = [];
    $clientes = [];
    $marcas = [];
    $capacidades = [];
    $modelos = [];
    $total_informes_finalizados = 0;
    $error = "Error al obtener datos: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informes - SERVIPROCA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bg-gradient-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card-hover { transition: transform 0.3s ease; }
        .card-hover:hover { transform: translateY(-5px); }
        .informe-card { border-left: 4px solid #007bff; }
        .status-badge { font-size: 0.75rem; }
        .preview-image { max-width: 60px; max-height: 60px; object-fit: cover; border-radius: 4px; }
    </style>
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-tools"></i> SERVIPROCA
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">
                        <i class="fas fa-home"></i> Inicio
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user"></i> <?= htmlspecialchars($_SESSION['nombre'] ?? 'Usuario') ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="perfil.php">Mi Perfil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php">Cerrar Sesión</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="text-primary">
                <i class="fas fa-file-alt"></i> Informes de Trabajos Realizados
            </h2>
            <p class="text-muted mb-0">Registro de trabajos completados para clientes</p>
        </div>
        <div class="col-md-4 text-end">
            <div class="text-muted small">
                <i class="fas fa-chart-bar"></i> 
                <?= count($informes) ?> informes registrados | 
                <span class="text-success"><?= $total_informes_finalizados ?> finalizados</span>
            </div>
        </div>
    </div>

    <!-- Mensajes -->
    <?php if (isset($mensaje)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> <?= $mensaje ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Botón nuevo informe y filtros -->
    <div class="row mb-4">
        <div class="col-md-6">
            <button class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#modalNuevoInforme">
                <i class="fas fa-plus"></i> Nuevo Informe
            </button>
        </div>
        <div class="col-md-6">
            <div class="d-flex justify-content-end align-items-center">
                <label class="me-2">Filtrar por tipo:</label>
                <select class="form-select w-auto" onchange="window.location.href='informes.php?tipo='+this.value">
                    <option value="">Todos los tipos de trabajo</option>
                    <option value="instalacion" <?= $filtro_tipo === 'instalacion' ? 'selected' : '' ?>>Instalación</option>
                    <option value="mantenimiento" <?= $filtro_tipo === 'mantenimiento' ? 'selected' : '' ?>>Mantenimiento</option>
                    <option value="reparacion" <?= $filtro_tipo === 'reparacion' ? 'selected' : '' ?>>Reparación</option>
                    <option value="limpieza" <?= $filtro_tipo === 'limpieza' ? 'selected' : '' ?>>Limpieza</option>
                    <option value="inspeccion" <?= $filtro_tipo === 'inspeccion' ? 'selected' : '' ?>>Inspección</option>
                    <option value="diagnostico" <?= $filtro_tipo === 'diagnostico' ? 'selected' : '' ?>>Diagnóstico</option>
                    <option value="otros" <?= $filtro_tipo === 'otros' ? 'selected' : '' ?>>Otros</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Lista de informes -->
    <div class="row">
        <?php if (empty($informes)): ?>
            <div class="col-12">
                <div class="card text-center">
                    <div class="card-body py-5">
                        <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No hay informes de trabajos registrados</h5>
                        <p class="text-muted mb-4">Comienza creando tu primer informe de trabajo</p>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalNuevoInforme">
                            <i class="fas fa-plus"></i> Crear Primer Informe
                        </button>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($informes as $informe): ?>
                <div class="col-lg-6 mb-4">
                    <div class="card informe-card card-hover h-100">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0"><?= htmlspecialchars($informe['titulo']) ?></h6>
                                <small><?= htmlspecialchars($informe['cliente_nombre']) ?></small>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light" data-bs-toggle="dropdown">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="generar_pdf_informe.php?id=<?= $informe['id'] ?>">
                                        <i class="fas fa-eye"></i> Ver PDF
                                    </a></li>
                                    <li><a class="dropdown-item" href="generar_pdf_informe.php?id=<?= $informe['id'] ?>">
                                        <i class="fas fa-download"></i> Descargar PDF
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="#" onclick="confirmarEliminar(<?= $informe['id'] ?>, '<?= htmlspecialchars($informe['titulo']) ?>')">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-6">
                                    <small class="text-muted d-block">Fecha</small>
                                    <strong><?= date('d/m/Y', strtotime($informe['fecha_informe'])) ?></strong>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">Tipo</small>
                                    <span class="badge bg-info"><?= ucfirst($informe['tipo_informe']) ?></span>
                                </div>
                            </div>
                            
                            <?php if ($informe['duracion_trabajo']): ?>
                                <div class="mb-2">
                                    <small class="text-muted">Duración:</small>
                                    <span class="fw-bold"><?= htmlspecialchars($informe['duracion_trabajo']) ?></span>
                                </div>
                            <?php endif; ?>

                            <div class="mb-2">
                                <small class="text-muted d-block">Descripción:</small>
                                <p class="small mb-0"><?= htmlspecialchars(substr($informe['descripcion'], 0, 100)) ?><?= strlen($informe['descripcion']) > 100 ? '...' : '' ?></p>
                            </div>

                            <?php if ($informe['recursos_necesarios']): ?>
                                <div class="mb-2">
                                    <small class="text-muted">Recursos:</small>
                                    <span class="small"><?= htmlspecialchars(substr($informe['recursos_necesarios'], 0, 50)) ?><?= strlen($informe['recursos_necesarios']) > 50 ? '...' : '' ?></span>
                                </div>
                            <?php endif; ?>

                            <!-- Información de aires acondicionados -->
                            <?php if ($informe['marca_aire'] || $informe['total_aires'] > 0): ?>
                                <div class="mt-3 p-2 bg-light rounded">
                                    <small class="text-muted d-block mb-1">
                                        <i class="fas fa-snowflake"></i> Aires Acondicionados:
                                    </small>
                                    <?php if ($informe['total_aires'] > 1): ?>
                                        <span class="badge bg-primary">
                                            <?= $informe['total_aires'] ?> Aires: <?= htmlspecialchars($informe['marca_aire']) ?> - <?= htmlspecialchars($informe['capacidad_aire']) ?> (+ <?= $informe['total_aires'] - 1 ?> más)
                                        </span>
                                    <?php elseif ($informe['marca_aire']): ?>
                                        <span class="badge bg-primary">
                                            Aire: <?= htmlspecialchars($informe['marca_aire']) ?> - <?= htmlspecialchars($informe['capacidad_aire']) ?> - <?= htmlspecialchars($informe['modelo_aire']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted"><?= htmlspecialchars($informe['usuario_nombre']) ?></small>
                            </div>
                            <span class="badge bg-<?= $informe['estado'] === 'finalizado' ? 'success' : ($informe['estado'] === 'borrador' ? 'warning' : 'info') ?> status-badge">
                                <?= ucfirst($informe['estado']) ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Nuevo Informe -->
<div class="modal fade" id="modalNuevoInforme" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fas fa-plus"></i> Nuevo Informe de Trabajo
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="procesar_informe.php" method="POST" enctype="multipart/form-data" onsubmit="console.log('Formulario enviándose...'); return true;">
                <div class="modal-body">
                    <!-- Información General -->
                    <h6 class="text-primary border-bottom pb-2 mb-3">
                        <i class="fas fa-info-circle"></i> Información General
                    </h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Cliente *</label>
                            <select class="form-select" name="cliente_id" required>
                                <option value="">Seleccionar cliente...</option>
                                <?php foreach ($clientes as $cliente): ?>
                                    <option value="<?= $cliente['id'] ?>"><?= htmlspecialchars($cliente['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tipo de Trabajo *</label>
                            <select class="form-select" name="tipo_informe" required>
                                <option value="">Seleccionar tipo...</option>
                                <option value="instalacion">Instalación</option>
                                <option value="mantenimiento">Mantenimiento</option>
                                <option value="reparacion">Reparación</option>
                                <option value="limpieza">Limpieza</option>
                                <option value="inspeccion">Inspección</option>
                                <option value="diagnostico">Diagnóstico</option>
                                <option value="otros">Otros</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Título del Trabajo *</label>
                            <input type="text" class="form-control" name="titulo" required 
                                   placeholder="Ej: Instalación de aire Split 2 toneladas">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Duración</label>
                            <input type="text" class="form-control" name="duracion_trabajo" 
                                   placeholder="Ej: 8:00 AM - 5:00 PM">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Fecha del Trabajo *</label>
                            <input type="date" class="form-control" name="fecha_informe" required 
                                   value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Estado</label>
                            <select class="form-select" name="estado">
                                <option value="finalizado">Trabajo Finalizado</option>
                                <option value="borrador">Borrador</option>
                                <option value="enviado">Enviado al Cliente</option>
                            </select>
                        </div>
                    </div>

                    <!-- Información del Aire Acondicionado -->
                    <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                        <h6 class="text-primary border-bottom pb-2 mb-0">
                            <i class="fas fa-snowflake"></i> Información del Aire Acondicionado
                        </h6>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="agregarAire()">
                            <i class="fas fa-plus"></i> Agregar Aire
                        </button>
                    </div>
                    
                    <div id="aires-container">
                        <!-- Aire #1 (siempre presente) -->
                        <div class="aire-grupo mb-4 p-3 border rounded" id="aire-1">
                            <h6 class="text-secondary mb-3">
                                <i class="fas fa-snowflake"></i> Aire Acondicionado #1
                            </h6>
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Marca del Aire</label>
                                    <div class="d-flex">
                                        <select class="form-select me-2" name="marca_aire_id[]">
                                            <option value="">Seleccionar marca...</option>
                                            <?php foreach ($marcas as $marca): ?>
                                                <option value="<?= $marca['id'] ?>"><?= htmlspecialchars($marca['nombre']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="button" class="btn btn-outline-success btn-sm" onclick="abrirModalMarca()" title="Agregar nueva marca">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Capacidad del Aire</label>
                                    <div class="d-flex">
                                        <select class="form-select me-2" name="capacidad_aire_id[]">
                                            <option value="">Seleccionar capacidad...</option>
                                            <?php foreach ($capacidades as $capacidad): ?>
                                                <option value="<?= $capacidad['id'] ?>"><?= htmlspecialchars($capacidad['capacidad']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="button" class="btn btn-outline-success btn-sm" onclick="abrirModalCapacidad()" title="Agregar nueva capacidad">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Modelo/Tipo de Aire</label>
                                    <div class="d-flex">
                                        <select class="form-select me-2" name="modelo_aire_id[]">
                                            <option value="">Seleccionar modelo...</option>
                                            <?php foreach ($modelos as $modelo): ?>
                                                <option value="<?= $modelo['id'] ?>"><?= htmlspecialchars($modelo['nombre']) ?> (<?= htmlspecialchars($modelo['tipo']) ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="button" class="btn btn-outline-success btn-sm" onclick="abrirModalModelo()" title="Agregar nuevo modelo">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Ubicación del Aire</label>
                                    <input type="text" class="form-control" name="ubicacion_aire[]" 
                                           placeholder="Ej: Sala principal, Dormitorio 1">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Observaciones del Aire</label>
                                    <textarea class="form-control" name="observaciones_aire[]" rows="2" 
                                              placeholder="Estado del equipo, condiciones especiales..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Descripción del Trabajo -->
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Descripción del Trabajo *</label>
                            <textarea class="form-control" name="descripcion" rows="4" required
                                      placeholder="Describe detalladamente el trabajo realizado..."></textarea>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Recursos Necesarios</label>
                            <textarea class="form-control" name="recursos_necesarios" rows="3"
                                      placeholder="Materiales, herramientas utilizadas..."></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Observaciones</label>
                            <textarea class="form-control" name="observaciones" rows="3"
                                      placeholder="Notas adicionales, recomendaciones..."></textarea>
                        </div>
                    </div>

                    <!-- Campo de Garantía - NUEVO -->
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">
                                <i class="fas fa-shield-alt"></i> Garantía del Trabajo (Opcional)
                            </label>
                            <textarea class="form-control" name="garantia" rows="3"
                                      placeholder="Especifica los términos de garantía del trabajo realizado. Ej: Garantía de 6 meses en instalación, 1 año en partes nuevas..."></textarea>
                            <small class="text-muted">Si no especificas garantía, esta sección no aparecerá en el PDF</small>
                        </div>
                    </div>

                    <!-- Estado de Pago -->
                    <h6 class="text-primary border-bottom pb-2 mb-3 mt-4">
                        <i class="fas fa-dollar-sign"></i> Estado de Pago
                    </h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Estado de Pago *</label>
                            <select class="form-select" name="estado_pago" id="estadoPago" onchange="toggleCamposPago()" required>
                                <option value="pendiente">Pendiente de Pago</option>
                                <option value="pagado">Pagado</option>
                            </select>
                        </div>
                    </div>

                    <!-- Campos para trabajo PAGADO -->
                    <div id="campos_pagado" style="display: none;">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tipo de Pago *</label>
                                <select class="form-select" name="tipo_pago" id="tipoPago">
                                    <option value="">Seleccionar tipo...</option>
                                    <option value="efectivo">Efectivo</option>
                                    <option value="yappy">Yappy</option>
                                    <option value="ach">ACH</option>
                                    <option value="cheque">Cheque</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fecha de Pago</label>
                                <input type="date" class="form-control" name="fecha_pago" value="<?= date('Y-m-d') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Campos para trabajo PENDIENTE -->
                    <div id="campos_pendiente">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><i class="fas fa-dollar-sign"></i> Monto Pendiente (Opcional)</label>
                                <input type="number" class="form-control" name="monto_pendiente" step="0.01" 
                                       placeholder="0.00">
                            </div>
                        </div>
                    </div>

                    <!-- Notas del pago (para ambos estados) -->
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label"><i class="fas fa-sticky-note"></i> Notas del Pago</label>
                            <textarea class="form-control" name="notas_pago" rows="2"
                                      placeholder="Observaciones sobre el pago..."></textarea>
                        </div>
                    </div>

                    <!-- Sección de Imágenes del Trabajo -->
                    <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                        <h6 class="text-primary border-bottom pb-2 mb-0">
                            <i class="fas fa-camera"></i> Imágenes del Trabajo Realizado (Opcional)
                        </h6>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="agregarImagenCampo()">
                            <i class="fas fa-plus"></i> Agregar Imagen
                        </button>
                    </div>
                    <div id="imagenes-container">
                        <!-- Las imágenes se agregarán dinámicamente aquí -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Guardar Informe
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modales para agregar marcas, capacidades y modelos -->
<!-- Modal Agregar Marca -->
<div class="modal fade" id="modalAgregarMarca" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Agregar Nueva Marca</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevaMarca">
                    <div class="mb-3">
                        <label class="form-label">Nombre de la Marca</label>
                        <input type="text" class="form-control" id="nuevaMarca" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="agregarMarca()">Agregar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Agregar Capacidad -->
<div class="modal fade" id="modalAgregarCapacidad" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Agregar Nueva Capacidad</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevaCapacidad">
                    <div class="mb-3">
                        <label class="form-label">Capacidad (con BTU)</label>
                        <input type="text" class="form-control" id="nuevaCapacidad" required 
                               placeholder="Ej: 3 Toneladas (36,000 BTU)">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="agregarCapacidad()">Agregar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Agregar Modelo -->
<div class="modal fade" id="modalAgregarModelo" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Agregar Nuevo Modelo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formNuevoModelo">
                    <div class="mb-3">
                        <label class="form-label">Nombre del Modelo</label>
                        <input type="text" class="form-control" id="nuevoModelo" required 
                               placeholder="Ej: Split Ducto Comercial">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tipo</label>
                        <select class="form-select" id="tipoModelo" required>
                            <option value="">Seleccionar tipo...</option>
                            <option value="Mini split">Mini split</option>
                            <option value="Split piso techo">Split piso techo</option>
                            <option value="Central">Central</option>
                            <option value="Ventana">Ventana</option>
                            <option value="Portatil">Portátil</option>
                            <option value="Cassette">Cassette</option>
                            <option value="Otros">Otros</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="agregarModelo()">Agregar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Variables globales
let contadorAires = 1;
let contadorImagenes = 0;

// Función para alternar campos de pago
function toggleCamposPago() {
    const estadoPago = document.getElementById('estadoPago').value;
    const camposPagado = document.getElementById('campos_pagado');
    const camposPendiente = document.getElementById('campos_pendiente');
    const tipoPago = document.getElementById('tipoPago');
    
    if (estadoPago === 'pagado') {
        camposPagado.style.display = 'block';
        camposPendiente.style.display = 'none';
        tipoPago.required = true;
    } else {
        camposPagado.style.display = 'none';
        camposPendiente.style.display = 'block';
        tipoPago.required = false;
    }
}

// Función para agregar aire
function agregarAire() {
    contadorAires++;
    const container = document.getElementById('aires-container');
    
    const nuevoAire = document.createElement('div');
    nuevoAire.className = 'aire-grupo mb-4 p-3 border rounded';
    nuevoAire.id = `aire-${contadorAires}`;
    
    nuevoAire.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="text-secondary mb-0">
                <i class="fas fa-snowflake"></i> Aire Acondicionado #${contadorAires}
            </h6>
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="eliminarAire(${contadorAires})">
                <i class="fas fa-trash"></i> Eliminar
            </button>
        </div>
        <div class="row">
            <div class="col-md-3 mb-3">
                <label class="form-label">Marca del Aire</label>
                <div class="d-flex">
                    <select class="form-select me-2" name="marca_aire_id[]">
                        <option value="">Seleccionar marca...</option>
                        <?php foreach ($marcas as $marca): ?>
                            <option value="<?= $marca['id'] ?>"><?= htmlspecialchars($marca['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="abrirModalMarca()" title="Agregar nueva marca">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Capacidad del Aire</label>
                <div class="d-flex">
                    <select class="form-select me-2" name="capacidad_aire_id[]">
                        <option value="">Seleccionar capacidad...</option>
                        <?php foreach ($capacidades as $capacidad): ?>
                            <option value="<?= $capacidad['id'] ?>"><?= htmlspecialchars($capacidad['capacidad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="abrirModalCapacidad()" title="Agregar nueva capacidad">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Modelo/Tipo de Aire</label>
                <div class="d-flex">
                    <select class="form-select me-2" name="modelo_aire_id[]">
                        <option value="">Seleccionar modelo...</option>
                        <?php foreach ($modelos as $modelo): ?>
                            <option value="<?= $modelo['id'] ?>"><?= htmlspecialchars($modelo['nombre']) ?> (<?= htmlspecialchars($modelo['tipo']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="abrirModalModelo()" title="Agregar nuevo modelo">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Ubicación del Aire</label>
                <input type="text" class="form-control" name="ubicacion_aire[]" 
                       placeholder="Ej: Sala principal, Dormitorio 1">
            </div>
        </div>
        <div class="row">
            <div class="col-md-12 mb-3">
                <label class="form-label">Observaciones del Aire</label>
                <textarea class="form-control" name="observaciones_aire[]" rows="2" 
                          placeholder="Estado del equipo, condiciones especiales..."></textarea>
            </div>
        </div>
    `;
    
    container.appendChild(nuevoAire);
    
    // Animar la entrada
    nuevoAire.style.opacity = '0';
    nuevoAire.style.transform = 'translateY(-20px)';
    setTimeout(() => {
        nuevoAire.style.transition = 'all 0.3s ease';
        nuevoAire.style.opacity = '1';
        nuevoAire.style.transform = 'translateY(0)';
    }, 10);
}

// Función para eliminar aire
function eliminarAire(numero) {
    if (confirm('¿Está seguro de eliminar este aire acondicionado?')) {
        const aire = document.getElementById(`aire-${numero}`);
        aire.style.transition = 'all 0.3s ease';
        aire.style.opacity = '0';
        aire.style.transform = 'translateY(-20px)';
        setTimeout(() => {
            aire.remove();
        }, 300);
    }
}

// Función para agregar imagen
function agregarImagenCampo() {
    contadorImagenes++;
    const container = document.getElementById('imagenes-container');
    
    const nuevaImagen = document.createElement('div');
    nuevaImagen.className = 'imagen-grupo mb-3 p-3 border rounded';
    nuevaImagen.id = `imagen-${contadorImagenes}`;
    
    nuevaImagen.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="text-secondary mb-0">
                <i class="fas fa-image"></i> Imagen #${contadorImagenes}
            </h6>
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="eliminarImagen(${contadorImagenes})">
                <i class="fas fa-trash"></i> Eliminar
            </button>
        </div>
        <div class="row">
            <div class="col-md-8 mb-3">
                <label class="form-label">Seleccionar Imagen</label>
                <input type="file" class="form-control" name="imagenes[]" accept="image/*" 
                       onchange="previsualizarImagen(this, ${contadorImagenes})">
                <small class="text-muted">Formatos: JPG, PNG, GIF. Tamaño máximo: 5MB</small>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Vista Previa</label>
                <div id="preview-${contadorImagenes}" class="border rounded p-2 text-center" style="height: 80px; line-height: 60px;">
                    <small class="text-muted">Sin imagen</small>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12 mb-3">
                <label class="form-label">Descripción de la Imagen</label>
                <input type="text" class="form-control" name="descripciones_imagenes[]" 
                       placeholder="Ej: Equipo antes del mantenimiento, Instalación completada...">
            </div>
        </div>
    `;
    
    container.appendChild(nuevaImagen);
}

// Función para eliminar imagen
function eliminarImagen(numero) {
    if (confirm('¿Está seguro de eliminar esta imagen?')) {
        const imagen = document.getElementById(`imagen-${numero}`);
        imagen.remove();
    }
}

// Función para previsualizar imagen
function previsualizarImagen(input, numero) {
    const preview = document.getElementById(`preview-${numero}`);
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `<img src="${e.target.result}" style="max-width: 100%; max-height: 60px; object-fit: cover;">`;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Funciones para modales de aires
function abrirModalMarca() {
    new bootstrap.Modal(document.getElementById('modalAgregarMarca')).show();
}

function abrirModalCapacidad() {
    new bootstrap.Modal(document.getElementById('modalAgregarCapacidad')).show();
}

function abrirModalModelo() {
    new bootstrap.Modal(document.getElementById('modalAgregarModelo')).show();
}

// Funciones para agregar marcas, capacidades y modelos via AJAX
function agregarMarca() {
    const marca = document.getElementById('nuevaMarca').value.trim();
    if (!marca) {
        alert('Por favor ingrese el nombre de la marca');
        return;
    }
    
    fetch('gestionar_aires.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `accion=agregar_marca&nombre=${encodeURIComponent(marca)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Agregar a todos los selects de marca
            const selects = document.querySelectorAll('select[name="marca_aire_id[]"]');
            selects.forEach(select => {
                const option = new Option(marca, data.id);
                select.add(option);
                select.value = data.id; // Seleccionar la nueva marca
            });
            
            bootstrap.Modal.getInstance(document.getElementById('modalAgregarMarca')).hide();
            document.getElementById('nuevaMarca').value = '';
            alert('Marca agregada correctamente');
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al agregar la marca');
    });
}

function agregarCapacidad() {
    const capacidad = document.getElementById('nuevaCapacidad').value.trim();
    if (!capacidad) {
        alert('Por favor ingrese la capacidad');
        return;
    }
    
    fetch('gestionar_aires.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `accion=agregar_capacidad&capacidad=${encodeURIComponent(capacidad)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const selects = document.querySelectorAll('select[name="capacidad_aire_id[]"]');
            selects.forEach(select => {
                const option = new Option(capacidad, data.id);
                select.add(option);
                select.value = data.id;
            });
            
            bootstrap.Modal.getInstance(document.getElementById('modalAgregarCapacidad')).hide();
            document.getElementById('nuevaCapacidad').value = '';
            alert('Capacidad agregada correctamente');
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al agregar la capacidad');
    });
}

function agregarModelo() {
    const modelo = document.getElementById('nuevoModelo').value.trim();
    const tipo = document.getElementById('tipoModelo').value;
    
    if (!modelo || !tipo) {
        alert('Por favor complete todos los campos');
        return;
    }
    
    fetch('gestionar_aires.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `accion=agregar_modelo&nombre=${encodeURIComponent(modelo)}&tipo=${encodeURIComponent(tipo)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const selects = document.querySelectorAll('select[name="modelo_aire_id[]"]');
            selects.forEach(select => {
                const option = new Option(`${modelo} (${tipo})`, data.id);
                select.add(option);
                select.value = data.id;
            });
            
            bootstrap.Modal.getInstance(document.getElementById('modalAgregarModelo')).hide();
            document.getElementById('nuevoModelo').value = '';
            document.getElementById('tipoModelo').value = '';
            alert('Modelo agregado correctamente');
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al agregar el modelo');
    });
}

// Función para confirmar eliminación
function confirmarEliminar(id, titulo) {
    if (confirm(`¿Está seguro de eliminar el informe "${titulo}"?`)) {
        window.location.href = `informes.php?eliminar=${id}`;
    }
}

// Inicializar funciones al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    // Configurar estado inicial de campos de pago
    toggleCamposPago();
});
</script>

</body>
</html>