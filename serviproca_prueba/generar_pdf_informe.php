<?php
require_once 'config.php';
requireLogin();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: informes.php?error=ID de informe no especificado');
    exit;
}

$informe_id = (int)$_GET['id'];

try {
    $pdo = conectarDB();
    
    // Obtener información del informe con datos del cliente
    $sql = "SELECT i.*, c.nombre as cliente_nombre, c.telefono as cliente_telefono, 
                   c.email as cliente_email, c.direccion as cliente_direccion,
                   u.nombre as usuario_nombre,
                   m.nombre as marca_aire, cap.capacidad as capacidad_aire, 
                   modelo.nombre as modelo_aire, modelo.tipo as tipo_aire
            FROM informes i 
            LEFT JOIN clientes c ON i.cliente_id = c.id 
            LEFT JOIN usuarios u ON i.usuario_id = u.id
            LEFT JOIN marcas_aires m ON i.marca_aire_id = m.id
            LEFT JOIN capacidades_aires cap ON i.capacidad_aire_id = cap.id
            LEFT JOIN modelos_aires modelo ON i.modelo_aire_id = modelo.id
            WHERE i.id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$informe_id]);
    $informe = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$informe) {
        header('Location: informes.php?error=Informe no encontrado');
        exit;
    }
    
    // Obtener aires adicionales
    $aires_adicionales = [];
    try {
        $sql_aires = "SELECT da.*, m.nombre as marca_nombre, c.capacidad, mo.nombre as modelo_nombre, mo.tipo
                      FROM detalle_aires_informe da
                      LEFT JOIN marcas_aires m ON da.marca_aire_id = m.id
                      LEFT JOIN capacidades_aires c ON da.capacidad_aire_id = c.id
                      LEFT JOIN modelos_aires mo ON da.modelo_aire_id = mo.id
                      WHERE da.informe_id = ?
                      ORDER BY da.id";
        $stmt_aires = $pdo->prepare($sql_aires);
        $stmt_aires->execute([$informe_id]);
        $aires_adicionales = $stmt_aires->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Tabla no existe o error, continuar sin aires adicionales
        $aires_adicionales = [];
    }
    
    // Obtener imágenes del informe
    $imagenes = [];
    try {
        $sql_imagenes = "SELECT * FROM imagenes_informe WHERE informe_id = ? ORDER BY orden_imagen";
        $stmt_imagenes = $pdo->prepare($sql_imagenes);
        $stmt_imagenes->execute([$informe_id]);
        $imagenes = $stmt_imagenes->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Tabla no existe o error, continuar sin imágenes
        $imagenes = [];
    }
    
} catch (Exception $e) {
    header('Location: informes.php?error=' . urlencode('Error al obtener datos: ' . $e->getMessage()));
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informe #<?= str_pad($informe['id'], 6, '0', STR_PAD_LEFT) ?> - SERVIPROCA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { -webkit-print-color-adjust: exact; }
        }
        
        /* Paleta de colores profesional */
        :root {
            --azul-principal: #1e3a8a;      /* Azul oscuro */
            --azul-secundario: #3b82f6;     /* Azul medio */
            --azul-claro: #dbeafe;          /* Azul muy claro */
            --gris-oscuro: #374151;         /* Gris oscuro */
            --gris-medio: #6b7280;          /* Gris medio */
            --gris-claro: #f3f4f6;          /* Gris claro */
            --negro: #111827;               /* Negro suave */
            --blanco: #ffffff;              /* Blanco */
        }
        
        .logo-empresa { max-height: 60px; }
        
        .informe-header { 
            background: linear-gradient(135deg, var(--azul-principal) 0%, var(--azul-secundario) 100%); 
            color: var(--blanco);
        }
        
        .seccion-titulo { 
            border-left: 4px solid var(--azul-secundario);
            background-color: var(--gris-oscuro);
            color: var(--blanco);
        }
        
        .cliente-section { 
            background-color: var(--azul-principal);
            color: var(--blanco);
        }
        
        .aires-section { 
            background-color: var(--azul-secundario);
            color: var(--blanco);
        }
        
        .trabajo-section { 
            background-color: var(--gris-oscuro);
            color: var(--blanco);
        }
        
        .recursos-section { 
            background-color: var(--gris-medio);
            color: var(--blanco);
        }
        
        .observaciones-section { 
            background-color: #4b5563;
            color: var(--blanco);
        }
        
        .garantia-section { 
            background: linear-gradient(135deg, var(--azul-principal) 0%, var(--azul-secundario) 100%);
            color: var(--blanco);
        }
        
        .imagenes-section { 
            background-color: var(--negro);
            color: var(--blanco);
        }
        
        .pago-section-pagado { 
            background-color: var(--gris-oscuro);
            color: var(--blanco);
        }
        
        .pago-section-pendiente { 
            background-color: var(--gris-medio);
            color: var(--blanco);
        }
        
        .tecnico-section { 
            background-color: var(--negro);
            color: var(--blanco);
        }
        
        .aire-item {
            background-color: var(--azul-claro);
            border-left: 4px solid var(--azul-secundario);
            color: var(--negro);
        }
        
        .aire-adicional {
            background-color: var(--gris-claro);
            border-left: 4px solid var(--gris-medio);
            color: var(--negro);
        }
        
        .badge-estado-finalizado {
            background-color: var(--gris-oscuro);
            color: var(--blanco);
        }
        
        .badge-estado-borrador {
            background-color: var(--gris-medio);
            color: var(--blanco);
        }
        
        .badge-estado-enviado {
            background-color: var(--azul-secundario);
            color: var(--blanco);
        }
        
        .badge-pago-pagado {
            background-color: var(--gris-oscuro);
            color: var(--blanco);
        }
        
        .badge-pago-pendiente {
            background-color: var(--gris-medio);
            color: var(--blanco);
        }
        
        .contenido-garantia {
            background-color: var(--azul-claro);
            border-left: 4px solid var(--azul-principal);
            color: var(--negro);
            font-weight: 600;
        }
    </style>
</head>
<body>

<!-- Botones de acción (no se imprimen) -->
<div class="container-fluid no-print" style="background-color: var(--negro); color: var(--blanco); padding: 1rem; margin-bottom: 2rem;">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h5><i class="fas fa-file-pdf"></i> Vista Previa del Informe PDF</h5>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-outline-light me-2" onclick="window.print()">
                <i class="fas fa-print"></i> Imprimir/Guardar PDF
            </button>
            <a href="index.php" class="btn btn-outline-light me-1">
                <i class="fas fa-home"></i> Inicio
            </a>
            <a href="clientes.php" class="btn btn-outline-light me-1">
                <i class="fas fa-users"></i> Clientes
            </a>
            <a href="informes.php" class="btn btn-outline-light">
                <i class="fas fa-file-alt"></i> Informes
            </a>
        </div>
    </div>
</div>

<div class="container">
    <!-- Encabezado de la empresa -->
    <div class="row mb-4">
        <div class="col-12 text-center informe-header p-4 rounded">
            <h2 class="mb-1">SERVIPROCA</h2>
            <p class="mb-1">Servicios Profesionales de Aire Acondicionado</p>
            <small>Tel: (507) 6349-6165 | Email: serviprocapanama@gmail.com</small>
        </div>
    </div>

    <!-- Información del informe -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h3 style="color: var(--azul-principal);"><?= htmlspecialchars($informe['titulo']) ?></h3>
            <h5 style="color: var(--gris-medio);"><?= ucfirst($informe['tipo_informe']) ?></h5>
        </div>
        <div class="col-md-4 text-end">
            <div class="border p-3 rounded" style="background-color: var(--gris-claro);">
                <strong>Informe #<?= str_pad($informe['id'], 6, '0', STR_PAD_LEFT) ?></strong><br>
                <small style="color: var(--gris-medio);">Fecha: <?= date('d/m/Y', strtotime($informe['fecha_informe'])) ?></small><br>
                <?php if ($informe['duracion_trabajo']): ?>
                    <small style="color: var(--gris-medio);">Duración: <?= htmlspecialchars($informe['duracion_trabajo']) ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Información del cliente -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header seccion-titulo cliente-section">
                    <h6 class="mb-0"><i class="fas fa-user"></i> Información del Cliente</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Cliente:</strong> <?= htmlspecialchars($informe['cliente_nombre']) ?><br>
                            <?php if ($informe['cliente_telefono']): ?>
                                <strong>Teléfono:</strong> <?= htmlspecialchars($informe['cliente_telefono']) ?><br>
                            <?php endif; ?>
                            <?php if ($informe['cliente_email']): ?>
                                <strong>Email:</strong> <?= htmlspecialchars($informe['cliente_email']) ?><br>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <?php if ($informe['cliente_direccion']): ?>
                                <strong>Dirección:</strong> <?= htmlspecialchars($informe['cliente_direccion']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Aires acondicionados trabajados -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header seccion-titulo aires-section">
                    <h6 class="mb-0"><i class="fas fa-snowflake"></i> Aires Acondicionados Trabajados</h6>
                </div>
                <div class="card-body">
                    <!-- Aire principal -->
                    <?php if ($informe['marca_aire'] || $informe['capacidad_aire'] || $informe['modelo_aire']): ?>
                        <div class="mb-3 p-3 aire-item rounded">
                            <h6 class="mb-2" style="color: var(--azul-principal);">
                                <i class="fas fa-snowflake"></i> Aire Acondicionado #1
                            </h6>
                            <div class="row">
                                <?php if ($informe['marca_aire']): ?>
                                    <div class="col-md-4">
                                        <strong>Marca:</strong> <?= htmlspecialchars($informe['marca_aire']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($informe['capacidad_aire']): ?>
                                    <div class="col-md-4">
                                        <strong>Capacidad:</strong> <?= htmlspecialchars($informe['capacidad_aire']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($informe['modelo_aire']): ?>
                                    <div class="col-md-4">
                                        <strong>Modelo:</strong> <?= htmlspecialchars($informe['modelo_aire']) ?> (<?= htmlspecialchars($informe['tipo_aire']) ?>)
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Aires adicionales -->
                    <?php foreach ($aires_adicionales as $index => $aire): ?>
                        <div class="mb-3 p-3 aire-adicional rounded">
                            <h6 class="mb-2" style="color: var(--gris-oscuro);">
                                <i class="fas fa-snowflake"></i> Aire Acondicionado #<?= $index + 2 ?>
                                <?php if ($aire['ubicacion']): ?>
                                    - <?= htmlspecialchars($aire['ubicacion']) ?>
                                <?php endif; ?>
                            </h6>
                            <div class="row">
                                <?php if ($aire['marca_nombre']): ?>
                                    <div class="col-md-4">
                                        <strong>Marca:</strong> <?= htmlspecialchars($aire['marca_nombre']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($aire['capacidad']): ?>
                                    <div class="col-md-4">
                                        <strong>Capacidad:</strong> <?= htmlspecialchars($aire['capacidad']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($aire['modelo_nombre']): ?>
                                    <div class="col-md-4">
                                        <strong>Modelo:</strong> <?= htmlspecialchars($aire['modelo_nombre']) ?>
                                        <?php if ($aire['tipo']): ?>
                                            (<?= htmlspecialchars($aire['tipo']) ?>)
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if ($aire['observaciones']): ?>
                                <div class="mt-2">
                                    <strong>Observaciones:</strong> <?= htmlspecialchars($aire['observaciones']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Descripción del trabajo -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header seccion-titulo trabajo-section">
                    <h6 class="mb-0"><i class="fas fa-clipboard-list"></i> Descripción del Trabajo Realizado</h6>
                </div>
                <div class="card-body">
                    <p class="mb-0"><?= nl2br(htmlspecialchars($informe['descripcion'])) ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recursos utilizados -->
    <?php if ($informe['recursos_necesarios']): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header seccion-titulo recursos-section">
                        <h6 class="mb-0"><i class="fas fa-tools"></i> Recursos Utilizados</h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0"><?= nl2br(htmlspecialchars($informe['recursos_necesarios'])) ?></p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Observaciones -->
    <?php if ($informe['observaciones']): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header seccion-titulo observaciones-section">
                        <h6 class="mb-0"><i class="fas fa-sticky-note"></i> Observaciones</h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0"><?= nl2br(htmlspecialchars($informe['observaciones'])) ?></p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Garantía del trabajo -->
    <?php if (!empty(trim($informe['garantia']))): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header garantia-section">
                        <h6 class="mb-0"><i class="fas fa-shield-alt"></i> Garantía del Trabajo</h6>
                    </div>
                    <div class="card-body" style="background-color: var(--gris-claro);">
                        <div class="contenido-garantia p-3 rounded">
                            <?= nl2br(htmlspecialchars($informe['garantia'])) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Imágenes del trabajo realizado -->
    <?php if (!empty($imagenes)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header seccion-titulo imagenes-section">
                        <h6 class="mb-0"><i class="fas fa-camera"></i> Imágenes del Trabajo Realizado</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($imagenes as $imagen): ?>
                                <?php 
                                $ruta_imagen = "uploads/informes/{$informe_id}/{$imagen['nombre_archivo']}";
                                if (file_exists($ruta_imagen)): 
                                ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="text-center">
                                            <img src="<?= $ruta_imagen ?>" alt="Imagen del trabajo" 
                                                 class="img-fluid rounded shadow" style="max-height: 200px; border: 2px solid var(--gris-medio);">
                                            <?php if ($imagen['descripcion']): ?>
                                                <p class="small mt-2 mb-0" style="color: var(--gris-medio);"><?= htmlspecialchars($imagen['descripcion']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Estado de pago -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header seccion-titulo <?= $informe['estado_pago'] === 'pagado' ? 'pago-section-pagado' : 'pago-section-pendiente' ?>">
                    <h6 class="mb-0"><i class="fas fa-dollar-sign"></i> Estado de Pago</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Estado:</strong> 
                            <span class="badge <?= $informe['estado_pago'] === 'pagado' ? 'badge-pago-pagado' : 'badge-pago-pendiente' ?> fs-6">
                                <?= ucfirst($informe['estado_pago']) ?>
                            </span>
                        </div>
                        <div class="col-md-6">
                            <?php if ($informe['estado_pago'] === 'pagado'): ?>
                                <?php if ($informe['tipo_pago']): ?>
                                    <strong>Tipo de Pago:</strong> <?= ucfirst($informe['tipo_pago']) ?><br>
                                <?php endif; ?>
                                <?php if ($informe['fecha_pago']): ?>
                                    <strong>Fecha de Pago:</strong> <?= date('d/m/Y', strtotime($informe['fecha_pago'])) ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if ($informe['monto_pendiente']): ?>
                                    <strong>Monto Pendiente:</strong> $<?= number_format($informe['monto_pendiente'], 2) ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($informe['notas_pago']): ?>
                        <div class="mt-2">
                            <strong>Notas:</strong> <?= htmlspecialchars($informe['notas_pago']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Información del técnico -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header seccion-titulo tecnico-section">
                    <h6 class="mb-0"><i class="fas fa-user-cog"></i> Información del Técnico</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <strong>Técnico:</strong> <?= htmlspecialchars($informe['usuario_nombre']) ?>
                        </div>
                        <div class="col-md-4">
                            <strong>Fecha del Informe:</strong> <?= date('d/m/Y', strtotime($informe['fecha_informe'])) ?>
                        </div>
                        <div class="col-md-4">
                            <strong>Estado del Trabajo:</strong> 
                            <span class="badge <?= $informe['estado'] === 'finalizado' ? 'badge-estado-finalizado' : ($informe['estado'] === 'borrador' ? 'badge-estado-borrador' : 'badge-estado-enviado') ?>">
                                <?= ucfirst($informe['estado']) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Firmas -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="text-center">
                <div class="border-top border-2 pt-2 mt-5" style="border-color: var(--gris-oscuro) !important;">
                    <strong>Firma del Técnico</strong><br>
                    <?= htmlspecialchars($informe['usuario_nombre']) ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="text-center">
                <div class="border-top border-2 pt-2 mt-5" style="border-color: var(--gris-oscuro) !important;">
                    <strong>Firma del Cliente</strong><br>
                    <?= htmlspecialchars($informe['cliente_nombre']) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Pie de página -->
    <div class="row">
        <div class="col-12 text-center" style="color: var(--gris-medio);">
            <hr style="border-color: var(--gris-medio);">
            <small>
                SERVIPROCA - Servicios Profesionales de Aire Acondicionado<br>
                Tel: (507) 123-4567 | Email: info@serviproca.com
            </small>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>