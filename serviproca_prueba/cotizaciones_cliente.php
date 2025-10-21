<?php
require_once 'config.php';
requireLogin();

$cliente_id = $_GET['cliente_id'] ?? 0;

if (!$cliente_id) {
    header('Location: clientes.php');
    exit;
}

// Obtener información del cliente
try {
    $pdo = conectarDB();
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ? AND activo = 1");
    $stmt->execute([$cliente_id]);
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cliente) {
        header('Location: clientes.php');
        exit;
    }
    
    // Obtener cotizaciones del cliente
    $stmt = $pdo->prepare("
        SELECT c.*, u.nombre as usuario_nombre,
        (SELECT COUNT(*) FROM detalle_cotizaciones WHERE cotizacion_id = c.id) as total_items
        FROM cotizaciones c 
        LEFT JOIN usuarios u ON c.usuario_id = u.id 
        WHERE c.cliente_id = ? 
        ORDER BY c.fecha_cotizacion DESC, c.fecha_creacion DESC
    ");
    $stmt->execute([$cliente_id]);
    $cotizaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener productos/servicios para las cotizaciones
    $stmt = $pdo->query("SELECT * FROM productos_servicios WHERE activo = 1 ORDER BY tipo, nombre");
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular totales
    $total_cotizaciones = count($cotizaciones);
    $total_aprobadas = count(array_filter($cotizaciones, function($c) { return $c['estado'] == 'aprobada'; }));
    $total_pendientes = count(array_filter($cotizaciones, function($c) { return $c['estado'] == 'pendiente'; }));
    $suma_total = array_sum(array_column($cotizaciones, 'total'));
    $suma_aprobadas = array_sum(array_column(array_filter($cotizaciones, function($c) { return $c['estado'] == 'aprobada'; }), 'total'));
    
} catch (Exception $e) {
    $cliente = null;
    $cotizaciones = [];
    $productos = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cotizaciones - <?= htmlspecialchars($cliente['nombre'] ?? 'Cliente') ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <style>
        .cotizacion-card {
            border-radius: 10px;
            border-left: 4px solid #28a745;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.2s ease;
        }
        .cotizacion-card:hover {
            transform: translateY(-2px);
        }
        .cotizacion-pendiente { border-left-color: #ffc107; }
        .cotizacion-aprobada { border-left-color: #28a745; }
        .cotizacion-rechazada { border-left-color: #dc3545; }
        .cotizacion-vencida { border-left-color: #6c757d; }
        
        .cliente-info {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .total-destacado {
            font-size: 1.5rem;
            font-weight: bold;
        }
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
            max-height: 200px;
            overflow-y: auto;
            overflow-x: hidden;
        }
        .totales-cotizacion {
            background-color: #f8f9fa;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-tools"></i> <?= APP_NAME ?>
            </a>
            <span class="navbar-text text-white">
                <i class="fas fa-file-invoice-dollar"></i> Cotizaciones de <?= htmlspecialchars($cliente['nombre']) ?>
            </span>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="clientes.php">
                    <i class="fas fa-users"></i> Clientes
                </a>
                <a class="nav-link" href="cotizaciones.php">
                    <i class="fas fa-file-invoice-dollar"></i> Todas las Cotizaciones
                </a>
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home"></i> Inicio
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <!-- Información del cliente -->
        <div class="cliente-info">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-user-circle"></i> <?= htmlspecialchars($cliente['nombre']) ?></h2>
                    <p class="mb-0">
                        <?php if ($cliente['telefono']): ?>
                            <i class="fas fa-phone"></i> <?= htmlspecialchars($cliente['telefono']) ?> &nbsp;&nbsp;
                        <?php endif; ?>
                        <?php if ($cliente['email']): ?>
                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($cliente['email']) ?>
                        <?php endif; ?>
                    </p>
                    <?php if ($cliente['direccion']): ?>
                        <p class="mb-0 mt-1">
                            <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($cliente['direccion']) ?>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-light btn-lg" data-bs-toggle="modal" data-bs-target="#modalCrearCotizacion">
                        <i class="fas fa-plus"></i> Nueva Cotización
                    </button>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Total Cotizaciones</h5>
                        <h2 class="text-primary"><?= $total_cotizaciones ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Pendientes</h5>
                        <h2 class="text-warning"><?= $total_pendientes ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Aprobadas</h5>
                        <h2 class="text-success"><?= $total_aprobadas ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Total Aprobado</h5>
                        <h2 class="text-success">$<?= number_format($suma_aprobadas, 2) ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Header de cotizaciones -->
        <div class="row mb-4">
            <div class="col-md-6">
                <h3><i class="fas fa-file-invoice-dollar text-primary"></i> Cotizaciones</h3>
                <p class="text-muted">Total cotizado: $<?= number_format($suma_total, 2) ?></p>
            </div>
            <div class="col-md-6 text-end">
                <div class="btn-group">
                    <button class="btn btn-outline-secondary" onclick="filtrarEstado('')">Todas</button>
                    <button class="btn btn-outline-warning" onclick="filtrarEstado('pendiente')">Pendientes</button>
                    <button class="btn btn-outline-success" onclick="filtrarEstado('aprobada')">Aprobadas</button>
                    <button class="btn btn-outline-danger" onclick="filtrarEstado('rechazada')">Rechazadas</button>
                </div>
            </div>
        </div>

        <!-- Lista de cotizaciones -->
        <?php if (!empty($cotizaciones)): ?>
            <div class="row">
                <?php foreach ($cotizaciones as $cotizacion): ?>
                    <div class="col-lg-6 col-xl-4 mb-4 cotizacion-item" data-estado="<?= $cotizacion['estado'] ?>">
                        <div class="card cotizacion-card cotizacion-<?= $cotizacion['estado'] ?> h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="card-title mb-0">
                                        <?= htmlspecialchars($cotizacion['numero_cotizacion']) ?>
                                    </h5>
                                    <span class="badge <?= 
                                        $cotizacion['estado'] == 'aprobada' ? 'bg-success' : 
                                        ($cotizacion['estado'] == 'pendiente' ? 'bg-warning' : 
                                        ($cotizacion['estado'] == 'rechazada' ? 'bg-danger' : 'bg-secondary')) 
                                    ?>">
                                        <?= ucfirst($cotizacion['estado']) ?>
                                    </span>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <small class="text-muted">
                                            <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($cotizacion['fecha_cotizacion'])) ?>
                                        </small>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">
                                            <i class="fas fa-clock"></i> Vence: <?= date('d/m/Y', strtotime($cotizacion['fecha_vencimiento'])) ?>
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <small class="text-muted">
                                            <i class="fas fa-box"></i> Items: <?= $cotizacion['total_items'] ?>
                                        </small>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">
                                            <i class="fas fa-user"></i> <?= htmlspecialchars($cotizacion['usuario_nombre']) ?>
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="text-center total-destacado text-primary mb-3">
                                    $<?= number_format($cotizacion['total'], 2) ?>
                                </div>
                                
                                <?php if ($cotizacion['notas']): ?>
                                    <p class="card-text small text-muted">
                                        <?= substr(htmlspecialchars($cotizacion['notas']), 0, 100) ?><?= strlen($cotizacion['notas']) > 100 ? '...' : '' ?>
                                    </p>
                                <?php endif; ?>
                                
                                <div class="d-grid gap-2">
                                    <div class="btn-group btn-group-sm">
                                        <a href="generar_pdf_cotizacion.php?id=<?= $cotizacion['id'] ?>" 
                                           class="btn btn-outline-primary" target="_blank">
                                            <i class="fas fa-eye"></i> Ver PDF
                                        </a>
                                        <a href="generar_pdf_cotizacion.php?id=<?= $cotizacion['id'] ?>&download=1" 
                                           class="btn btn-outline-success">
                                            <i class="fas fa-download"></i> Descargar
                                        </a>
                                        <?php if ($cotizacion['estado'] == 'pendiente'): ?>
                                            <button class="btn btn-outline-warning" 
                                                    onclick="cambiarEstado(<?= $cotizacion['id'] ?>, 'aprobada')">
                                                <i class="fas fa-check"></i> Aprobar
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-file-invoice-dollar fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">No hay cotizaciones para este cliente</h4>
                <p class="text-muted mb-4">Crea la primera cotización</p>
                <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#modalCrearCotizacion">
                    <i class="fas fa-plus"></i> Crear Primera Cotización
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Crear Cotización -->
    <div class="modal fade" id="modalCrearCotizacion" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-file-invoice-dollar"></i> Nueva Cotización para <?= htmlspecialchars($cliente['nombre']) ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="procesar_cotizacion.php" method="POST" id="formCotizacion">
                    <input type="hidden" name="cliente_id" value="<?= $cliente_id ?>">
                    <input type="hidden" name="desde_cliente" value="1">
                    <div class="modal-body">
                        <div class="row">
                            <!-- Columna Izquierda - Información General -->
                            <div class="col-md-8">
                                <!-- Información básica -->
                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0"><i class="fas fa-info-circle"></i> Información General</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <label class="form-label">Fecha de Cotización</label>
                                                <input type="date" class="form-control" name="fecha_cotizacion" 
                                                       value="<?= date('Y-m-d') ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Validez (días)</label>
                                                <input type="number" class="form-control" name="validez_dias" 
                                                       value="30" min="1" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Items de la cotización -->
                                <div class="card">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0"><i class="fas fa-list"></i> Items de la Cotización</h6>
                                        <button type="button" class="btn btn-sm btn-info" onclick="agregarItem()">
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
                                                  placeholder="Términos y condiciones, forma de pago, garantías, etc."></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Columna Derecha - Totales -->
                            <div class="col-md-4">
                                <div class="totales-cotizacion">
                                    <h5 class="text-center mb-4">Resumen de Cotización</h5>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Estado Inicial</label>
                                        <select class="form-select" name="estado">
                                            <option value="pendiente">Pendiente</option>
                                            <option value="aprobada">Aprobada</option>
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
                        <button type="submit" name="accion" value="guardar" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Cotización
                        </button>
                        <button type="submit" name="accion" value="guardar_y_pdf" class="btn btn-success">
                            <i class="fas fa-file-pdf"></i> Guardar y Generar PDF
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
        let contadorItems = 0;
        
        // Agregar item inicial al abrir el modal
        $('#modalCrearCotizacion').on('shown.bs.modal', function () {
            if (contadorItems === 0) {
                agregarItem();
            }
        });
        
        // Función para agregar un nuevo item
        function agregarItem() {
            contadorItems++;
            const html = `
                <div class="item-cotizacion" id="item-${contadorItems}">
                    <div class="row align-items-end">
                        <div class="col-md-5">
                            <label class="form-label">Producto/Servicio</label>
                            <div class="input-group">
                                <input type="text" class="form-control buscar-producto" 
                                       id="producto-${contadorItems}" 
                                       name="items[${contadorItems}][nombre]"
                                       placeholder="Buscar o escribir...">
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
            
            // Configurar autocomplete para el nuevo item
            configurarAutocomplete(contadorItems);
        }
        
        // Función para configurar autocomplete
        function configurarAutocomplete(itemId) {
            $(`#producto-${itemId}`).autocomplete({
                source: function(request, response) {
                    $.ajax({
                        url: 'gestionar_productos.php',
                        data: {
                            accion: 'buscar_productos',
                            term: request.term
                        },
                        success: function(data) {
                            response(JSON.parse(data));
                        }
                    });
                },
                minLength: 2,
                select: function(event, ui) {
                    $(`#producto_id-${itemId}`).val(ui.item.value);
                    $(`#producto-${itemId}`).val(ui.item.nombre);
                    $(`#descripcion-${itemId}`).val(ui.item.descripcion);
                    $(`#precio-${itemId}`).val(ui.item.precio);
                    calcularTotales();
                    return false;
                }
            });
        }
        
        // Función para eliminar item
        function eliminarItem(itemId) {
            if ($('.item-cotizacion').length > 1) {
                $(`#item-${itemId}`).fadeOut(300, function() {
                    $(this).remove();
                    calcularTotales();
                });
            } else {
                alert('Debe haber al menos un item en la cotización');
            }
        }
        
        // Función para calcular totales
        function calcularTotales() {
            let subtotal = 0;
            
            $('.item-cotizacion').each(function() {
                const itemId = $(this).attr('id').split('-')[1];
                const cantidad = parseFloat($(`#cantidad-${itemId}`).val()) || 0;
                const precio = parseFloat($(`#precio-${itemId}`).val()) || 0;
                const totalItem = cantidad * precio;
                
                $(`#total-${itemId}`).val(' + totalItem.toFixed(2));
                subtotal += totalItem;
            });
            
            const descuento = parseFloat($('#descuento').val()) || 0;
            const descuentoMonto = subtotal * (descuento / 100);
            const subtotalConDescuento = subtotal - descuentoMonto;
            const itbms = subtotalConDescuento * 0.07;
            const total = subtotalConDescuento + itbms;
            
            $('#subtotal').text(' + subtotal.toFixed(2));
            $('#itbms').text(' + itbms.toFixed(2));
            $('#total').text(' + total.toFixed(2));
            
            $('#subtotal_hidden').val(subtotal.toFixed(2));
            $('#itbms_hidden').val(itbms.toFixed(2));
            $('#total_hidden').val(total.toFixed(2));
        }
        
        // Filtrar cotizaciones por estado
        function filtrarEstado(estado) {
            const items = document.querySelectorAll('.cotizacion-item');
            
            items.forEach(item => {
                if (estado === '' || item.dataset.estado === estado) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
        
        // Cambiar estado de cotización
        function cambiarEstado(id, nuevoEstado) {
            if (confirm(`¿Confirma cambiar el estado de la cotización a "${nuevoEstado}"?`)) {
                window.location.href = `procesar_cotizacion.php?cambiar_estado=${id}&estado=${nuevoEstado}&cliente_id=<?= $cliente_id ?>`;
            }
        }
        
        // Agregar producto/servicio nuevo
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
                    const res = JSON.parse(response);
                    if (res.success) {
                        alert(res.message);
                        $('#modalAgregarProducto').modal('hide');
                        $('#formAgregarProducto')[0].reset();
                    } else {
                        alert('Error: ' + res.message);
                    }
                },
                error: function() {
                    alert('Error al agregar el producto/servicio');
                }
            });
        });
        
        // Limpiar formulario al cerrar modal
        $('#modalCrearCotizacion').on('hidden.bs.modal', function () {
            $('#formCotizacion')[0].reset();
            $('#contenedor-items').empty();
            contadorItems = 0;
            calcularTotales();
        });
    </script>
</body>
</html>