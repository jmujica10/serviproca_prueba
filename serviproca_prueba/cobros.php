<?php
require_once 'config.php';
requireLogin();

// Procesar actualización de pago
if (isset($_POST['actualizar_pago'])) {
    try {
        $pdo = conectarDB();
        
        $informe_id = $_POST['informe_id'];
        $estado_pago = $_POST['estado_pago'];
        $tipo_pago = $_POST['tipo_pago'] ?? null;
        $monto_pendiente = $_POST['monto_pendiente'] ?? null;
        $fecha_pago = ($_POST['fecha_pago'] && $estado_pago == 'pagado') ? $_POST['fecha_pago'] : null;
        $notas_pago = $_POST['notas_pago'] ?? '';
        
        $sql = "UPDATE informes SET 
                estado_pago = ?, 
                tipo_pago = ?, 
                monto_pendiente = ?, 
                fecha_pago = ?, 
                notas_pago = ? 
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$estado_pago, $tipo_pago, $monto_pendiente, $fecha_pago, $notas_pago, $informe_id]);
        
        $mensaje = "Estado de pago actualizado correctamente";
        $tipo_mensaje = "success";
        
    } catch (Exception $e) {
        $mensaje = "Error al actualizar el pago: " . $e->getMessage();
        $tipo_mensaje = "danger";
    }
}

try {
    $pdo = conectarDB();
    
    // Filtros
    $filtro_cliente = $_GET['cliente'] ?? '';
    $filtro_fecha_desde = $_GET['fecha_desde'] ?? '';
    $filtro_fecha_hasta = $_GET['fecha_hasta'] ?? '';
    $filtro_estado = $_GET['estado_pago'] ?? '';
    
    // Construir consulta con filtros
    $sql = "SELECT i.*, c.nombre as cliente_nombre, c.telefono as cliente_telefono
            FROM informes i 
            LEFT JOIN clientes c ON i.cliente_id = c.id 
            WHERE 1=1";
    
    $params = [];
    
    if ($filtro_cliente) {
        $sql .= " AND c.nombre LIKE ?";
        $params[] = "%$filtro_cliente%";
    }
    
    if ($filtro_fecha_desde) {
        $sql .= " AND i.fecha_informe >= ?";
        $params[] = $filtro_fecha_desde;
    }
    
    if ($filtro_fecha_hasta) {
        $sql .= " AND i.fecha_informe <= ?";
        $params[] = $filtro_fecha_hasta;
    }
    
    if ($filtro_estado) {
        $sql .= " AND i.estado_pago = ?";
        $params[] = $filtro_estado;
    }
    
    $sql .= " ORDER BY i.fecha_informe DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $informes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener clientes para el dropdown
    $stmt = $pdo->query("SELECT DISTINCT nombre FROM clientes WHERE activo = 1 ORDER BY nombre");
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Estadísticas de cobros
    $stmt = $pdo->query("SELECT 
        COUNT(*) as total_informes,
        SUM(CASE WHEN estado_pago = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
        SUM(CASE WHEN estado_pago = 'pagado' THEN 1 ELSE 0 END) as pagados,
        SUM(CASE WHEN estado_pago = 'pendiente' AND monto_pendiente IS NOT NULL THEN monto_pendiente ELSE 0 END) as monto_pendiente_total
        FROM informes");
    $estadisticas = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $informes = [];
    $clientes = [];
    $estadisticas = ['total_informes' => 0, 'pendientes' => 0, 'pagados' => 0, 'monto_pendiente_total' => 0];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SERVIPROCA - Gestión de Cobros</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .card {
            border: none;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            backdrop-filter: blur(4px);
            border-radius: 15px;
        }
        .informe-card {
            transition: transform 0.2s ease;
            margin-bottom: 1rem;
        }
        .informe-card:hover {
            transform: translateY(-2px);
        }
        .badge-pendiente {
            background: linear-gradient(45deg, #ffc107, #ffb300);
        }
        .badge-pagado {
            background: linear-gradient(45deg, #28a745, #20c997);
        }
        .stats-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            border: none;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-home"></i> SERVIPROCA
            </a>
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user"></i> <?= $_SESSION['nombre'] ?? 'Usuario' ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="perfil.php"><i class="fas fa-user-edit"></i> Mi Perfil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center">
                        <h1 class="display-5 text-primary mb-3">
                            <i class="fas fa-dollar-sign"></i> Gestión de Cobros
                        </h1>
                        <p class="lead text-muted">Control de pagos de trabajos realizados</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mensaje de resultado -->
        <?php if (isset($mensaje)): ?>
            <div class="row mb-3">
                <div class="col-12">
                    <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show" role="alert">
                        <strong><?= $mensaje ?></strong>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stats-card text-center">
                    <div class="card-body">
                        <i class="fas fa-file-alt text-primary" style="font-size: 2rem;"></i>
                        <h3 class="mt-2"><?= $estadisticas['total_informes'] ?></h3>
                        <p class="text-muted mb-0">Total Informes</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card text-center">
                    <div class="card-body">
                        <i class="fas fa-clock text-warning" style="font-size: 2rem;"></i>
                        <h3 class="mt-2"><?= $estadisticas['pendientes'] ?></h3>
                        <p class="text-muted mb-0">Pendientes de Pago</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card text-center">
                    <div class="card-body">
                        <i class="fas fa-check-circle text-success" style="font-size: 2rem;"></i>
                        <h3 class="mt-2"><?= $estadisticas['pagados'] ?></h3>
                        <p class="text-muted mb-0">Pagados</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card text-center">
                    <div class="card-body">
                        <i class="fas fa-dollar-sign text-danger" style="font-size: 2rem;"></i>
                        <h3 class="mt-2">$<?= number_format($estadisticas['monto_pendiente_total'], 0) ?></h3>
                        <p class="text-muted mb-0">Monto Pendiente</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-search"></i> Filtros de Búsqueda</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Cliente</label>
                                    <input type="text" class="form-control" name="cliente" 
                                           value="<?= htmlspecialchars($filtro_cliente) ?>" 
                                           placeholder="Buscar por cliente..." list="clientes-list">
                                    <datalist id="clientes-list">
                                        <?php foreach ($clientes as $cliente): ?>
                                            <option value="<?= htmlspecialchars($cliente['nombre']) ?>">
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Fecha Desde</label>
                                    <input type="date" class="form-control" name="fecha_desde" 
                                           value="<?= $filtro_fecha_desde ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Fecha Hasta</label>
                                    <input type="date" class="form-control" name="fecha_hasta" 
                                           value="<?= $filtro_fecha_hasta ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Estado</label>
                                    <select class="form-select" name="estado_pago">
                                        <option value="">Todos</option>
                                        <option value="pendiente" <?= $filtro_estado == 'pendiente' ? 'selected' : '' ?>>Pendientes</option>
                                        <option value="pagado" <?= $filtro_estado == 'pagado' ? 'selected' : '' ?>>Pagados</option>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-search"></i> Buscar
                                    </button>
                                    <a href="cobros.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times"></i> Limpiar
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de Informes/Cobros -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Lista de Cobros</h5>
                        <span class="badge bg-primary"><?= count($informes) ?> informes encontrados</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($informes)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                <h4 class="text-muted">No se encontraron informes</h4>
                                <p class="text-muted">Intenta ajustar los filtros de búsqueda</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($informes as $informe): ?>
                                    <div class="col-md-6 col-lg-4">
                                        <div class="card informe-card h-100">
                                            <div class="card-header d-flex justify-content-between">
                                                <strong><?= htmlspecialchars($informe['cliente_nombre']) ?></strong>
                                                <span class="badge <?= $informe['estado_pago'] == 'pagado' ? 'badge-pagado' : 'badge-pendiente' ?>">
                                                    <?= $informe['estado_pago'] == 'pagado' ? 'Pagado' : 'Pendiente' ?>
                                                </span>
                                            </div>
                                            <div class="card-body">
                                                <h6 class="card-title"><?= htmlspecialchars($informe['titulo']) ?></h6>
                                                <p class="card-text">
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($informe['fecha_informe'])) ?>
                                                        <br><i class="fas fa-tools"></i> <?= ucfirst($informe['tipo_informe']) ?>
                                                        <?php if ($informe['cliente_telefono']): ?>
                                                            <br><i class="fas fa-phone"></i> <?= $informe['cliente_telefono'] ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </p>
                                                
                                                <?php if ($informe['estado_pago'] == 'pagado'): ?>
                                                    <div class="alert alert-success p-2">
                                                        <small>
                                                            <i class="fas fa-check-circle"></i> 
                                                            Pagado: <?= ucfirst($informe['tipo_pago']) ?>
                                                            <?php if ($informe['fecha_pago']): ?>
                                                                <br>Fecha: <?= date('d/m/Y', strtotime($informe['fecha_pago'])) ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                <?php else: ?>
                                                    <?php if ($informe['monto_pendiente']): ?>
                                                        <div class="alert alert-warning p-2">
                                                            <small>
                                                                <i class="fas fa-dollar-sign"></i> 
                                                                Monto: $<?= number_format($informe['monto_pendiente'], 0) ?>
                                                            </small>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="card-footer">
                                                <div class="btn-group w-100" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                                            onclick="editarPago(<?= $informe['id'] ?>, '<?= $informe['estado_pago'] ?>', '<?= $informe['tipo_pago'] ?>', <?= $informe['monto_pendiente'] ?: 'null' ?>, '<?= $informe['fecha_pago'] ?>', '<?= addslashes($informe['notas_pago']) ?>')">
                                                        <i class="fas fa-edit"></i> Editar Pago
                                                    </button>
                                                    <a href="generar_pdf_informe.php?id=<?= $informe['id'] ?>" 
                                                       class="btn btn-sm btn-outline-success" target="_blank">
                                                        <i class="fas fa-file-pdf"></i> PDF
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Editar Pago -->
    <div class="modal fade" id="modalEditarPago" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-dollar-sign"></i> Editar Estado de Pago</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="informe_id" id="edit_informe_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Estado de Pago *</label>
                            <select class="form-select" name="estado_pago" id="edit_estado_pago" onchange="toggleCamposPago()">
                                <option value="pendiente">Pendiente</option>
                                <option value="pagado">Pagado</option>
                            </select>
                        </div>

                        <div id="campos_pagado" style="display: none;">
                            <div class="mb-3">
                                <label class="form-label">Tipo de Pago *</label>
                                <select class="form-select" name="tipo_pago" id="edit_tipo_pago">
                                    <option value="">Seleccionar...</option>
                                    <option value="efectivo">Efectivo</option>
                                    <option value="yappy">Yappy</option>
                                    <option value="ach">ACH</option>
                                    <option value="cheque">Cheque</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Fecha de Pago</label>
                                <input type="date" class="form-control" name="fecha_pago" id="edit_fecha_pago">
                            </div>
                        </div>

                        <div id="campos_pendiente">
                            <div class="mb-3">
                                <label class="form-label">Monto Pendiente (Opcional)</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" name="monto_pendiente" 
                                           id="edit_monto_pendiente" step="0.01" min="0">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Notas del Pago</label>
                            <textarea class="form-control" name="notas_pago" id="edit_notas_pago" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="actualizar_pago" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editarPago(id, estado, tipo, monto, fecha, notas) {
            document.getElementById('edit_informe_id').value = id;
            document.getElementById('edit_estado_pago').value = estado;
            document.getElementById('edit_tipo_pago').value = tipo || '';
            document.getElementById('edit_monto_pendiente').value = monto || '';
            document.getElementById('edit_fecha_pago').value = fecha || '';
            document.getElementById('edit_notas_pago').value = notas || '';
            
            toggleCamposPago();
            
            new bootstrap.Modal(document.getElementById('modalEditarPago')).show();
        }

        function toggleCamposPago() {
            const estado = document.getElementById('edit_estado_pago').value;
            const camposPagado = document.getElementById('campos_pagado');
            const camposPendiente = document.getElementById('campos_pendiente');
            
            if (estado === 'pagado') {
                camposPagado.style.display = 'block';
                camposPendiente.style.display = 'none';
                
                // Hacer obligatorio el tipo de pago
                document.getElementById('edit_tipo_pago').required = true;
                document.getElementById('edit_monto_pendiente').required = false;
            } else {
                camposPagado.style.display = 'none';
                camposPendiente.style.display = 'block';
                
                // Quitar obligatoriedad del tipo de pago
                document.getElementById('edit_tipo_pago').required = false;
                document.getElementById('edit_monto_pendiente').required = false;
            }
        }

        // Inicializar la vista según el estado al cargar
        document.addEventListener('DOMContentLoaded', function() {
            toggleCamposPago();
        });
    </script>
</body>
</html>