<?php
require_once 'config.php';
requireLogin();

$cotizacion_id = $_GET['id'] ?? 0;
$accion = $_GET['accion'] ?? 'detalle';

if (!$cotizacion_id) {
    echo '<div class="alert alert-danger">ID de cotización no válido</div>';
    exit;
}

try {
    $pdo = conectarDB();
    
    // Obtener datos de la cotización
    $stmt = $pdo->prepare("
        SELECT c.*, cl.nombre as cliente_nombre, cl.cedula_ruc, cl.telefono, cl.email, cl.direccion,
               u.nombre as usuario_nombre
        FROM cotizaciones c
        LEFT JOIN clientes cl ON c.cliente_id = cl.id
        LEFT JOIN usuarios u ON c.usuario_id = u.id
        WHERE c.id = ?
    ");
    $stmt->execute([$cotizacion_id]);
    $cotizacion = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cotizacion) {
        echo '<div class="alert alert-danger">Cotización no encontrada</div>';
        exit;
    }
    
    // Obtener detalles de la cotización
    $stmt = $pdo->prepare("
        SELECT dc.*, ps.nombre as producto_nombre, ps.codigo, ps.marca, ps.modelo, ps.btu, ps.es_inverter
        FROM detalle_cotizaciones dc
        LEFT JOIN productos_servicios ps ON dc.producto_servicio_id = ps.id
        WHERE dc.cotizacion_id = ?
        ORDER BY dc.id
    ");
    $stmt->execute([$cotizacion_id]);
    $detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($accion === 'facturar') {
        // Mostrar formulario de facturación
        ?>
        <input type="hidden" name="cotizacion_id" value="<?= $cotizacion['id'] ?>">
        <input type="hidden" name="cliente_id" value="<?= $cotizacion['cliente_id'] ?>">
        
        <div class="row mb-3">
            <div class="col-md-6">
                <h6><i class="fas fa-user"></i> Información del Cliente</h6>
                <p class="mb-1"><strong><?= htmlspecialchars($cotizacion['cliente_nombre']) ?></strong></p>
                <p class="mb-1 text-muted"><?= htmlspecialchars($cotizacion['cedula_ruc']) ?></p>
                <p class="mb-0 text-muted"><?= htmlspecialchars($cotizacion['telefono']) ?></p>
            </div>
            <div class="col-md-6">
                <h6><i class="fas fa-file-invoice-dollar"></i> Información de la Cotización</h6>
                <p class="mb-1"><strong><?= $cotizacion['numero_cotizacion'] ?></strong></p>
                <p class="mb-1 text-muted">Fecha: <?= date('d/m/Y', strtotime($cotizacion['fecha_cotizacion'])) ?></p>
                <p class="mb-0 text-muted">Estado: <span class="badge bg-<?= $cotizacion['estado'] === 'aprobada' ? 'success' : 'warning' ?>"><?= ucfirst($cotizacion['estado']) ?></span></p>
            </div>
        </div>
        
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">Método de Pago</label>
                <select class="form-select" name="metodo_pago" required>
                    <option value="efectivo">Efectivo</option>
                    <option value="tarjeta">Tarjeta</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="cheque">Cheque</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Observaciones</label>
                <input type="text" class="form-control" name="observaciones" 
                       placeholder="Observaciones adicionales...">
            </div>
        </div>
        
        <h6><i class="fas fa-list"></i> Items a Facturar</h6>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Producto/Servicio</th>
                        <th>Cantidad</th>
                        <th>Precio Unit.</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detalles as $detalle): ?>
                        <tr>
                            <td>
                                <?php if ($detalle['producto_nombre']): ?>
                                    <strong><?= htmlspecialchars($detalle['producto_nombre']) ?></strong>
                                    <?php if ($detalle['codigo']): ?>
                                        <br><small class="text-muted">Código: <?= htmlspecialchars($detalle['codigo']) ?></small>
                                    <?php endif; ?>
                                    <?php if ($detalle['marca']): ?>
                                        <br><small class="text-muted">Marca: <?= htmlspecialchars($detalle['marca']) ?></small>
                                    <?php endif; ?>
                                    <?php if ($detalle['btu']): ?>
                                        <br><small class="text-muted"><?= number_format($detalle['btu']) ?> BTU</small>
                                        <?php if ($detalle['es_inverter']): ?>
                                            <span class="badge bg-info">INVERTER</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?= htmlspecialchars($detalle['descripcion'] ?? 'Sin descripción') ?>
                                <?php endif; ?>
                            </td>
                            <td><?= $detalle['cantidad'] ?></td>
                            <td>$<?= number_format($detalle['precio_unitario'], 2) ?></td>
                            <td><strong>$<?= number_format($detalle['subtotal'], 2) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3">Subtotal:</th>
                        <th>$<?= number_format($cotizacion['subtotal'], 2) ?></th>
                    </tr>
                    <?php if ($cotizacion['descuento'] > 0): ?>
                        <tr>
                            <th colspan="3">Descuento:</th>
                            <th>-$<?= number_format($cotizacion['subtotal'] * ($cotizacion['descuento'] / 100), 2) ?></th>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th colspan="3">ITBMS (7%):</th>
                        <th>$<?= number_format($cotizacion['impuesto'], 2) ?></th>
                    </tr>
                    <tr class="table-success">
                        <th colspan="3">TOTAL A FACTURAR:</th>
                        <th>$<?= number_format($cotizacion['total'], 2) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <?php
    } else {
        // Mostrar solo detalles
        ?>
        <div class="row mb-3">
            <div class="col-md-6">
                <h6><i class="fas fa-user"></i> Cliente</h6>
                <p class="mb-1"><strong><?= htmlspecialchars($cotizacion['cliente_nombre']) ?></strong></p>
                <p class="mb-1"><?= htmlspecialchars($cotizacion['cedula_ruc']) ?></p>
                <p class="mb-1"><?= htmlspecialchars($cotizacion['telefono']) ?></p>
                <p class="mb-0"><?= htmlspecialchars($cotizacion['email']) ?></p>
            </div>
            <div class="col-md-6">
                <h6><i class="fas fa-file-invoice-dollar"></i> Cotización</h6>
                <p class="mb-1"><strong><?= $cotizacion['numero_cotizacion'] ?></strong></p>
                <p class="mb-1">Fecha: <?= date('d/m/Y', strtotime($cotizacion['fecha_cotizacion'])) ?></p>
                <p class="mb-1">Estado: <span class="badge bg-<?= $cotizacion['estado'] === 'aprobada' ? 'success' : 'warning' ?>"><?= ucfirst($cotizacion['estado']) ?></span></p>
                <p class="mb-0">Usuario: <?= htmlspecialchars($cotizacion['usuario_nombre']) ?></p>
            </div>
        </div>
        
        <h6><i class="fas fa-list"></i> Items Cotizados</h6>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Producto/Servicio</th>
                        <th>Cantidad</th>
                        <th>Precio Unit.</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detalles as $detalle): ?>
                        <tr>
                            <td>
                                <?php if ($detalle['producto_nombre']): ?>
                                    <strong><?= htmlspecialchars($detalle['producto_nombre']) ?></strong>
                                    <?php if ($detalle['codigo']): ?>
                                        <br><small class="text-muted">Código: <?= htmlspecialchars($detalle['codigo']) ?></small>
                                    <?php endif; ?>
                                    <?php if ($detalle['marca'] || $detalle['modelo']): ?>
                                        <br><small class="text-muted">
                                            <?= htmlspecialchars($detalle['marca']) ?>
                                            <?= $detalle['modelo'] ? ' - ' . htmlspecialchars($detalle['modelo']) : '' ?>
                                        </small>
                                    <?php endif; ?>
                                    <?php if ($detalle['btu']): ?>
                                        <br><small class="text-muted"><?= number_format($detalle['btu']) ?> BTU</small>
                                        <?php if ($detalle['es_inverter']): ?>
                                            <span class="badge bg-info">INVERTER</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?= htmlspecialchars($detalle['descripcion'] ?? 'Sin descripción') ?>
                                <?php endif; ?>
                            </td>
                            <td><?= $detalle['cantidad'] ?></td>
                            <td>$<?= number_format($detalle['precio_unitario'], 2) ?></td>
                            <td><strong>$<?= number_format($detalle['subtotal'], 2) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3">Subtotal:</th>
                        <th>$<?= number_format($cotizacion['subtotal'], 2) ?></th>
                    </tr>
                    <?php if ($cotizacion['descuento'] > 0): ?>
                        <tr>
                            <th colspan="3">Descuento (<?= $cotizacion['descuento'] ?>%):</th>
                            <th>-$<?= number_format($cotizacion['subtotal'] * ($cotizacion['descuento'] / 100), 2) ?></th>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th colspan="3">ITBMS (7%):</th>
                        <th>$<?= number_format($cotizacion['impuesto'], 2) ?></th>
                    </tr>
                    <tr class="table-success">
                        <th colspan="3">TOTAL:</th>
                        <th>$<?= number_format($cotizacion['total'], 2) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <?php if ($cotizacion['observaciones']): ?>
            <h6><i class="fas fa-sticky-note"></i> Observaciones</h6>
            <p class="text-muted"><?= nl2br(htmlspecialchars($cotizacion['observaciones'])) ?></p>
        <?php endif; ?>
        
        <?php
    }
    
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
}
?>