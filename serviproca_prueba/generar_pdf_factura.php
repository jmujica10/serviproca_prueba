<?php
require_once 'config.php';
requireLogin();

try {
    $pdo = conectarDB();
    $factura_id = $_GET['id'] ?? 0;
    $download = isset($_GET['download']);
    
    if (!$factura_id) {
        throw new Exception("ID de factura no válido");
    }
    
    // Obtener datos de la factura
    $stmt = $pdo->prepare("
        SELECT f.*, c.nombre as cliente_nombre, c.cedula_ruc, c.telefono, c.email, 
               c.direccion, u.nombre as usuario_nombre
        FROM facturas f
        LEFT JOIN clientes c ON f.cliente_id = c.id
        LEFT JOIN usuarios u ON f.usuario_id = u.id
        WHERE f.id = ?
    ");
    $stmt->execute([$factura_id]);
    $factura = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$factura) {
        throw new Exception("Factura no encontrada");
    }
    
    // Obtener detalles de la factura - CORREGIDO para tu estructura
    $stmt = $pdo->prepare("
        SELECT df.*,
               r.codigo as repuesto_codigo, r.nombre as repuesto_nombre,
               i.titulo as informe_titulo
        FROM detalle_facturas df
        LEFT JOIN repuestos r ON df.repuesto_id = r.id
        LEFT JOIN informes i ON df.informe_id = i.id
        WHERE df.factura_id = ?
        ORDER BY df.id
    ");
    $stmt->execute([$factura_id]);
    $detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Si no hay detalles, crear uno ficticio con los datos de la factura
    if (empty($detalles)) {
        $detalles = array(
            array(
                'descripcion' => 'Servicio de aire acondicionado',
                'cantidad' => 1,
                'precio_unitario' => $factura['total'],
                'subtotal' => $factura['total'],
                'repuesto_codigo' => '',
                'repuesto_nombre' => '',
                'informe_titulo' => ''
            )
        );
    }
    
    // CORREGIDO: Configurar headers correctamente
    if ($download) {
        // Para descarga: generar HTML que se puede imprimir como PDF
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: inline; filename="factura_' . $factura['numero_factura'] . '.html"');
    } else {
        // Para vista normal
        header('Content-Type: text/html; charset=utf-8');
    }
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factura <?= $factura['numero_factura'] ?> - SERVIPROCA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 12px; }
        }
        
        .factura-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px 10px 0 0;
        }
        
        .estado-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
        }
        
        .estado-pendiente { background: #ffc107; color: #000; }
        .estado-pagada { background: #28a745; color: #fff; }
        .estado-anulada { background: #6c757d; color: #fff; }
        
        .company-logo {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: #007bff;
        }
        
        .factura-content {
            padding: 2rem;
        }
        
        .table-items th {
            background: #f8f9fa;
            border-top: 2px solid #007bff;
        }
        
        .totales-box {
            background: #f8f9fa;
            border: 2px solid #007bff;
            border-radius: 10px;
            padding: 1.5rem;
        }
        
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            opacity: 0.1;
            z-index: -1;
            color: #007bff;
            font-weight: bold;
        }
    </style>
</head>
<body class="bg-white">
    <!-- Marca de agua del estado -->
    <div class="watermark"><?= strtoupper($factura['estado']) ?></div>
    
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="card border-0 shadow">
                    <!-- Header de la Factura -->
                    <div class="factura-header position-relative">
                        <!-- Badge del Estado -->
                        <span class="badge estado-<?= $factura['estado'] ?> estado-badge">
                            <?= strtoupper($factura['estado']) ?>
                        </span>
                        
                        <div class="row align-items-center">
                            <div class="col-md-2">
                                <div class="company-logo">
                                    <strong></strong>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h2 class="mb-1">SERVIPROCA</h2>
                                <p class="mb-0 opacity-75">Servicios Profesionales de Aire Acondicionado</p>
                                <small class="opacity-75">RUC: 1234567-8-123456 DV 12</small>
                            </div>
                            <div class="col-md-4 text-end">
                                <h3 class="mb-1"><?= $factura['numero_factura'] ?></h3>
                                <p class="mb-0 opacity-75">Factura de Venta</p>
                                <small class="opacity-75">
                                    Fecha: <?= date('d/m/Y', strtotime($factura['fecha_factura'])) ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Contenido de la Factura -->
                    <div class="factura-content">
                        <!-- Información del Cliente y Factura -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5 class="text-primary border-bottom pb-2">
                                    Datos del Cliente
                                </h5>
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td class="fw-bold">Nombre:</td>
                                        <td><?= htmlspecialchars($factura['cliente_nombre']) ?></td>
                                    </tr>
                                    <?php if ($factura['cedula_ruc']): ?>
                                    <tr>
                                        <td class="fw-bold">Cédula/RUC:</td>
                                        <td><?= htmlspecialchars($factura['cedula_ruc']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if ($factura['telefono']): ?>
                                    <tr>
                                        <td class="fw-bold">Teléfono:</td>
                                        <td><?= htmlspecialchars($factura['telefono']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if ($factura['email']): ?>
                                    <tr>
                                        <td class="fw-bold">Email:</td>
                                        <td><?= htmlspecialchars($factura['email']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if ($factura['direccion']): ?>
                                    <tr>
                                        <td class="fw-bold">Dirección:</td>
                                        <td><?= htmlspecialchars($factura['direccion']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h5 class="text-primary border-bottom pb-2">
                                    Datos de la Factura
                                </h5>
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td class="fw-bold">Número:</td>
                                        <td><?= $factura['numero_factura'] ?></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Fecha Emisión:</td>
                                        <td><?= date('d/m/Y', strtotime($factura['fecha_factura'])) ?></td>
                                    </tr>
                                    <?php if ($factura['fecha_vencimiento']): ?>
                                    <tr>
                                        <td class="fw-bold">Fecha Vencimiento:</td>
                                        <td><?= date('d/m/Y', strtotime($factura['fecha_vencimiento'])) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td class="fw-bold">Estado:</td>
                                        <td>
                                            <span class="badge estado-<?= $factura['estado'] ?>">
                                                <?= strtoupper($factura['estado']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php if ($factura['metodo_pago']): ?>
                                    <tr>
                                        <td class="fw-bold">Método de Pago:</td>
                                        <td><?= ucfirst($factura['metodo_pago']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td class="fw-bold">Creada por:</td>
                                        <td><?= htmlspecialchars($factura['usuario_nombre']) ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Detalles de Productos/Servicios -->
                        <div class="mb-4">
                            <h5 class="text-primary border-bottom pb-2">
                                Detalle de Productos y Servicios
                            </h5>
                            <div class="table-responsive">
                                <table class="table table-striped table-items">
                                    <thead>
                                        <tr>
                                            <th width="10%">Ítem</th>
                                            <th width="45%">Descripción</th>
                                            <th width="10%" class="text-center">Cantidad</th>
                                            <th width="15%" class="text-end">Precio Unit.</th>
                                            <th width="20%" class="text-end">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $item_num = 1;
                                        foreach ($detalles as $detalle): 
                                        ?>
                                            <tr>
                                                <td class="text-center"><?= $item_num ?></td>
                                                <td>
                                                    <?php
                                                    $descripcion = $detalle['descripcion'];
                                                    if (empty($descripcion)) {
                                                        if ($detalle['repuesto_nombre']) {
                                                            $descripcion = $detalle['repuesto_nombre'];
                                                        } elseif ($detalle['informe_titulo']) {
                                                            $descripcion = $detalle['informe_titulo'];
                                                        } else {
                                                            $descripcion = 'Servicio de aire acondicionado';
                                                        }
                                                    }
                                                    ?>
                                                    <strong><?= htmlspecialchars($descripcion) ?></strong>
                                                    
                                                    <?php if ($detalle['repuesto_codigo']): ?>
                                                        <br><small class="text-muted">Código: <?= $detalle['repuesto_codigo'] ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center"><?= number_format($detalle['cantidad'] ?: 1, 0) ?></td>
                                                <td class="text-end">$<?= number_format($detalle['precio_unitario'] ?: 0, 2) ?></td>
                                                <td class="text-end">$<?= number_format($detalle['subtotal'] ?: 0, 2) ?></td>
                                            </tr>
                                        <?php 
                                        $item_num++;
                                        endforeach; 
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Observaciones y Totales -->
                        <div class="row">
                            <!-- Observaciones -->
                            <div class="col-md-6">
                                <?php if ($factura['observaciones']): ?>
                                    <h5 class="text-primary border-bottom pb-2">
                                        Observaciones
                                    </h5>
                                    <div class="bg-light p-3 rounded">
                                        <?= nl2br(htmlspecialchars($factura['observaciones'])) ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Términos y Condiciones -->
                                <div class="mt-4">
                                    <h6 class="text-primary">Términos y Condiciones:</h6>
                                    <ul class="small text-muted">
                                        <li>Pago a 30 días desde la fecha de emisión</li>
                                        <li>Después del vencimiento se cobrará mora del 2% mensual</li>
                                        <li>Los precios incluyen ITBMS del 7%</li>
                                        <li>Garantía de 90 días en mano de obra</li>
                                        <li>Repuestos con garantía del fabricante</li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Resumen de Totales -->
                            <div class="col-md-6">
                                <div class="totales-box">
                                    <h5 class="text-primary mb-3">
                                        Resumen de Totales
                                    </h5>
                                    
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td class="fw-bold">Subtotal:</td>
                                            <td class="text-end">$<?= number_format($factura['subtotal'] ?: 0, 2) ?></td>
                                        </tr>
                                        
                                        <?php if (($factura['descuento'] ?: 0) > 0): ?>
                                        <tr>
                                            <td class="fw-bold text-danger">Descuento:</td>
                                            <td class="text-end text-danger">-$<?= number_format($factura['descuento'], 2) ?></td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Subtotal con Descuento:</td>
                                            <td class="text-end">$<?= number_format(($factura['subtotal'] ?: 0) - ($factura['descuento'] ?: 0), 2) ?></td>
                                        </tr>
                                        <?php endif; ?>
                                        
                                        <tr>
                                            <td class="fw-bold">ITBMS (7%):</td>
                                            <td class="text-end">$<?= number_format($factura['impuesto'] ?: 0, 2) ?></td>
                                        </tr>
                                        
                                        <tr class="border-top border-2 border-primary">
                                            <td class="fw-bold fs-5 text-primary">TOTAL A PAGAR:</td>
                                            <td class="text-end fw-bold fs-4 text-success">$<?= number_format($factura['total'] ?: 0, 2) ?></td>
                                        </tr>
                                    </table>

                                    <?php if ($factura['estado'] == 'pendiente'): ?>
                                        <div class="alert alert-warning mt-3 mb-0">
                                            <strong>PENDIENTE DE PAGO</strong>
                                        </div>
                                    <?php elseif ($factura['estado'] == 'pagada'): ?>
                                        <div class="alert alert-success mt-3 mb-0">
                                            <strong>PAGADA</strong>
                                        </div>
                                    <?php elseif ($factura['estado'] == 'anulada'): ?>
                                        <div class="alert alert-secondary mt-3 mb-0">
                                            <strong>ANULADA</strong>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Información de Contacto -->
                        <div class="row mt-5">
                            <div class="col-12">
                                <hr class="border-2 border-primary">
                                <div class="text-center">
                                    <h6 class="text-primary mb-2">SERVIPROCA - Servicios Profesionales de Aire Acondicionado</h6>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <small>Tel: +507 6123-4567</small>
                                        </div>
                                        <div class="col-md-3">
                                            <small>info@serviproca.com</small>
                                        </div>
                                        <div class="col-md-3">
                                            <small>www.serviproca.com</small>
                                        </div>
                                        <div class="col-md-3">
                                            <small>Ciudad de Panamá, Panamá</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Botones de Acción (solo en vista web) -->
    <?php if (!$download): ?>
    <div class="container-fluid no-print mt-4">
        <div class="row justify-content-center">
            <div class="col-12 text-center">
                <button class="btn btn-primary btn-lg me-3" onclick="window.print()">
                    Imprimir
                </button>
                <a href="generar_pdf_factura.php?id=<?= $factura_id ?>&download=1" class="btn btn-success btn-lg me-3">
                    Descargar
                </a>
                <button class="btn btn-secondary btn-lg" onclick="window.close()">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($download): ?>
    <script>
        // Auto-imprimir cuando se abre para descarga
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 1000);
        }
    </script>
    <?php endif; ?>
</body>
</html>