<?php
require_once 'config.php';
requireLogin();

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    try {
        $pdo = conectarDB();
        $stmt = $pdo->prepare("DELETE FROM cotizaciones WHERE id = ?");
        $stmt->execute([$_GET['eliminar']]);
        $mensaje = "Cotización eliminada correctamente";
    } catch (Exception $e) {
        $error = "Error al eliminar: " . $e->getMessage();
    }
}

// Procesar cambio de estado
if (isset($_GET['cambiar_estado']) && isset($_GET['estado'])) {
    try {
        $pdo = conectarDB();
        $cotizacion_id = $_GET['cambiar_estado'];
        $nuevo_estado = $_GET['estado'];
        
        // Validar que el estado sea válido
        $estados_validos = ['pendiente', 'aprobada', 'rechazada', 'vencida'];
        if (in_array($nuevo_estado, $estados_validos)) {
            $stmt = $pdo->prepare("UPDATE cotizaciones SET estado = ? WHERE id = ?");
            $stmt->execute([$nuevo_estado, $cotizacion_id]);
            $mensaje = "Estado de la cotización actualizado a: " . ucfirst($nuevo_estado);
        } else {
            $error = "Estado no válido";
        }
    } catch (Exception $e) {
        $error = "Error al cambiar estado: " . $e->getMessage();
    }
}

// Obtener cotizaciones con información del cliente
try {
    $pdo = conectarDB();
    
    // Filtros
    $filtro_estado = $_GET['estado'] ?? '';
    $busqueda = $_GET['busqueda'] ?? '';
    
    $sql = "SELECT c.*, cl.nombre as cliente_nombre, cl.telefono as cliente_telefono,
            u.nombre as usuario_nombre 
            FROM cotizaciones c 
            LEFT JOIN clientes cl ON c.cliente_id = cl.id 
            LEFT JOIN usuarios u ON c.usuario_id = u.id";
    
    $params = [];
    $where = [];
    
    if ($filtro_estado) {
        $where[] = "c.estado = ?";
        $params[] = $filtro_estado;
    }
    
    if ($busqueda) {
        $where[] = "(cl.nombre LIKE ? OR c.numero_cotizacion LIKE ?)";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
    }
    
    if ($where) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    
    $sql .= " ORDER BY c.fecha_cotizacion DESC, c.id DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cotizaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener clientes para el formulario
    $stmt = $pdo->query("SELECT id, nombre, telefono, email FROM clientes WHERE activo = 1 ORDER BY nombre");
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener productos/servicios
    $stmt = $pdo->query("SELECT * FROM productos_servicios WHERE activo = 1 ORDER BY tipo, nombre");
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Estadísticas
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM cotizaciones");
    $total_cotizaciones = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM cotizaciones WHERE estado = 'aprobada'");
    $total_aprobadas = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(total), 0) as total FROM cotizaciones WHERE estado = 'aprobada' AND MONTH(fecha_cotizacion) = MONTH(CURRENT_DATE())");
    $total_mes = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    $cotizaciones = [];
    $clientes = [];
    $productos = [];
    $error = "Error al cargar datos: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cotizaciones - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <style>
        .hover-shadow:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            transform: translateY(-2px);
            transition: all 0.3s;
        }
        .estado-pendiente { background-color: #ffc107; }
        .estado-aprobada { background-color: #28a745; }
        .estado-rechazada { background-color: #dc3545; }
        .estado-vencida { background-color: #6c757d; }
        .badge { padding: 0.5em 1em; }
        .item-cotizacion {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
            margin-bottom: 10px;
            background-color: #f8f9fa;
        }
        .item-cotizacion:hover {
            background-color: #e9ecef;
        }
        .precio-item {
            font-size: 1.1em;
            font-weight: bold;
            color: #28a745;
        }
        .ui-autocomplete {
            max-height: 300px;
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 9999;
            border: 1px solid #ccc;
            background: white;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .ui-autocomplete .ui-menu-item {
            padding: 8px 12px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            font-size: 0.9em;
        }
        .ui-autocomplete .ui-menu-item:hover,
        .ui-autocomplete .ui-menu-item.ui-state-focus {
            background-color: #007bff;
            color: white;
        }
        .ui-autocomplete .ui-menu-item:last-child {
            border-bottom: none;
        }
        .totales-cotizacion {
            background-color: #f8f9fa;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            position: sticky;
            top: 20px;
        }
        .btn-agregar-item {
            background-color: #17a2b8;
            color: white;
            border: none;
        }
        .btn-agregar-item:hover {
            background-color: #138496;
            color: white;
        }
        .dropdown-header {
            color: #6c757d;
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 600;
            padding: 0.5rem 1rem;
        }
        .dropdown-item {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }
        .dropdown-item:hover {
            background-color: #f8f9fa;
        }
        .dropdown-item i {
            width: 20px;
            margin-right: 8px;
        }
        @media print {
            .no-print { display: none !important; }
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
                <a class="nav-link" href="index.php">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio
                </a>
            </div>
        </div>
    </nav>

    <!-- Contenido Principal -->
    <div class="container-fluid mt-4">
        <!-- Encabezado y Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h2><i class="fas fa-file-invoice-dollar"></i> Cotizaciones</h2>
                <p class="text-muted">Gestión de cotizaciones para clientes</p>
            </div>
            <div class="col-md-4 text-end">
                <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#modalNuevaCotizacion">
                    <i class="fas fa-plus"></i> Nueva Cotización
                </button>
                <a href="productos_servicios.php" class="btn btn-info">
                    <i class="fas fa-cogs"></i> Productos y Servicios
                </a>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if (isset($mensaje)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h5 class="card-title">Total Cotizaciones</h5>
                        <h2><?= $total_cotizaciones ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5 class="card-title">Aprobadas</h5>
                        <h2><?= $total_aprobadas ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-info">
                    <div class="card-body">
                        <h5 class="card-title">Ventas del Mes</h5>
                        <h2>$<?= number_format($total_mes, 2) ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control" id="buscarCotizacion" 
                           placeholder="Buscar por cliente o número..." value="<?= htmlspecialchars($busqueda) ?>">
                </div>
            </div>
            <div class="col-md-6">
                <select class="form-select" id="filtroEstado" onchange="filtrarCotizaciones()">
                    <option value="">Todos los estados</option>
                    <option value="pendiente" <?= $filtro_estado == 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                    <option value="aprobada" <?= $filtro_estado == 'aprobada' ? 'selected' : '' ?>>Aprobada</option>
                    <option value="rechazada" <?= $filtro_estado == 'rechazada' ? 'selected' : '' ?>>Rechazada</option>
                    <option value="vencida" <?= $filtro_estado == 'vencida' ? 'selected' : '' ?>>Vencida</option>
                </select>
            </div>
        </div>

        <!-- Lista de Cotizaciones -->
        <div class="row">
            <?php if (empty($cotizaciones)): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-3x mb-3"></i>
                        <h4>No hay cotizaciones registradas</h4>
                        <p>Comienza creando tu primera cotización</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevaCotizacion">
                            <i class="fas fa-plus"></i> Crear Primera Cotización
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-12">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Cliente</th>
                                    <th>Fecha</th>
                                    <th>Total</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cotizaciones as $cotizacion): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($cotizacion['numero_cotizacion']) ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($cotizacion['cliente_nombre']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($cotizacion['cliente_telefono']) ?></small>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($cotizacion['fecha_cotizacion'])) ?></td>
                                        <td class="precio-item">$<?= number_format($cotizacion['total'], 2) ?></td>
                                        <td>
                                            <span class="badge estado-<?= $cotizacion['estado'] ?>">
                                                <?= ucfirst($cotizacion['estado']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-cog"></i> Acciones
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><h6 class="dropdown-header">📄 Documentos</h6></li>
                                                    <li>
                                                        <a class="dropdown-item" href="generar_pdf_cotizacion.php?id=<?= $cotizacion['id'] ?>" target="_blank">
                                                            <i class="fas fa-eye text-primary"></i> Ver PDF
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="generar_pdf_cotizacion.php?id=<?= $cotizacion['id'] ?>&download=1">
                                                            <i class="fas fa-download text-success"></i> Descargar PDF
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><h6 class="dropdown-header">📊 Cambiar Estado</h6></li>
                                                    <li>
                                                        <a class="dropdown-item" href="?cambiar_estado=<?= $cotizacion['id'] ?>&estado=pendiente" 
                                                           onclick="return confirm('¿Cambiar estado a Pendiente?')">
                                                            <i class="fas fa-clock text-warning"></i> Marcar como Pendiente
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="?cambiar_estado=<?= $cotizacion['id'] ?>&estado=aprobada" 
                                                           onclick="return confirm('¿Cambiar estado a Aprobada?')">
                                                            <i class="fas fa-check-circle text-success"></i> Marcar como Aprobada
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="?cambiar_estado=<?= $cotizacion['id'] ?>&estado=rechazada" 
                                                           onclick="return confirm('¿Cambiar estado a Rechazada?')">
                                                            <i class="fas fa-times-circle text-danger"></i> Marcar como Rechazada
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><h6 class="dropdown-header">🛠️ Otras Acciones</h6></li>
                                                    <li>
                                                        <a class="dropdown-item" href="editar_cotizacion.php?id=<?= $cotizacion['id'] ?>">
                                                            <i class="fas fa-edit text-info"></i> Editar
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="duplicar_cotizacion.php?id=<?= $cotizacion['id'] ?>">
                                                            <i class="fas fa-copy text-info"></i> Duplicar
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item text-danger" href="?eliminar=<?= $cotizacion['id'] ?>" 
                                                           onclick="return confirm('¿Está seguro de eliminar esta cotización?')">
                                                            <i class="fas fa-trash"></i> Eliminar
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Nueva Cotización -->
    <div class="modal fade" id="modalNuevaCotizacion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-file-invoice-dollar"></i> Nueva Cotización</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="procesar_cotizacion.php" method="POST" id="formCotizacion">
                    <div class="modal-body">
                        <div class="row">
                            <!-- Columna Izquierda - Información General -->
                            <div class="col-md-8">
                                <!-- Información del Cliente -->
                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0"><i class="fas fa-user"></i> Información del Cliente</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <label class="form-label">Cliente *</label>
                                                <select class="form-select" name="cliente_id" id="cliente_id" required onchange="cargarDatosCliente()">
                                                    <option value="">Seleccionar cliente...</option>
                                                    <?php foreach ($clientes as $cliente): ?>
                                                        <option value="<?= $cliente['id'] ?>" 
                                                                data-telefono="<?= htmlspecialchars($cliente['telefono']) ?>"
                                                                data-email="<?= htmlspecialchars($cliente['email']) ?>">
                                                            <?= htmlspecialchars($cliente['nombre']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Fecha</label>
                                                <input type="date" class="form-control" name="fecha_cotizacion" 
                                                       value="<?= date('Y-m-d') ?>" required>
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-md-6">
                                                <label class="form-label">Teléfono</label>
                                                <input type="text" class="form-control" id="telefono_cliente" readonly>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Email</label>
                                                <input type="text" class="form-control" id="email_cliente" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Items de la Cotización -->
                                <div class="card">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0"><i class="fas fa-list"></i> Items de la Cotización</h6>
                                        <button type="button" class="btn btn-sm btn-agregar-item" onclick="agregarItem()">
                                            <i class="fas fa-plus"></i> Agregar Item
                                        </button>
                                    </div>
                                    <div class="card-body">
                                        <div id="contenedor-items">
                                            <!-- Los items se agregarán dinámicamente aquí -->
                                        </div>
                                    </div>
                                </div>

                                <!-- Notas -->
                                <div class="card mt-3">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0"><i class="fas fa-sticky-note"></i> Notas y Observaciones</h6>
                                    </div>
                                    <div class="card-body">
                                        <textarea class="form-control" name="notas" rows="3" 
                                                  placeholder="Notas adicionales para el cliente..."></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Columna Derecha - Totales -->
                            <div class="col-md-4">
                                <div class="totales-cotizacion">
                                    <h5 class="text-center mb-4">Resumen de Cotización</h5>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Validez (días)</label>
                                        <input type="number" class="form-control" name="validez_dias" value="30" min="1">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Estado</label>
                                        <select class="form-select" name="estado">
                                            <option value="pendiente">Pendiente</option>
                                            <option value="aprobada">Aprobada</option>
                                            <option value="rechazada">Rechazada</option>
                                        </select>
                                    </div>

                                    <hr>

                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Subtotal:</span>
                                        <span id="subtotal">$0.00</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Descuento:</span>
                                        <div class="input-group input-group-sm" style="width: 120px;">
                                            <input type="number" class="form-control" name="descuento" 
                                                   id="descuento" value="0" min="0" max="100" step="0.01"
                                                   onchange="calcularTotales()">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>ITBMS (7%):</span>
                                        <span id="itbms">$0.00</span>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between">
                                        <h5>Total:</h5>
                                        <h5 id="total" class="text-success">$0.00</h5>
                                    </div>
                                    <input type="hidden" name="subtotal_hidden" id="subtotal_hidden" value="0">
                                    <input type="hidden" name="itbms_hidden" id="itbms_hidden" value="0">
                                    <input type="hidden" name="total_hidden" id="total_hidden" value="0">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" name="guardar_tipo" value="guardar" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                        <button type="submit" name="guardar_tipo" value="guardar_y_ver" class="btn btn-success me-2">
                            <i class="fas fa-eye"></i> Guardar y Ver PDF
                        </button>
                        <button type="submit" name="guardar_tipo" value="guardar_y_descargar" class="btn btn-info">
                            <i class="fas fa-download"></i> Guardar y Descargar PDF
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Agregar Producto/Servicio -->
    <div class="modal fade" id="modalAgregarProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Agregar Producto/Servicio</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAgregarProducto">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Tipo *</label>
                            <select class="form-select" name="tipo" required>
                                <option value="servicio">Servicio</option>
                                <option value="producto">Producto</option>
                                <option value="herramienta">Herramienta</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nombre *</label>
                            <input type="text" class="form-control" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control" name="descripcion" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Precio *</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" name="precio" 
                                       step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Categoría</label>
                            <input type="text" class="form-control" name="categoria" 
                                   placeholder="Ej: Instalación, Mantenimiento, Repuestos">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-info">
                            <i class="fas fa-save"></i> Agregar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

 <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    
    <script>
    $(document).ready(function() {
        console.log('🚀 JavaScript iniciado');
        
        let contadorItems = 0;
        
        // Función para cargar datos del cliente
        window.cargarDatosCliente = function() {
            console.log('👤 Cargando datos del cliente');
            const select = document.getElementById('cliente_id');
            const option = select.options[select.selectedIndex];
            
            if (option.value) {
                $('#telefono_cliente').val(option.getAttribute('data-telefono') || '');
                $('#email_cliente').val(option.getAttribute('data-email') || '');
                console.log('✅ Datos del cliente cargados');
            } else {
                $('#telefono_cliente').val('');
                $('#email_cliente').val('');
            }
        };
        
        // Función para agregar item
        window.agregarItem = function() {
            contadorItems++;
            console.log('➕ Agregando item #' + contadorItems);
            
            const html = `
                <div class="item-cotizacion" id="item-${contadorItems}">
                    <div class="row align-items-end">
                        <div class="col-md-5">
                            <label class="form-label">Producto/Servicio</label>
                            <div class="input-group">
                                <input type="text" class="form-control buscar-producto" 
                                       id="producto-${contadorItems}" 
                                       name="items[${contadorItems}][nombre]"
                                       placeholder="Buscar o escribir producto/servicio...">
                                <button class="btn btn-outline-info" type="button" 
                                        data-bs-toggle="modal" data-bs-target="#modalAgregarProducto"
                                        title="Agregar nuevo producto/servicio">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <input type="hidden" name="items[${contadorItems}][producto_id]" 
                                   id="producto_id-${contadorItems}">
                            <input type="hidden" name="items[${contadorItems}][descripcion]" 
                                   id="descripcion-${contadorItems}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Cantidad</label>
                            <input type="number" class="form-control cantidad-item" 
                                   name="items[${contadorItems}][cantidad]" 
                                   id="cantidad-${contadorItems}" 
                                   value="1" min="1" step="1" onchange="calcularTotales()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Precio Unit.</label>
                            <input type="number" class="form-control precio-item" 
                                   name="items[${contadorItems}][precio]" 
                                   id="precio-${contadorItems}" 
                                   step="0.01" min="0" onchange="calcularTotales()">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Total</label>
                            <input type="text" class="form-control total-item" 
                                   id="total-${contadorItems}" readonly>
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-danger btn-sm" 
                                    onclick="eliminarItem(${contadorItems})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            $('#contenedor-items').append(html);
            configurarAutocomplete(contadorItems);
        };
        
        // Función para eliminar item
        window.eliminarItem = function(itemId) {
            console.log('🗑️ Eliminando item #' + itemId);
            if ($('.item-cotizacion').length > 1) {
                $('#item-' + itemId).fadeOut(300, function() {
                    $(this).remove();
                    calcularTotales();
                });
            } else {
                alert('Debe haber al menos un item en la cotización');
            }
        };
        
        // Función para calcular totales - CORREGIDA
        window.calcularTotales = function() {
            console.log('🧮 Calculando totales...');
            let subtotal = 0;
            
            $('.item-cotizacion').each(function() {
                const itemId = $(this).attr('id').split('-')[1];
                const cantidad = parseFloat($('#cantidad-' + itemId).val()) || 0;
                const precio = parseFloat($('#precio-' + itemId).val()) || 0;
                const totalItem = cantidad * precio;
                
                $('#total-' + itemId).val('$' + totalItem.toFixed(2));
                subtotal += totalItem;
            });
            
            const descuento = parseFloat($('#descuento').val()) || 0;
            const descuentoMonto = subtotal * (descuento / 100);
            const subtotalConDescuento = subtotal - descuentoMonto;
            const itbms = subtotalConDescuento * 0.07;
            const total = subtotalConDescuento + itbms;
            
            $('#subtotal').text('$' + subtotal.toFixed(2));
            $('#itbms').text('$' + itbms.toFixed(2));
            $('#total').text('$' + total.toFixed(2));
            
            $('#subtotal_hidden').val(subtotal.toFixed(2));
            $('#itbms_hidden').val(itbms.toFixed(2));
            $('#total_hidden').val(total.toFixed(2));
        };
        
        // Función para configurar autocomplete
        function configurarAutocomplete(itemId) {
            console.log('🔧 Configurando autocomplete para item #' + itemId);
            
            $('#producto-' + itemId).autocomplete({
                source: function(request, response) {
                    console.log('🔍 Buscando:', request.term);
                    $.ajax({
                        url: 'gestionar_productos.php',
                        method: 'GET',
                        data: {
                            accion: 'buscar_productos',
                            term: request.term
                        },
                        dataType: 'json',
                        success: function(data) {
                            console.log('✅ Productos encontrados:', data.length);
                            response(data);
                        },
                        error: function(xhr, status, error) {
                            console.error('❌ Error AJAX:', error);
                            response([]);
                        }
                    });
                },
                minLength: 0,
                delay: 300,
                select: function(event, ui) {
                    console.log('✅ Producto seleccionado:', ui.item.label);
                    
                    $('#producto_id-' + itemId).val(ui.item.id);
                    $('#producto-' + itemId).val(ui.item.value);
                    $('#descripcion-' + itemId).val(ui.item.descripcion);
                    $('#precio-' + itemId).val(ui.item.precio);
                    
                    calcularTotales();
                    return false;
                },
                focus: function(event, ui) {
                    return false;
                }
            }).on('focus click', function() {
                console.log('👆 Campo activado');
                if ($(this).val().length === 0) {
                    $(this).autocomplete('search', '');
                }
            });
        }
        
        // Función para filtrar cotizaciones
        window.filtrarCotizaciones = function() {
            const estado = $('#filtroEstado').val();
            const busqueda = $('#buscarCotizacion').val();
            
            let url = 'cotizaciones.php?';
            if (estado) url += 'estado=' + estado + '&';
            if (busqueda) url += 'busqueda=' + encodeURIComponent(busqueda);
            
            window.location.href = url;
        };
        
        // Event listeners
        $('#modalNuevaCotizacion').on('shown.bs.modal', function () {
            console.log('🚪 Modal abierto');
            if (contadorItems === 0) {
                agregarItem();
            }
        });
        
        $('#modalNuevaCotizacion').on('hidden.bs.modal', function() {
            console.log('🚪 Modal cerrado');
            $('#formCotizacion')[0].reset();
            $('#contenedor-items').empty();
            contadorItems = 0;
            $('#telefono_cliente').val('');
            $('#email_cliente').val('');
        });
        
        $('#buscarCotizacion').on('keyup', function(e) {
            if (e.keyCode === 13) {
                filtrarCotizaciones();
            }
        });
        
        // Agregar producto nuevo
        $('#formAgregarProducto').on('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('accion', 'agregar_producto');
            
            $.ajax({
                url: 'gestionar_productos.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    try {
                        const res = JSON.parse(response);
                        if (res.success) {
                            alert('Producto agregado exitosamente');
                            $('#modalAgregarProducto').modal('hide');
                            $('#formAgregarProducto')[0].reset();
                            location.reload();
                        } else {
                            alert('Error: ' + res.message);
                        }
                    } catch(e) {
                        alert('Error al procesar respuesta');
                        console.error(e);
                    }
                },
                error: function() {
                    alert('Error al agregar producto');
                }
            });
        });
        
        // Validar formulario antes de enviar
        $('#formCotizacion').on('submit', function(e) {
            const items = $('.item-cotizacion').length;
            if (items === 0) {
                e.preventDefault();
                alert('Debe agregar al menos un item a la cotización');
                return false;
            }
            
            let itemsValidos = true;
            $('.item-cotizacion').each(function() {
                const nombre = $(this).find('.buscar-producto').val();
                const precio = $(this).find('.precio-item').val();
                
                if (!nombre || nombre.trim() === '') {
                    itemsValidos = false;
                    return false;
                }
                
                if (!precio || parseFloat(precio) <= 0) {
                    itemsValidos = false;
                    return false;
                }
            });
            
            if (!itemsValidos) {
                e.preventDefault();
                alert('Todos los items deben tener producto/servicio y precio válido');
                return false;
            }
        });
        
        console.log('✅ JavaScript cargado completamente');
    });
    </script>
</body>
</html>
