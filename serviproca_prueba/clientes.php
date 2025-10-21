<?php
require_once 'config.php';
requireLogin();

// Procesar edición
if (isset($_POST['editar_cliente'])) {
    try {
        $pdo = conectarDB();
        $stmt = $pdo->prepare("UPDATE clientes SET nombre = ?, telefono = ?, email = ?, direccion = ?, ciudad = ?, cedula_ruc = ?, tipo_cliente = ?, notas = ?, latitud = ?, longitud = ? WHERE id = ?");
        $stmt->execute([
            $_POST['nombre'],
            $_POST['telefono'],
            $_POST['email'],
            $_POST['direccion'],
            $_POST['ciudad'],
            $_POST['cedula_ruc'],
            $_POST['tipo_cliente'],
            $_POST['notas'],
            $_POST['latitud'] ?? null,
            $_POST['longitud'] ?? null,
            $_POST['cliente_id']
        ]);
        $mensaje = "Cliente actualizado exitosamente";
    } catch (Exception $e) {
        $error = "Error al actualizar cliente: " . $e->getMessage();
    }
}

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    try {
        $pdo = conectarDB();
        $stmt = $pdo->prepare("DELETE FROM clientes WHERE id = ?");
        $stmt->execute([$_GET['eliminar']]);
        $mensaje = "Cliente eliminado exitosamente";
    } catch (Exception $e) {
        $error = "Error al eliminar cliente: " . $e->getMessage();
    }
}

// Procesar nuevo cliente
if (isset($_POST['agregar_cliente'])) {
    try {
        $pdo = conectarDB();
        $stmt = $pdo->prepare("INSERT INTO clientes (nombre, telefono, email, direccion, ciudad, cedula_ruc, tipo_cliente, notas, latitud, longitud) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['nombre'],
            $_POST['telefono'],
            $_POST['email'],
            $_POST['direccion'],
            $_POST['ciudad'],
            $_POST['cedula_ruc'],
            $_POST['tipo_cliente'],
            $_POST['notas'],
            $_POST['latitud'] ?? null,
            $_POST['longitud'] ?? null
        ]);
        $mensaje = "Cliente agregado exitosamente";
    } catch (Exception $e) {
        $error = "Error al agregar cliente: " . $e->getMessage();
    }
}

// Obtener clientes
try {
    $pdo = conectarDB();
    $busqueda = $_GET['buscar'] ?? '';
    
    $sql = "SELECT c.*, COUNT(DISTINCT cot.id) as total_cotizaciones, COUNT(DISTINCT inf.id) as total_informes 
            FROM clientes c 
            LEFT JOIN cotizaciones cot ON c.id = cot.cliente_id 
            LEFT JOIN informes inf ON c.id = inf.cliente_id";
    
    $params = [];
    if ($busqueda) {
        $sql .= " WHERE c.nombre LIKE ? OR c.telefono LIKE ? OR c.email LIKE ?";
        $termino = "%$busqueda%";
        $params = [$termino, $termino, $termino];
    }
    
    $sql .= " GROUP BY c.id ORDER BY c.nombre ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $clientes = [];
    $error = "Error al cargar clientes: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes - SERVIPROCA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .cliente-card {
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .cliente-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .badge-tipo {
            font-size: 0.75em;
        }
        .stats-badge {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
        }
        .ubicacion-section {
            background: linear-gradient(135deg, #28a745, #20c997);
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
        }
        .gps-button {
            background: linear-gradient(135deg, #17a2b8, #138496);
            border: none;
            transition: all 0.3s ease;
        }
        .gps-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(23, 162, 184, 0.4);
        }
        .location-status {
            font-size: 0.9em;
            padding: 8px 12px;
            border-radius: 20px;
            margin-top: 10px;
        }
        .coords-display {
            font-family: 'Courier New', monospace;
            font-size: 0.8em;
            color: #6c757d;
            margin-top: 5px;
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
                        <a class="nav-link active" href="clientes.php"><i class="fas fa-users"></i> Clientes</a>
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
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h2><i class="fas fa-users text-primary"></i> Gestión de Clientes</h2>
                <p class="text-muted">Administra tu cartera de clientes de aire acondicionado</p>
            </div>
            <div class="col-md-4 text-end">
                <span class="badge bg-info fs-6">
                    <i class="fas fa-users"></i> <?= count($clientes) ?> clientes registrados
                </span>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if (isset($mensaje)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($mensaje) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Controles -->
        <div class="row mb-4">
            <div class="col-md-8">
                <form method="GET" class="d-flex">
                    <input type="text" class="form-control me-2" name="buscar" 
                           placeholder="Buscar cliente..." value="<?= htmlspecialchars($busqueda) ?>">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                </form>
            </div>
            <div class="col-md-4 text-end">
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalAgregarCliente">
                    <i class="fas fa-plus"></i> Agregar Cliente
                </button>
            </div>
        </div>

        <!-- Lista de Clientes -->
        <div class="row">
            <?php if (count($clientes) > 0): ?>
                <?php foreach ($clientes as $cliente): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="card cliente-card h-100">
                            <div class="card-header bg-primary text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">
                                        <i class="fas fa-user"></i> 
                                        <?= htmlspecialchars($cliente['nombre']) ?>
                                    </h6>
                                    <span class="badge badge-tipo bg-light text-dark">
                                        <?= ucfirst($cliente['tipo_cliente']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <small class="text-muted"><i class="fas fa-phone"></i> Teléfono</small>
                                    <div><?= htmlspecialchars($cliente['telefono']) ?></div>
                                </div>
                                
                                <?php if ($cliente['email']): ?>
                                <div class="mb-3">
                                    <small class="text-muted"><i class="fas fa-envelope"></i> Email</small>
                                    <div class="text-truncate"><?= htmlspecialchars($cliente['email']) ?></div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($cliente['direccion']): ?>
                                <div class="mb-3">
                                    <small class="text-muted"><i class="fas fa-map-marker-alt"></i> Dirección</small>
                                    <div class="text-truncate"><?= htmlspecialchars($cliente['direccion']) ?></div>
                                    
                                    <!-- Botones de navegación GPS -->
                                    <?php if ($cliente['latitud'] && $cliente['longitud']): ?>
                                        <div class="mt-2">
                                            <div class="d-flex gap-2">
                                                <button class="btn btn-sm btn-info" onclick="abrirGoogleMaps(<?= $cliente['latitud'] ?>, <?= $cliente['longitud'] ?>)" title="Abrir en Google Maps">
                                                    <i class="fab fa-google"></i> Maps
                                                </button>
                                                <button class="btn btn-sm btn-success" onclick="abrirWaze(<?= $cliente['latitud'] ?>, <?= $cliente['longitud'] ?>)" title="Abrir en Waze">
                                                    <i class="fas fa-route"></i> Waze
                                                </button>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-map-pin"></i> GPS
                                                </span>
                                            </div>
                                            <div class="coords-display">
                                                📍 <?= number_format($cliente['latitud'], 6) ?>, <?= number_format($cliente['longitud'], 6) ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="mt-2">
                                            <span class="badge bg-warning text-dark">
                                                <i class="fas fa-exclamation-triangle"></i> Sin ubicación GPS
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                
                                <div class="row text-center">
                                    <div class="col-6">
                                        <span class="stats-badge">
                                            <i class="fas fa-file-contract"></i> 
                                            <?= $cliente['total_cotizaciones'] ?> Cotizaciones
                                        </span>
                                    </div>
                                    <div class="col-6">
                                        <span class="stats-badge">
                                            <i class="fas fa-clipboard-list"></i> 
                                            <?= $cliente['total_informes'] ?> Informes
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <a href="informes_cliente.php?cliente_id=<?= $cliente['id'] ?>" 
                                           class="btn btn-outline-info btn-sm w-100">
                                            <i class="fas fa-list"></i> Ver Informes
                                        </a>
                                    </div>
                                    <div class="col-md-6">
                                        <a href="cotizaciones_cliente.php?cliente_id=<?= $cliente['id'] ?>" 
                                           class="btn btn-outline-success btn-sm w-100">
                                            <i class="fas fa-calculator"></i> Ver Cotizaciones
                                        </a>
                                    </div>
                                    <div class="col-md-6">
                                        <button class="btn btn-outline-warning btn-sm w-100" 
                                                onclick="editarCliente(<?= htmlspecialchars(json_encode($cliente)) ?>)">
                                            <i class="fas fa-edit"></i> Editar
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <button class="btn btn-outline-danger btn-sm w-100" 
                                                onclick="confirmarEliminar(<?= $cliente['id'] ?>, '<?= htmlspecialchars($cliente['nombre']) ?>')">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-users fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No hay clientes registrados</h4>
                        <p class="text-muted">Comienza agregando tu primer cliente</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAgregarCliente">
                            <i class="fas fa-plus"></i> Agregar Primer Cliente
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Agregar Cliente -->
    <div class="modal fade" id="modalAgregarCliente" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="formAgregarCliente">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title"><i class="fas fa-user-plus"></i> Agregar Nuevo Cliente</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre Completo *</label>
                                <input type="text" class="form-control" name="nombre" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Teléfono *</label>
                                <input type="text" class="form-control" name="telefono" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ciudad</label>
                                <input type="text" class="form-control" name="ciudad">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Cédula/RUC</label>
                                <input type="text" class="form-control" name="cedula_ruc">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tipo de Cliente</label>
                                <select class="form-select" name="tipo_cliente">
                                    <option value="persona">Persona</option>
                                    <option value="empresa">Empresa</option>
                                </select>
                            </div>
                            
                            <!-- Sección de dirección y ubicación GPS -->
                            <div class="col-12 mb-3">
                                <label class="form-label">Dirección</label>
                                <textarea class="form-control" name="direccion" id="direccion_agregar" rows="2" placeholder="Dirección completa del cliente..."></textarea>
                            </div>
                            
                            <!-- Sección de ubicación GPS -->
                            <div class="col-12">
                                <div class="ubicacion-section text-white">
                                    <h6 class="mb-3">
                                        <i class="fas fa-map-marker-alt"></i> Ubicación GPS del Cliente
                                    </h6>
                                    <p class="small mb-3">
                                        Guarda la ubicación exacta para navegar fácilmente a la casa del cliente
                                    </p>
                                    
                                    <div class="d-flex gap-2 mb-3">
                                        <button type="button" class="btn gps-button text-white" onclick="obtenerUbicacion('agregar')">
                                            <i class="fas fa-crosshairs"></i> Obtener Mi Ubicación Actual
                                        </button>
                                        <button type="button" class="btn btn-outline-light" onclick="limpiarUbicacion('agregar')">
                                            <i class="fas fa-trash"></i> Limpiar
                                        </button>
                                    </div>
                                    
                                    <div id="status_agregar" class="location-status bg-white text-dark">
                                        <i class="fas fa-info-circle"></i> Haz clic en "Obtener Mi Ubicación" para guardar las coordenadas GPS
                                    </div>
                                    
                                    <!-- Campos ocultos para coordenadas -->
                                    <input type="hidden" name="latitud" id="latitud_agregar">
                                    <input type="hidden" name="longitud" id="longitud_agregar">
                                </div>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label">Notas</label>
                                <textarea class="form-control" name="notas" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="agregar_cliente" class="btn btn-success">
                            <i class="fas fa-save"></i> Guardar Cliente
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Editar Cliente -->
    <div class="modal fade" id="modalEditarCliente" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="formEditarCliente">
                    <input type="hidden" name="cliente_id" id="edit_cliente_id">
                    <div class="modal-header bg-warning text-dark">
                        <h5 class="modal-title"><i class="fas fa-user-edit"></i> Editar Cliente</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre Completo *</label>
                                <input type="text" class="form-control" name="nombre" id="edit_nombre" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Teléfono *</label>
                                <input type="text" class="form-control" name="telefono" id="edit_telefono" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" id="edit_email">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ciudad</label>
                                <input type="text" class="form-control" name="ciudad" id="edit_ciudad">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Cédula/RUC</label>
                                <input type="text" class="form-control" name="cedula_ruc" id="edit_cedula_ruc">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tipo de Cliente</label>
                                <select class="form-select" name="tipo_cliente" id="edit_tipo_cliente">
                                    <option value="persona">Persona</option>
                                    <option value="empresa">Empresa</option>
                                </select>
                            </div>
                            
                            <!-- Sección de dirección y ubicación GPS -->
                            <div class="col-12 mb-3">
                                <label class="form-label">Dirección</label>
                                <textarea class="form-control" name="direccion" id="edit_direccion" rows="2"></textarea>
                            </div>
                            
                            <!-- Sección de ubicación GPS -->
                            <div class="col-12">
                                <div class="ubicacion-section text-white">
                                    <h6 class="mb-3">
                                        <i class="fas fa-map-marker-alt"></i> Ubicación GPS del Cliente
                                    </h6>
                                    
                                    <div class="d-flex gap-2 mb-3">
                                        <button type="button" class="btn gps-button text-white" onclick="obtenerUbicacion('editar')">
                                            <i class="fas fa-crosshairs"></i> Actualizar Ubicación
                                        </button>
                                        <button type="button" class="btn btn-outline-light" onclick="limpiarUbicacion('editar')">
                                            <i class="fas fa-trash"></i> Limpiar
                                        </button>
                                    </div>
                                    
                                    <div id="status_editar" class="location-status bg-white text-dark">
                                        <i class="fas fa-info-circle"></i> Ubicación actual del cliente
                                    </div>
                                    
                                    <!-- Campos ocultos para coordenadas -->
                                    <input type="hidden" name="latitud" id="latitud_editar">
                                    <input type="hidden" name="longitud" id="longitud_editar">
                                </div>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label">Notas</label>
                                <textarea class="form-control" name="notas" id="edit_notas" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="editar_cliente" class="btn btn-warning">
                            <i class="fas fa-save"></i> Actualizar Cliente
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para obtener ubicación GPS
        function obtenerUbicacion(tipo) {
            const statusDiv = document.getElementById(`status_${tipo}`);
            
            if (!navigator.geolocation) {
                statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle text-warning"></i> Tu navegador no soporta geolocalización';
                statusDiv.className = 'location-status bg-danger text-white';
                return;
            }

            statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Obteniendo ubicación GPS...';
            statusDiv.className = 'location-status bg-info text-white';

            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    const accuracy = position.coords.accuracy;

                    // Guardar coordenadas en campos ocultos
                    document.getElementById(`latitud_${tipo}`).value = lat;
                    document.getElementById(`longitud_${tipo}`).value = lng;

                    // Mostrar confirmación
                    statusDiv.innerHTML = `
                        <i class="fas fa-check-circle text-success"></i> 
                        <strong>Ubicación obtenida exitosamente</strong><br>
                        <small>📍 ${lat.toFixed(6)}, ${lng.toFixed(6)}</small><br>
                        <small>Precisión: ±${Math.round(accuracy)}m</small>
                    `;
                    statusDiv.className = 'location-status bg-success text-white';
                },
                function(error) {
                    let mensaje = '';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            mensaje = 'Permiso de ubicación denegado. Activa el GPS y permite el acceso a la ubicación.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            mensaje = 'Información de ubicación no disponible.';
                            break;
                        case error.TIMEOUT:
                            mensaje = 'Tiempo de espera agotado para obtener ubicación.';
                            break;
                        default:
                            mensaje = 'Error desconocido al obtener ubicación.';
                            break;
                    }
                    statusDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${mensaje}`;
                    statusDiv.className = 'location-status bg-danger text-white';
                }
            );
        }

        // Función para limpiar ubicación
        function limpiarUbicacion(tipo) {
            document.getElementById(`latitud_${tipo}`).value = '';
            document.getElementById(`longitud_${tipo}`).value = '';
            document.getElementById(`status_${tipo}`).innerHTML = '<i class="fas fa-info-circle"></i> Ubicación GPS eliminada';
            document.getElementById(`status_${tipo}`).className = 'location-status bg-secondary text-white';
        }

        // Función para abrir Google Maps
        function abrirGoogleMaps(lat, lng) {
            const url = `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`;
            window.open(url, '_blank');
        }

        // Función para abrir Waze
        function abrirWaze(lat, lng) {
            const url = `https://waze.com/ul?ll=${lat},${lng}&navigate=yes`;
            window.open(url, '_blank');
        }

        function editarCliente(cliente) {
            // Llenar el formulario con los datos del cliente
            document.getElementById('edit_cliente_id').value = cliente.id;
            document.getElementById('edit_nombre').value = cliente.nombre;
            document.getElementById('edit_telefono').value = cliente.telefono;
            document.getElementById('edit_email').value = cliente.email || '';
            document.getElementById('edit_ciudad').value = cliente.ciudad || '';
            document.getElementById('edit_cedula_ruc').value = cliente.cedula_ruc || '';
            document.getElementById('edit_direccion').value = cliente.direccion || '';
            document.getElementById('edit_tipo_cliente').value = cliente.tipo_cliente;
            document.getElementById('edit_notas').value = cliente.notas || '';
            
            // Llenar coordenadas GPS si existen
            const statusDiv = document.getElementById('status_editar');
            if (cliente.latitud && cliente.longitud) {
                document.getElementById('latitud_editar').value = cliente.latitud;
                document.getElementById('longitud_editar').value = cliente.longitud;
                statusDiv.innerHTML = `
                    <i class="fas fa-map-pin text-success"></i> 
                    <strong>Ubicación GPS guardada</strong><br>
                    <small>📍 ${parseFloat(cliente.latitud).toFixed(6)}, ${parseFloat(cliente.longitud).toFixed(6)}</small>
                `;
                statusDiv.className = 'location-status bg-success text-white';
            } else {
                document.getElementById('latitud_editar').value = '';
                document.getElementById('longitud_editar').value = '';
                statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle text-warning"></i> Sin ubicación GPS guardada';
                statusDiv.className = 'location-status bg-warning text-dark';
            }
            
            // Mostrar el modal
            new bootstrap.Modal(document.getElementById('modalEditarCliente')).show();
        }
        
        function confirmarEliminar(id, nombre) {
            if (confirm(`¿Está seguro de eliminar al cliente "${nombre}"?\n\nEsta acción no se puede deshacer.`)) {
                window.location.href = `clientes.php?eliminar=${id}`;
            }
        }
    </script>
</body>
</html>