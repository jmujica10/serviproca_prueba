<?php
require_once 'config.php';
requireLogin();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    try {
        $pdo = conectarDB();
        
        switch ($accion) {
            case 'agregar':
                $codigo = $_POST['codigo'] ?? '';
                $nombre = $_POST['nombre'] ?? '';
                $tipo = $_POST['tipo'] ?? 'producto';
                $categoria = $_POST['categoria'] ?? '';
                $precio = $_POST['precio'] ?? 0;
                $marca = $_POST['marca'] ?? '';
                $modelo = $_POST['modelo'] ?? '';
                $capacidad_btu = $_POST['capacidad_btu'] ?? null;
                $capacidad_tons = $_POST['capacidad_tons'] ?? null;
                $es_inverter = isset($_POST['es_inverter']) ? 1 : 0;
                $medidas = $_POST['medidas'] ?? '';
                $descripcion = $_POST['descripcion'] ?? '';
                $stock = $_POST['stock'] ?? 0;
                $stock_minimo = $_POST['stock_minimo'] ?? 0;
                
                // Generar código si no se proporciona
                if (empty($codigo)) {
                    $stmt = $pdo->query("SELECT MAX(id) as ultimo FROM productos_servicios");
                    $ultimo = $stmt->fetch()['ultimo'] ?? 0;
                    $codigo = 'PROD-' . str_pad($ultimo + 1, 4, '0', STR_PAD_LEFT);
                }
                
                $sql = "INSERT INTO productos_servicios (codigo, nombre, descripcion, precio, tipo, categoria, 
                        marca, modelo, capacidad_btu, capacidad_tons, es_inverter, medidas, stock, stock_minimo) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $codigo, $nombre, $descripcion, $precio, $tipo, $categoria,
                    $marca, $modelo, $capacidad_btu, $capacidad_tons, $es_inverter, $medidas, $stock, $stock_minimo
                ]);
                
                $mensaje = "Producto/Servicio agregado correctamente";
                break;
                
            case 'editar':
                $id = $_POST['id'] ?? 0;
                $codigo = $_POST['codigo'] ?? '';
                $nombre = $_POST['nombre'] ?? '';
                $tipo = $_POST['tipo'] ?? 'producto';
                $categoria = $_POST['categoria'] ?? '';
                $precio = $_POST['precio'] ?? 0;
                $marca = $_POST['marca'] ?? '';
                $modelo = $_POST['modelo'] ?? '';
                $capacidad_btu = $_POST['capacidad_btu'] ?? null;
                $capacidad_tons = $_POST['capacidad_tons'] ?? null;
                $es_inverter = isset($_POST['es_inverter']) ? 1 : 0;
                $medidas = $_POST['medidas'] ?? '';
                $descripcion = $_POST['descripcion'] ?? '';
                $stock = $_POST['stock'] ?? 0;
                $stock_minimo = $_POST['stock_minimo'] ?? 0;
                
                $sql = "UPDATE productos_servicios SET codigo = ?, nombre = ?, descripcion = ?, precio = ?, 
                        tipo = ?, categoria = ?, marca = ?, modelo = ?, capacidad_btu = ?, capacidad_tons = ?, 
                        es_inverter = ?, medidas = ?, stock = ?, stock_minimo = ? WHERE id = ?";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $codigo, $nombre, $descripcion, $precio, $tipo, $categoria,
                    $marca, $modelo, $capacidad_btu, $capacidad_tons, $es_inverter, $medidas, 
                    $stock, $stock_minimo, $id
                ]);
                
                $mensaje = "Producto/Servicio actualizado correctamente";
                break;
                
            case 'eliminar':
                $id = $_POST['id'] ?? 0;
                
                // Verificar si está en uso en cotizaciones
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM detalle_cotizaciones WHERE producto_servicio_id = ?");
                $stmt->execute([$id]);
                
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception("No se puede eliminar porque está usado en cotizaciones");
                }
                
                $stmt = $pdo->prepare("UPDATE productos_servicios SET activo = 0 WHERE id = ?");
                $stmt->execute([$id]);
                
                $mensaje = "Producto/Servicio eliminado correctamente";
                break;
        }
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Obtener productos y servicios
try {
    $pdo = conectarDB();
    
    $filtro_tipo = $_GET['tipo'] ?? '';
    $busqueda = $_GET['busqueda'] ?? '';
    
    $sql = "SELECT * FROM productos_servicios WHERE activo = 1";
    $params = [];
    
    if ($filtro_tipo) {
        $sql .= " AND tipo = ?";
        $params[] = $filtro_tipo;
    }
    
    if ($busqueda) {
        $sql .= " AND (nombre LIKE ? OR codigo LIKE ? OR marca LIKE ? OR modelo LIKE ?)";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
    }
    
    $sql .= " ORDER BY tipo, categoria, nombre";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener categorías únicas
    $stmt = $pdo->query("SELECT DISTINCT categoria FROM productos_servicios WHERE activo = 1 AND categoria IS NOT NULL ORDER BY categoria");
    $categorias = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Obtener marcas únicas
    $stmt = $pdo->query("SELECT DISTINCT marca FROM productos_servicios WHERE activo = 1 AND marca IS NOT NULL ORDER BY marca");
    $marcas = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (Exception $e) {
    $productos = [];
    $error = "Error al cargar datos: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos y Servicios - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .producto-card {
            transition: transform 0.2s;
            height: 100%;
        }
        .producto-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .tipo-producto { background-color: #e3f2fd; }
        .tipo-servicio { background-color: #f3e5f5; }
        .tipo-herramienta { background-color: #e8f5e9; }
        .badge-inverter {
            background-color: #ff9800;
            color: white;
        }
        .stock-badge {
            position: absolute;
            top: 10px;
            right: 10px;
        }
        .precio-grande {
            font-size: 1.5rem;
            font-weight: bold;
            color: #28a745;
        }
        .capacidad-info {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="cotizaciones.php">
                            <i class="fas fa-file-invoice-dollar"></i> Cotizaciones
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home"></i> Inicio
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenido -->
    <div class="container-fluid mt-4">
        <!-- Encabezado -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h2><i class="fas fa-box"></i> Productos y Servicios</h2>
                <p class="text-muted">Gestión del catálogo de productos y servicios</p>
            </div>
            <div class="col-md-4 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalProducto">
                    <i class="fas fa-plus"></i> Agregar Nuevo
                </button>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if (isset($mensaje)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($mensaje) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label">Buscar</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control" id="busqueda" 
                                   placeholder="Código, nombre, marca, modelo..." 
                                   value="<?= htmlspecialchars($busqueda) ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tipo</label>
                        <select class="form-select" id="filtroTipo">
                            <option value="">Todos</option>
                            <option value="producto" <?= $filtro_tipo == 'producto' ? 'selected' : '' ?>>Productos</option>
                            <option value="servicio" <?= $filtro_tipo == 'servicio' ? 'selected' : '' ?>>Servicios</option>
                            <option value="herramienta" <?= $filtro_tipo == 'herramienta' ? 'selected' : '' ?>>Herramientas</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Categoría</label>
                        <select class="form-select" id="filtroCategoria">
                            <option value="">Todas</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button class="btn btn-secondary w-100" onclick="aplicarFiltros()">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de productos -->
        <div class="row">
            <?php foreach ($productos as $producto): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card producto-card tipo-<?= $producto['tipo'] ?> position-relative">
                        <?php if ($producto['tipo'] == 'producto'): ?>
                            <span class="badge stock-badge <?= $producto['stock'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                                Stock: <?= $producto['stock'] ?>
                            </span>
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h5 class="card-title mb-1"><?= htmlspecialchars($producto['nombre']) ?></h5>
                                    <small class="text-muted"><?= htmlspecialchars($producto['codigo']) ?></small>
                                </div>
                                <span class="badge bg-secondary">
                                    <?= ucfirst($producto['tipo']) ?>
                                </span>
                            </div>
                            
                            <?php if ($producto['marca'] || $producto['modelo']): ?>
                                <p class="mb-2">
                                    <?php if ($producto['marca']): ?>
                                        <strong>Marca:</strong> <?= htmlspecialchars($producto['marca']) ?><br>
                                    <?php endif; ?>
                                    <?php if ($producto['modelo']): ?>
                                        <strong>Modelo:</strong> <?= htmlspecialchars($producto['modelo']) ?>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                            
                            <?php if ($producto['capacidad_btu']): ?>
                                <div class="capacidad-info">
                                    <div class="row">
                                        <div class="col-6">
                                            <strong>BTU:</strong> <?= number_format($producto['capacidad_btu']) ?>
                                        </div>
                                        <div class="col-6">
                                            <strong>TON:</strong> <?= $producto['capacidad_tons'] ?>
                                        </div>
                                    </div>
                                    <?php if ($producto['es_inverter']): ?>
                                        <span class="badge badge-inverter mt-2">
                                            <i class="fas fa-bolt"></i> INVERTER
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($producto['medidas']): ?>
                                <p class="mb-2">
                                    <small><i class="fas fa-ruler"></i> <?= htmlspecialchars($producto['medidas']) ?></small>
                                </p>
                            <?php endif; ?>
                            
                            <?php if ($producto['descripcion']): ?>
                                <p class="card-text small text-muted">
                                    <?= htmlspecialchars(substr($producto['descripcion'], 0, 100)) ?>
                                    <?= strlen($producto['descripcion']) > 100 ? '...' : '' ?>
                                </p>
                            <?php endif; ?>
                            
                            <div class="precio-grande text-center my-3">
                                $<?= number_format($producto['precio'], 2) ?>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                <button class="btn btn-sm btn-warning" onclick="editarProducto(<?= htmlspecialchars(json_encode($producto)) ?>)">
                                    <i class="fas fa-edit"></i> Editar
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="eliminarProducto(<?= $producto['id'] ?>, '<?= htmlspecialchars($producto['nombre']) ?>')">
                                    <i class="fas fa-trash"></i> Eliminar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if (empty($productos)): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle"></i> No se encontraron productos o servicios
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Producto/Servicio -->
    <div class="modal fade" id="modalProducto" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalProductoTitulo">
                        <i class="fas fa-plus"></i> Agregar Producto/Servicio
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="" method="POST" id="formProducto">
                    <input type="hidden" name="accion" id="accion" value="agregar">
                    <input type="hidden" name="id" id="producto_id">
                    <div class="modal-body">
                        <div class="row">
                            <!-- Información básica -->
                            <div class="col-md-6">
                                <h6 class="border-bottom pb-2 mb-3">Información Básica</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Código</label>
                                    <input type="text" class="form-control" name="codigo" id="codigo"
                                           placeholder="Dejar vacío para generar automático">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Tipo *</label>
                                    <select class="form-select" name="tipo" id="tipo" required onchange="toggleCamposTipo()">
                                        <option value="producto">Producto</option>
                                        <option value="servicio">Servicio</option>
                                        <option value="herramienta">Herramienta</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Nombre *</label>
                                    <input type="text" class="form-control" name="nombre" id="nombre" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Categoría</label>
                                    <input type="text" class="form-control" name="categoria" id="categoria"
                                           list="lista-categorias" placeholder="Ej: Aires Acondicionados, Mantenimiento">
                                    <datalist id="lista-categorias">
                                        <?php foreach ($categorias as $cat): ?>
                                            <option value="<?= htmlspecialchars($cat) ?>">
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Precio *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" name="precio" id="precio" 
                                               step="0.01" min="0" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Información técnica -->
                            <div class="col-md-6">
                                <h6 class="border-bottom pb-2 mb-3">Información Técnica</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Marca</label>
                                    <input type="text" class="form-control" name="marca" id="marca"
                                           list="lista-marcas">
                                    <datalist id="lista-marcas">
                                        <?php foreach ($marcas as $marca): ?>
                                            <option value="<?= htmlspecialchars($marca) ?>">
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Modelo</label>
                                    <input type="text" class="form-control" name="modelo" id="modelo">
                                </div>
                                
                                <div id="campos-aire" style="display: none;">
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="mb-3">
                                                <label class="form-label">Capacidad BTU</label>
                                                <input type="number" class="form-control" name="capacidad_btu" 
                                                       id="capacidad_btu" onchange="calcularTons()">
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="mb-3">
                                                <label class="form-label">Toneladas</label>
                                                <input type="number" class="form-control" name="capacidad_tons" 
                                                       id="capacidad_tons" step="0.25" readonly>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="es_inverter" 
                                                   id="es_inverter">
                                            <label class="form-check-label" for="es_inverter">
                                                <i class="fas fa-bolt"></i> Es Inverter
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Medidas</label>
                                    <input type="text" class="form-control" name="medidas" id="medidas"
                                           placeholder="Ej: 790x285x210mm">
                                </div>
                                
                                <div id="campos-stock" class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Stock Actual</label>
                                            <input type="number" class="form-control" name="stock" id="stock" 
                                                   min="0" value="0">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <label class="form-label">Stock Mínimo</label>
                                            <input type="number" class="form-control" name="stock_minimo" 
                                                   id="stock_minimo" min="0" value="0">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Descripción -->
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label">Descripción</label>
                                    <textarea class="form-control" name="descripcion" id="descripcion" 
                                              rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function aplicarFiltros() {
            const busqueda = document.getElementById('busqueda').value;
            const tipo = document.getElementById('filtroTipo').value;
            const categoria = document.getElementById('filtroCategoria').value;
            
            let url = 'productos_servicios.php?';
            if (busqueda) url += 'busqueda=' + encodeURIComponent(busqueda) + '&';
            if (tipo) url += 'tipo=' + tipo + '&';
            if (categoria) url += 'categoria=' + encodeURIComponent(categoria);
            
            window.location.href = url;
        }
        
        function editarProducto(producto) {
            document.getElementById('modalProductoTitulo').innerHTML = '<i class="fas fa-edit"></i> Editar Producto/Servicio';
            document.getElementById('accion').value = 'editar';
            document.getElementById('producto_id').value = producto.id;
            document.getElementById('codigo').value = producto.codigo || '';
            document.getElementById('tipo').value = producto.tipo;
            document.getElementById('nombre').value = producto.nombre;
            document.getElementById('categoria').value = producto.categoria || '';
            document.getElementById('precio').value = producto.precio;
            document.getElementById('marca').value = producto.marca || '';
            document.getElementById('modelo').value = producto.modelo || '';
            document.getElementById('capacidad_btu').value = producto.capacidad_btu || '';
            document.getElementById('capacidad_tons').value = producto.capacidad_tons || '';
            document.getElementById('es_inverter').checked = producto.es_inverter == 1;
            document.getElementById('medidas').value = producto.medidas || '';
            document.getElementById('stock').value = producto.stock || 0;
            document.getElementById('stock_minimo').value = producto.stock_minimo || 0;
            document.getElementById('descripcion').value = producto.descripcion || '';
            
            toggleCamposTipo();
            new bootstrap.Modal(document.getElementById('modalProducto')).show();
        }
        
        function eliminarProducto(id, nombre) {
            if (confirm(`¿Está seguro de eliminar "${nombre}"?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function toggleCamposTipo() {
            const tipo = document.getElementById('tipo').value;
            const camposAire = document.getElementById('campos-aire');
            const camposStock = document.getElementById('campos-stock');
            const categoria = document.getElementById('categoria');
            
            if (tipo === 'producto') {
                camposStock.style.display = 'flex';
                // Mostrar campos de aire si la categoría es aires acondicionados
                if (categoria.value.toLowerCase().includes('aire')) {
                    camposAire.style.display = 'block';
                }
            } else if (tipo === 'servicio') {
                camposStock.style.display = 'none';
                camposAire.style.display = 'none';
            } else {
                camposStock.style.display = 'flex';
                camposAire.style.display = 'none';
            }
        }
        
        function calcularTons() {
            const btu = document.getElementById('capacidad_btu').value;
            if (btu) {
                const tons = (btu / 12000).toFixed(2);
                document.getElementById('capacidad_tons').value = tons;
            }
        }
        
        // Detectar si es un aire acondicionado por la categoría
        document.getElementById('categoria').addEventListener('input', function() {
            if (this.value.toLowerCase().includes('aire') && document.getElementById('tipo').value === 'producto') {
                document.getElementById('campos-aire').style.display = 'block';
            }
        });
        
        // Limpiar formulario al cerrar modal
        document.getElementById('modalProducto').addEventListener('hidden.bs.modal', function () {
            document.getElementById('formProducto').reset();
            document.getElementById('modalProductoTitulo').innerHTML = '<i class="fas fa-plus"></i> Agregar Producto/Servicio';
            document.getElementById('accion').value = 'agregar';
            document.getElementById('producto_id').value = '';
            toggleCamposTipo();
        });
        
        // Aplicar filtros con Enter
        document.getElementById('busqueda').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                aplicarFiltros();
            }
        });
    </script>
</body>
</html>