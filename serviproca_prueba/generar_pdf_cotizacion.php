<?php
require_once 'config.php';
requireLogin();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: cotizaciones.php?error=ID de cotización no especificado');
    exit;
}

$cotizacion_id = (int)$_GET['id'];
$descargar = isset($_GET['download']) && $_GET['download'] == 1;

try {
    $pdo = conectarDB();
    
    // Obtener información de la cotización con datos del cliente
    $sql = "SELECT c.*, cl.nombre as cliente_nombre, cl.direccion as cliente_direccion,
            cl.telefono as cliente_telefono, cl.email as cliente_email, cl.cedula_ruc,
            u.nombre as usuario_nombre
            FROM cotizaciones c 
            LEFT JOIN clientes cl ON c.cliente_id = cl.id 
            LEFT JOIN usuarios u ON c.usuario_id = u.id
            WHERE c.id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cotizacion_id]);
    $cotizacion = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cotizacion) {
        header('Location: cotizaciones.php?error=Cotización no encontrada');
        exit;
    }
    
    // Obtener items de la cotización
    $stmt = $pdo->prepare("SELECT * FROM detalle_cotizaciones WHERE cotizacion_id = ? ORDER BY id");
    $stmt->execute([$cotizacion_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    header('Location: cotizaciones.php?error=' . urlencode($e->getMessage()));
    exit;
}

// Si es descarga, configurar headers
if ($descargar) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $cotizacion['numero_cotizacion'] . '.pdf"');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cotización <?= htmlspecialchars($cotizacion['numero_cotizacion']) ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
            .container { max-width: 100%; }
        }
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
        }
        .pdf-container {
            background-color: white;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            margin: 20px auto;
            padding: 40px;
        }
        .header-section {
            border-bottom: 3px solid #007bff;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .logo-section {
            text-align: center;
            margin-bottom: 20px;
        }
        .empresa-info {
            text-align: center;
            margin-bottom: 20px;
        }
        .cotizacion-numero {
            background-color: #007bff;
            color: white;
            padding: 10px;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 20px;
        }
        .tabla-items {
            margin-top: 30px;
            margin-bottom: 30px;
        }
        .tabla-items th {
            background-color: #f8f9fa;
            border-top: 2px solid #007bff;
        }
        .totales-section {
            margin-top: 40px;
            border-top: 2px solid #dee2e6;
            padding-top: 20px;
        }
        .firma-section {
            margin-top: 80px;
            display: flex;
            justify-content: space-between;
        }
        .firma-box {
            width: 45%;
            text-align: center;
            border-top: 2px solid #333;
            padding-top: 10px;
        }
        .estado-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 14px;
        }
        .estado-pendiente { background-color: #ffc107; color: #333; }
        .estado-aprobada { background-color: #28a745; color: white; }
        .estado-rechazada { background-color: #dc3545; color: white; }
        .estado-vencida { background-color: #6c757d; color: white; }
        .terminos-section {
            margin-top: 40px;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 5px;
            font-size: 12px;
        }
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            color: rgba(0,0,0,0.05);
            z-index: -1;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Botones de acción (no se imprimen) -->
    <div class="container-fluid no-print bg-dark text-white p-3 mb-4">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5><i class="fas fa-file-pdf"></i> Vista Previa de Cotización PDF</h5>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-warning me-2" onclick="window.print()">
                    <i class="fas fa-print"></i> Imprimir/Guardar PDF
                </button>
                <a href="index.php" class="btn btn-outline-light me-1">
                    <i class="fas fa-home"></i> Inicio
                </a>
                <a href="clientes.php" class="btn btn-outline-light me-1">
                    <i class="fas fa-users"></i> Clientes
                </a>
                <a href="cotizaciones.php" class="btn btn-outline-light">
                    <i class="fas fa-file-invoice-dollar"></i> Cotizaciones
                </a>
            </div>
        </div>
    </div>

    <div class="container pdf-container">
        <!-- Marca de agua según estado -->
        <?php if ($cotizacion['estado'] == 'aprobada'): ?>
            <div class="watermark">APROBADA</div>
        <?php elseif ($cotizacion['estado'] == 'rechazada'): ?>
            <div class="watermark">RECHAZADA</div>
        <?php elseif ($cotizacion['estado'] == 'vencida'): ?>
            <div class="watermark">VENCIDA</div>
        <?php endif; ?>

        <!-- Encabezado -->
        <div class="header-section">
            <div class="row">
                <div class="col-md-6">
                    <div class="empresa-info text-start">
                        <h2 class="mb-0">
                            <i class="fas fa-snowflake text-primary"></i> <?= APP_NAME ?>
                        </h2>
                        <p class="mb-0">Servicios Profesionales de Aire Acondicionado</p>
                        <p class="mb-0">Tel: (507) 6349-6165 | Email: serviprocapanama@gmail.com</p>
                        <p class="mb-0">RUC: 123456-1-123456 DV 12</p>
                    </div>
                </div>
                <div class="col-md-6 text-end">
                    <h3 class="text-primary">COTIZACIÓN</h3>
                    <h4><?= htmlspecialchars($cotizacion['numero_cotizacion']) ?></h4>
                    <p class="mb-0"><strong>Fecha:</strong> <?= date('d/m/Y', strtotime($cotizacion['fecha_cotizacion'])) ?></p>
                    <p class="mb-0"><strong>Válida hasta:</strong> <?= date('d/m/Y', strtotime($cotizacion['fecha_vencimiento'])) ?></p>
                    <span class="estado-badge estado-<?= $cotizacion['estado'] ?>">
                        <?= strtoupper($cotizacion['estado']) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Información del Cliente -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-user"></i> Información del Cliente</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Cliente:</strong> <?= htmlspecialchars($cotizacion['cliente_nombre']) ?></p>
                                <p><strong>Teléfono:</strong> <?= htmlspecialchars($cotizacion['cliente_telefono']) ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Email:</strong> <?= htmlspecialchars($cotizacion['cliente_email']) ?></p>
                                <p><strong>Dirección:</strong> <?= htmlspecialchars($cotizacion['cliente_direccion']) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla de Items -->
        <div class="tabla-items">
            <h5 class="mb-3"><i class="fas fa-list"></i> Detalle de la Cotización</h5>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th width="50">#</th>
                        <th>Descripción</th>
                        <th width="100" class="text-center">Cantidad</th>
                        <th width="120" class="text-end">Precio Unit.</th>
                        <th width="120" class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $contador = 0;
                    foreach ($items as $item): 
                        $contador++;
                        $total_item = $item['cantidad'] * $item['precio_unitario'];
                    ?>
                        <tr>
                            <td class="text-center"><?= $contador ?></td>
                            <td>
                                <strong><?= htmlspecialchars($item['item']) ?></strong>
                                <?php if (!empty($item['descripcion'])): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($item['descripcion']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= $item['cantidad'] ?></td>
                            <td class="text-end">$<?= number_format($item['precio_unitario'], 2) ?></td>
                            <td class="text-end">$<?= number_format($total_item, 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Totales -->
        <div class="row totales-section">
            <div class="col-md-6">
                <?php if (!empty($cotizacion['notas'])): ?>
                    <div class="card">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-sticky-note"></i> Notas</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-0"><?= nl2br(htmlspecialchars($cotizacion['notas'])) ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <table class="table table-sm">
                    <tr>
                        <td class="text-end"><strong>Subtotal:</strong></td>
                        <td class="text-end" width="150">$<?= number_format($cotizacion['subtotal'], 2) ?></td>
                    </tr>
                    <?php if ($cotizacion['descuento'] > 0): ?>
                        <tr>
                            <td class="text-end"><strong>Descuento (<?= number_format($cotizacion['descuento'], 2) ?>%):</strong></td>
                            <td class="text-end">-$<?= number_format($cotizacion['subtotal'] * ($cotizacion['descuento'] / 100), 2) ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="text-end"><strong>ITBMS (7%):</strong></td>
                        <td class="text-end">$<?= number_format($cotizacion['itbms'], 2) ?></td>
                    </tr>
                    <tr class="table-primary">
                        <td class="text-end"><h5 class="mb-0"><strong>TOTAL:</strong></h5></td>
                        <td class="text-end"><h5 class="mb-0"><strong>$<?= number_format($cotizacion['total'], 2) ?></strong></h5></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Términos y Condiciones -->
        <div class="terminos-section">
            <h6><i class="fas fa-info-circle"></i> Términos y Condiciones</h6>
            <ol class="mb-0">
                <li>Esta cotización tiene una validez de <?= $cotizacion['validez_dias'] ?> días a partir de la fecha de emisión.</li>
                <li>Los precios incluyen ITBMS y están sujetos a cambios sin previo aviso.</li>
                <li>El tiempo de entrega será coordinado después de la aprobación de la cotización.</li>
                <li>Garantía de 1 año en equipos y 6 meses en mano de obra.</li>
                <li>Forma de pago: 50% al aprobar la cotización, 50% al finalizar el trabajo.</li>
                <li>No incluye trabajos adicionales no especificados en esta cotización.</li>
            </ol>
        </div>

        <!-- Firmas -->
        <div class="firma-section">
            <div class="firma-box">
                <p class="mb-0"><strong>Preparado por:</strong></p>
                <p class="mb-0"><?= htmlspecialchars($cotizacion['usuario_nombre']) ?></p>
                <p class="mb-0"><?= APP_NAME ?></p>
            </div>
            <div class="firma-box">
                <p class="mb-0"><strong>Aceptado por:</strong></p>
                <p class="mb-0">_____________________</p>
                <p class="mb-0">Cliente</p>
            </div>
        </div>

        <!-- Pie de página -->
        <div class="text-center mt-5 pt-3 border-top">
            <small class="text-muted">
                <?= APP_NAME ?> - Servicios Profesionales de Aire Acondicionado<br>
                Tel: (507) 123-4567 | Email: info@serviproca.com
            </small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>