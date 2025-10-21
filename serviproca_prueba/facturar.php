<?php
require_once 'config.php';
requireLogin();

// Solo administradores pueden facturar
if ($_SESSION['rol'] !== 'admin') {
    header('Location: index.php?error=acceso_denegado');
    exit;
}

$mensaje = '';
$error = '';

// Procesar creación de factura
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_factura'])) {
    try {
        $pdo = conectarDB();
        $pdo->beginTransaction();
        
        $cotizacion_id = $_POST['cotizacion_id'];
        $cliente_id = $_POST['cliente_id'];
        $metodo_pago = $_POST['metodo_pago'] ?? 'efectivo';
        $observaciones = $_POST['observaciones'] ?? '';
        
        // Obtener datos de la cotización
        $stmt = $pdo->prepare("SELECT * FROM cotizaciones WHERE id = ? AND estado IN ('pendiente', 'aprobada')");
        $stmt->execute([$cotizacion_id]);
        $cotizacion = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$cotizacion) {
            throw new Exception("Cotización no encontrada o ya procesada");
        }
        
        // Generar número de factura
        $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(numero_factura, 5) AS UNSIGNED)) as ultimo FROM facturas WHERE numero_factura LIKE 'FAC-%'");
        $ultimo = $stmt->fetch()['ultimo'] ?? 0;
        $numero_factura = 'FAC-' . str_pad($ultimo + 1, 6, '0', STR_PAD_LEFT);
        
        // Crear factura
        $stmt = $pdo->prepare("
            INSERT INTO facturas 
            (numero_factura, cliente_id, fecha_factura, fecha_vencimiento, subtotal, impuesto, total, estado, metodo_pago, observaciones, usuario_id) 
            VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), ?, ?, ?, 'pendiente', ?, ?, ?)
        ");
        $stmt->execute([
            $numero_factura,
            $cliente_id,
            $cotizacion['subtotal'],
            $cotizacion['impuesto'],
            $cotizacion['total'],
            $metodo_pago,
            $observaciones,
            $_SESSION['usuario_id']
        ]);
        
        $factura_id = $pdo->lastInsertId();
        
        // Obtener detalles de la cotización
        $stmt = $pdo->prepare("SELECT * FROM detalle_cotizaciones WHERE cotizacion_id = ?");
        $stmt->execute([$cotizacion_id]);
        $detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Insertar detalles de la factura
        foreach ($detalles as $detalle) {
            $stmt = $pdo->prepare("
                INSERT INTO detalle_facturas 
                (factura_id, repuesto_id, descripcion, cantidad, precio_unitario, subtotal) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            // Si existe producto_servicio_id, obtener descripción
            $descripcion = $detalle['descripcion'] ?? '';
            if (!empty($detalle['producto_servicio_id'])) {
                $stmt_prod = $pdo->prepare("SELECT nombre, codigo FROM productos_servicios WHERE id = ?");
                $stmt_prod->execute([$detalle['producto_servicio_id']]);
                $producto = $stmt_prod->fetch();
                if ($producto) {
                    $descripcion = ($producto['codigo'] ? $producto['codigo'] . ' - ' : '') . $producto['nombre'];
                }
            }
            
            $stmt->execute([
                $factura_id,
                $detalle['repuesto_id'] ?? null,
                $descripcion,
                $detalle['cantidad'],
                $detalle['precio_unitario'],
                $detalle['subtotal']
            ]);
        }
        
        // Cambiar estado de cotización a 'facturada'
        $stmt = $pdo->prepare("UPDATE cotizaciones SET estado = 'facturada' WHERE id = ?");
        $stmt->execute([$cotizacion_id]);
        
        $pdo->commit();
        $mensaje = "Factura $numero_factura creada exitosamente";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error al crear la factura: " . $e->getMessage();
    }
}

// Procesar cambio de estado de factura
if (isset($_GET['cambiar_estado']) && isset($_GET['estado'])) {
    try {
        $pdo = conectarDB();
        $factura_id = $_GET['cambiar_estado'];
        $nuevo_estado = $_GET['estado'];
        
        $estados_validos = ['pendiente', 'pagada', 'anulada'];
        if (in_array($nuevo_estado, $estados_validos)) {
            $stmt = $pdo->prepare("UPDATE facturas SET estado = ? WHERE id = ?");
            $stmt->execute([$nuevo_estado, $factura_id]);
            $mensaje = "Estado de la factura actualizado";
        }
    } catch (Exception $e) {
        $error = "Error al cambiar estado: " . $e->getMessage();
    }
}

// Obtener estadísticas
try {
    $pdo = conectarDB();
    
    // Estadísticas de facturación
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_facturas,
            SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
            SUM(CASE WHEN estado = 'pagada' THEN 1 ELSE 0 END) as pagadas,
            SUM(CASE WHEN estado = 'anulada' THEN 1 ELSE 0 END) as anuladas,
            SUM(total) as total_facturado,
            SUM(CASE WHEN estado = 'pagada' THEN total ELSE 0 END) as total_cobrado
        FROM facturas
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Obtener facturas con filtros
    $filtro = $_GET['filtro'] ?? 'todas';
    $where_clause = '';
    if ($filtro !== 'todas') {
        $where_clause = "WHERE f.estado = '$filtro'";
    }
    
    $stmt = $pdo->query("
        SELECT f.*, c.nombre as cliente_nombre, c.cedula_ruc, u.nombre as usuario_nombre
        FROM facturas f
        LEFT JOIN clientes c ON f.cliente_id = c.id
        LEFT JOIN usuarios u ON f.usuario_id = u.id
        $where_clause
        ORDER BY f.fecha_factura DESC, f.id DESC
    ");
    $facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener cotizaciones listas para facturar (aprobadas y pendientes)
    $stmt = $pdo->query("
        SELECT c.*, cl.nombre as cliente_nombre, cl.cedula_ruc,
               (SELECT COUNT(*) FROM detalle_cotizaciones WHERE cotizacion_id = c.id) as items_count,
               u.nombre as usuario_nombre
        FROM cotizaciones c
        LEFT JOIN clientes cl ON c.cliente_id = cl.id
        LEFT JOIN usuarios u ON c.usuario_id = u.id
        WHERE c.estado IN ('pendiente', 'aprobada')
        ORDER BY c.fecha_cotizacion DESC
    ");
    $cotizaciones_pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $stats = ['total_facturas' => 0, 'pendientes' => 0, 'pagadas' => 0, 'anuladas' => 0, 'total_facturado' => 0, 'total_cobrado' => 0];
    $facturas = [];
    $cotizaciones_pendientes = [];
    $error = "Error al cargar datos: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facturación - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .hover-shadow:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            transform: translateY(-2px);
            transition: all 0.3s;
        }
        .estado-pendiente { background-color: #ffc107; color: #000; }
        .estado-aprobada { background-color: #28a745; color: #fff; }
        .estado-pagada { background-color: #17a2b8; color: #fff; }
        .estado-anulada { background-color: #dc3545; color: #fff; }
        .card-cotizacion {
            border-left: 4px solid #007bff;
            margin-bottom: 15px;
        }
        .card-cotizacion.pendiente { border-left-color: #ffc107; }
        .card-cotizacion.aprobada { border-left-color: #28a745; }
        .precio-destacado {
            font-size: 1.2em;
            font-weight: bold;
            color: #28a745;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-tools"></i> <?= APP_NAME ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="cotizaciones.php">
                    <i class="fas fa-file-invoice-dollar"></i> Cotizaciones
                </a>
                <a class="nav-link" href="index.php">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio
                </a>
            </div>
        </div>
    </nav>

    <!-- Contenido Principal -->
    <div class="container-fluid mt-4">
        <!-- Encabezado -->
        <div class="row mb-4">
            <div class="col-md-12">
                <h2><i class="fas fa-file-invoice"></i> Sistema de Facturación</h2>
                <p class="text-muted">Crear facturas desde cotizaciones aprobadas</p>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if ($mensaje): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h5 class="card-title">Total Facturas</h5>
                        <h2><?= $stats['total_facturas'] ?></h2>
                        <small>$<?= number_format($stats['total_facturado'], 2) ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <h5 class="card-title">Pendientes</h5>
                        <h2><?= $stats['pendientes'] ?></h2>
                        <small>Por cobrar</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5 class="card-title">Pagadas</h5>
                        <h2><?= $stats['pagadas'] ?></h2>
                        <small>$<?= number_format($stats['total_cobrado'], 2) ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-danger">
                    <div class="card-body">
                        <h5 class="card-title">Anuladas</h5>
                        <h2><?= $stats['anuladas'] ?></h2>
                        <small>Canceladas</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cotizaciones Listas para Facturar -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-clipboard-list"></i> Cotizaciones Listas para Facturar
                            <span class="badge bg-light text-dark ms-2"><?= count($cotizaciones_pendientes) ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($cotizaciones_pendientes)): ?>
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle fa-2x mb-3"></i>
                                <h5>No hay cotizaciones pendientes de facturar</h5>
                                <p>Ve a <a href="cotizaciones.php">Cotizaciones</a> para crear nuevas cotizaciones y que aparezcan aquí.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($cotizaciones_pendientes as $cotizacion): ?>
                                    <div class="col-md-6 col-lg-4 mb-3">
                                        <div class="card card-cotizacion <?= $cotizacion['estado'] ?> hover-shadow">
                                            <div class="card-header d-flex justify-content-between align-items-center">
                                                <span class="badge estado-<?= $cotizacion['estado'] ?>">
                                                    <?= strtoupper($cotizacion['estado']) ?>
                                                </span>
                                                <small class="text-muted"><?= $cotizacion['numero_cotizacion'] ?></small>
                                            </div>
                                            <div class="card-body">
                                                <h6 class="card-title">
                                                    <i class="fas fa-user"></i> 
                                                    <?= htmlspecialchars($cotizacion['cliente_nombre']) ?>
                                                </h6>
                                                <p class="card-text">
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar"></i> 
                                                        <?= date('d/m/Y', strtotime($cotizacion['fecha_cotizacion'])) ?>
                                                    </small><br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-list"></i> 
                                                        <?= $cotizacion['items_count'] ?> items
                                                    </small>
                                                </p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="precio-destacado">$<?= number_format($cotizacion['total'], 2) ?></span>
                                                    <div class="btn-group">
                                                        <button class="btn btn-sm btn-outline-primary" 
                                                                onclick="verDetalleCotizacion(<?= $cotizacion['id'] ?>)"
                                                                title="Ver detalles">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-success" 
                                                                onclick="facturarCotizacion(<?= $cotizacion['id'] ?>)"
                                                                title="<?= $cotizacion['estado'] === 'pendiente' ? 'Aprobar y Facturar' : 'Facturar Ahora' ?>">
                                                            <i class="fas fa-file-invoice"></i>
                                                            <?= $cotizacion['estado'] === 'pendiente' ? 'Aprobar y Facturar' : 'Facturar Ahora' ?>
                                                        </button>
                                                    </div>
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

        <!-- Facturas Creadas -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-file-invoice"></i> Facturas Creadas
                            <span class="badge bg-light text-dark ms-2"><?= count($facturas) ?></span>
                        </h5>
                        <div class="btn-group">
                            <select class="form-select form-select-sm" onchange="filtrarFacturas(this.value)">
                                <option value="todas" <?= $filtro === 'todas' ? 'selected' : '' ?>>Todas</option>
                                <option value="pendiente" <?= $filtro === 'pendiente' ? 'selected' : '' ?>>Pendientes</option>
                                <option value="pagada" <?= $filtro === 'pagada' ? 'selected' : '' ?>>Pagadas</option>
                                <option value="anulada" <?= $filtro === 'anulada' ? 'selected' : '' ?>>Anuladas</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($facturas)): ?>
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle fa-2x mb-3"></i>
                                <h5>No hay facturas creadas</h5>
                                <p>Las facturas aparecerán aquí una vez que factures las cotizaciones.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Número</th>
                                            <th>Cliente</th>
                                            <th>Fecha</th>
                                            <th>Total</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($facturas as $factura): ?>
                                            <tr>
                                                <td><strong><?= $factura['numero_factura'] ?></strong></td>
                                                <td>
                                                    <?= htmlspecialchars($factura['cliente_nombre']) ?><br>
                                                    <small class="text-muted"><?= htmlspecialchars($factura['cedula_ruc']) ?></small>
                                                </td>
                                                <td><?= date('d/m/Y', strtotime($factura['fecha_factura'])) ?></td>
                                                <td class="precio-destacado">$<?= number_format($factura['total'], 2) ?></td>
                                                <td>
                                                    <span class="badge estado-<?= $factura['estado'] ?>">
                                                        <?= ucfirst($factura['estado']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="generar_pdf_factura.php?id=<?= $factura['id'] ?>" 
                                                           class="btn btn-sm btn-outline-primary" target="_blank"
                                                           title="Ver PDF">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <a href="generar_pdf_factura.php?id=<?= $factura['id'] ?>&download=1" 
                                                           class="btn btn-sm btn-outline-success"
                                                           title="Descargar PDF">
                                                            <i class="fas fa-download"></i>
                                                        </a>
                                                        <?php if ($factura['estado'] === 'pendiente'): ?>
                                                            <a href="?cambiar_estado=<?= $factura['id'] ?>&estado=pagada" 
                                                               class="btn btn-sm btn-outline-success"
                                                               onclick="return confirm('¿Marcar como pagada?')"
                                                               title="Marcar como pagada">
                                                                <i class="fas fa-check"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detalles de Cotización -->
    <div class="modal fade" id="modalDetalleCotizacion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-list"></i> Detalles de la Cotización</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="contenido-detalle-cotizacion">
                        <div class="text-center">
                            <div class="spinner-border" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Facturar Cotización -->
    <div class="modal fade" id="modalFacturarCotizacion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-file-invoice"></i> Crear Factura</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div id="contenido-facturar-cotizacion">
                            <div class="text-center">
                                <div class="spinner-border" role="status">
                                    <span class="visually-hidden">Cargando...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="crear_factura" class="btn btn-success">
                            <i class="fas fa-file-invoice"></i> Crear Factura
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function filtrarFacturas(estado) {
            window.location.href = 'facturar.php?filtro=' + estado;
        }

        function verDetalleCotizacion(cotizacionId) {
            const modal = new bootstrap.Modal(document.getElementById('modalDetalleCotizacion'));
            const contenido = document.getElementById('contenido-detalle-cotizacion');
            
            // Mostrar spinner
            contenido.innerHTML = `
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
            `;
            
            modal.show();
            
            // Cargar detalles via AJAX
            fetch('obtener_detalle_cotizacion.php?id=' + cotizacionId)
                .then(response => response.text())
                .then(data => {
                    contenido.innerHTML = data;
                })
                .catch(error => {
                    contenido.innerHTML = '<div class="alert alert-danger">Error al cargar los detalles</div>';
                });
        }

        function facturarCotizacion(cotizacionId) {
            const modal = new bootstrap.Modal(document.getElementById('modalFacturarCotizacion'));
            const contenido = document.getElementById('contenido-facturar-cotizacion');
            
            // Mostrar spinner
            contenido.innerHTML = `
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
            `;
            
            modal.show();
            
            // Cargar formulario de facturación via AJAX
            fetch('obtener_detalle_cotizacion.php?id=' + cotizacionId + '&accion=facturar')
                .then(response => response.text())
                .then(data => {
                    contenido.innerHTML = data;
                })
                .catch(error => {
                    contenido.innerHTML = '<div class="alert alert-danger">Error al cargar el formulario</div>';
                });
        }
    </script>
</body>
</html>