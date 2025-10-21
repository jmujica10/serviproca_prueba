<?php
require_once 'config.php';
requireLogin();

// Obtener mes y año actual o seleccionado
$mes = isset($_GET['mes']) ? (int)$_GET['mes'] : date('n');
$año = isset($_GET['año']) ? (int)$_GET['año'] : date('Y');

// Validar mes
if ($mes < 1) { $mes = 12; $año--; }
if ($mes > 12) { $mes = 1; $año++; }

// Procesar eliminación de trabajo
if (isset($_GET['eliminar'])) {
    try {
        $pdo = conectarDB();
        $stmt = $pdo->prepare("DELETE FROM calendario WHERE id = ?");
        $stmt->execute([$_GET['eliminar']]);
        $mensaje = "Trabajo eliminado correctamente";
    } catch (Exception $e) {
        $error = "Error al eliminar trabajo";
    }
}

// Obtener trabajos del mes
try {
    $pdo = conectarDB();
    
    // Trabajos del mes
    $stmt = $pdo->prepare("
        SELECT c.*, cl.nombre as cliente_nombre 
        FROM calendario c 
        LEFT JOIN clientes cl ON c.cliente_id = cl.id 
        WHERE MONTH(c.fecha_trabajo) = ? AND YEAR(c.fecha_trabajo) = ?
        ORDER BY c.fecha_trabajo, c.hora_inicio
    ");
    $stmt->execute([$mes, $año]);
    $trabajos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener clientes para el formulario
    $stmt = $pdo->query("SELECT id, nombre FROM clientes WHERE activo = 1 ORDER BY nombre");
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $trabajos = [];
    $clientes = [];
}

// Crear array de trabajos por día
$trabajos_por_dia = [];
foreach ($trabajos as $trabajo) {
    $dia = date('j', strtotime($trabajo['fecha_trabajo']));
    $trabajos_por_dia[$dia][] = $trabajo;
}

// Información del mes
$nombre_mes = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];

$primer_dia = mktime(0, 0, 0, $mes, 1, $año);
$dias_en_mes = date('t', $primer_dia);
$dia_semana_inicio = date('w', $primer_dia); // 0=domingo, 1=lunes, etc.
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendario - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .calendario {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .calendario th {
            background: #007bff;
            color: white;
            text-align: center;
            padding: 15px 5px;
            font-weight: bold;
        }
        .calendario td {
            height: 120px;
            vertical-align: top;
            padding: 5px;
            border: 1px solid #dee2e6;
            position: relative;
        }
        .dia-numero {
            font-weight: bold;
            font-size: 0.9rem;
            color: #666;
        }
        .trabajo-item {
            background: #007bff;
            color: white;
            padding: 2px 6px;
            margin: 2px 0;
            border-radius: 3px;
            font-size: 0.7rem;
            cursor: pointer;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .trabajo-instalacion { background: #28a745; }
        .trabajo-mantenimiento { background: #007bff; }
        .trabajo-reparacion { background: #dc3545; }
        .trabajo-limpieza { background: #20c997; }
        .trabajo-inspeccion { background: #6f42c1; }
        .trabajo-diagnostico { background: #fd7e14; }
        .trabajo-otros { background: #6c757d; }
        
        .dia-hoy {
            background: #fff3cd;
        }
        .mes-anterior, .mes-siguiente {
            color: #ccc;
        }
        .navegacion-mes {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px 10px 0 0;
        }
        .btn-trabajo {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        .trabajo-card {
            border-radius: 10px;
            border-left: 4px solid #007bff;
            margin-bottom: 0.5rem;
            transition: transform 0.2s ease;
        }
        .trabajo-card:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-tools"></i> SERVIPROCA
            </a>
            <span class="navbar-text text-white">
                <i class="fas fa-calendar-alt"></i> Calendario de Trabajos
            </span>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home"></i> Inicio
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Alertas -->
        <?php if (isset($mensaje)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Header -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h2><i class="fas fa-calendar-alt text-primary"></i> Calendario de Trabajos</h2>
                <p class="text-muted">Programación de trabajos futuros de aire acondicionado</p>
            </div>
            <div class="col-md-4 text-end">
                <div class="btn-group">
                    <button class="btn btn-outline-secondary" onclick="cambiarMes(-1)">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="btn btn-outline-secondary" onclick="irHoy()">Hoy</button>
                    <button class="btn btn-outline-secondary" onclick="cambiarMes(1)">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Navegación del mes -->
        <div class="calendario">
            <div class="navegacion-mes">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <button class="btn btn-outline-primary" onclick="cambiarMes(-1)">
                            <i class="fas fa-chevron-left"></i> Mes Anterior
                        </button>
                    </div>
                    <div class="col-md-4 text-center">
                        <h3 class="mb-0"><?= $nombre_mes[$mes] ?> <?= $año ?></h3>
                        <small class="text-muted"><?= count($trabajos) ?> trabajos programados</small>
                    </div>
                    <div class="col-md-4 text-end">
                        <button class="btn btn-outline-primary" onclick="cambiarMes(1)">
                            Mes Siguiente <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Calendario -->
            <table class="table table-bordered mb-0">
                <thead>
                    <tr>
                        <th>Domingo</th>
                        <th>Lunes</th>
                        <th>Martes</th>
                        <th>Miércoles</th>
                        <th>Jueves</th>
                        <th>Viernes</th>
                        <th>Sábado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $dia_actual = 1;
                    $hoy = date('j');
                    $hoy_mes = date('n');
                    $hoy_año = date('Y');
                    
                    // Calcular semanas necesarias
                    $total_dias = $dias_en_mes + $dia_semana_inicio;
                    $semanas = ceil($total_dias / 7);
                    
                    for ($semana = 0; $semana < $semanas; $semana++):
                    ?>
                        <tr>
                            <?php for ($dia_sem = 0; $dia_sem < 7; $dia_sem++): ?>
                                <td class="<?= ($dia_actual == $hoy && $mes == $hoy_mes && $año == $hoy_año) ? 'dia-hoy' : '' ?>">
                                    <?php 
                                    $mostrar_dia = ($semana * 7 + $dia_sem) - $dia_semana_inicio + 1;
                                    if ($mostrar_dia >= 1 && $mostrar_dia <= $dias_en_mes):
                                    ?>
                                        <div class="dia-numero"><?= $mostrar_dia ?></div>
                                        
                                        <?php if (isset($trabajos_por_dia[$mostrar_dia])): ?>
                                            <?php foreach ($trabajos_por_dia[$mostrar_dia] as $trabajo): ?>
                                                <div class="trabajo-item trabajo-<?= strtolower(str_replace(['ó', 'ú'], ['o', 'u'], $trabajo['tipo_trabajo'])) ?>" 
                                                     onclick="verTrabajo(<?= $trabajo['id'] ?>)"
                                                     title="<?= $trabajo['cliente_nombre'] ?> - <?= $trabajo['tipo_trabajo'] ?>">
                                                    <?= date('H:i', strtotime($trabajo['hora_inicio'])) ?> - <?= substr($trabajo['cliente_nombre'], 0, 15) ?>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            <?php endfor; ?>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>

        <!-- Leyenda -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h6><i class="fas fa-info-circle"></i> Tipos de Trabajo:</h6>
                        <div class="row">
                            <div class="col-md-3">
                                <span class="trabajo-item trabajo-instalacion">Instalación</span>
                            </div>
                            <div class="col-md-3">
                                <span class="trabajo-item trabajo-mantenimiento">Mantenimiento</span>
                            </div>
                            <div class="col-md-3">
                                <span class="trabajo-item trabajo-reparacion">Reparación</span>
                            </div>
                            <div class="col-md-3">
                                <span class="trabajo-item trabajo-limpieza">Limpieza</span>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-3">
                                <span class="trabajo-item trabajo-inspeccion">Inspección</span>
                            </div>
                            <div class="col-md-3">
                                <span class="trabajo-item trabajo-diagnostico">Diagnóstico</span>
                            </div>
                            <div class="col-md-3">
                                <span class="trabajo-item trabajo-otros">Otros</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de trabajos próximos -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-list"></i> Próximos Trabajos Programados</h5>
                    </div>
                    <div class="card-body">
                        <?php 
                        // Trabajos de los próximos 7 días
                        $stmt = $pdo->query("
                            SELECT c.*, cl.nombre as cliente_nombre 
                            FROM calendario c 
                            LEFT JOIN clientes cl ON c.cliente_id = cl.id 
                            WHERE c.fecha_trabajo BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                            AND c.estado = 'pendiente'
                            ORDER BY c.fecha_trabajo, c.hora_inicio 
                            LIMIT 10
                        ");
                        $proximos_trabajos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        
                        <?php if (!empty($proximos_trabajos)): ?>
                            <div class="row">
                                <?php foreach ($proximos_trabajos as $trabajo): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card trabajo-card trabajo-<?= strtolower($trabajo['tipo_trabajo']) ?>">
                                            <div class="card-body p-3">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1"><?= $trabajo['cliente_nombre'] ?></h6>
                                                        <small class="text-muted">
                                                            <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($trabajo['fecha_trabajo'])) ?>
                                                            <i class="fas fa-clock ms-2"></i> <?= date('H:i', strtotime($trabajo['hora_inicio'])) ?>
                                                        </small>
                                                        <br>
                                                        <span class="badge bg-primary"><?= $trabajo['tipo_trabajo'] ?></span>
                                                    </div>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                            <i class="fas fa-ellipsis-v"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><a class="dropdown-item" href="#" onclick="verTrabajo(<?= $trabajo['id'] ?>)">
                                                                <i class="fas fa-eye"></i> Ver Detalles
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="#" onclick="editarTrabajo(<?= $trabajo['id'] ?>)">
                                                                <i class="fas fa-edit"></i> Editar
                                                            </a></li>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li><a class="dropdown-item text-danger" href="#" onclick="confirmarEliminar(<?= $trabajo['id'] ?>, '<?= addslashes($trabajo['cliente_nombre']) ?>')">
                                                                <i class="fas fa-trash"></i> Eliminar
                                                            </a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <?php if ($trabajo['lugar']): ?>
                                                    <div class="mt-2">
                                                        <small class="text-muted">
                                                            <i class="fas fa-map-marker-alt"></i> <?= substr($trabajo['lugar'], 0, 50) ?><?= strlen($trabajo['lugar']) > 50 ? '...' : '' ?>
                                                        </small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No hay trabajos programados para los próximos días</h5>
                                <p class="text-muted">Programa tu primer trabajo usando el botón +</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Botón flotante para agregar trabajo -->
    <button class="btn btn-primary btn-trabajo" data-bs-toggle="modal" data-bs-target="#modalAgregarTrabajo">
        <i class="fas fa-plus fa-lg"></i>
    </button>

    <!-- Modal Agregar Trabajo -->
    <div class="modal fade" id="modalAgregarTrabajo" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-calendar-plus"></i> Programar Nuevo Trabajo
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="procesar_trabajo.php" method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-user"></i> Cliente *</label>
                                    <select class="form-select" name="cliente_id" required>
                                        <option value="">Seleccionar cliente...</option>
                                        <?php foreach ($clientes as $cliente): ?>
                                            <option value="<?= $cliente['id'] ?>"><?= $cliente['nombre'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-wrench"></i> Tipo de Trabajo *</label>
                                    <select class="form-select" name="tipo_trabajo" required>
                                        <option value="">Seleccionar tipo...</option>
                                        <option value="Instalación">Instalación</option>
                                        <option value="Mantenimiento">Mantenimiento</option>
                                        <option value="Reparación">Reparación</option>
                                        <option value="Limpieza">Limpieza</option>
                                        <option value="Inspección">Inspección</option>
                                        <option value="Diagnóstico">Diagnóstico</option>
                                        <option value="Otros">Otros</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-calendar"></i> Fecha del Trabajo *</label>
                                    <input type="date" class="form-control" name="fecha_trabajo" 
                                           value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-clock"></i> Hora de Inicio *</label>
                                    <input type="time" class="form-control" name="hora_inicio" 
                                           value="08:00" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-map-marker-alt"></i> Lugar del Trabajo *</label>
                            <textarea class="form-control" name="lugar" rows="2" required
                                      placeholder="Dirección completa donde se realizará el trabajo

Ejemplo: Oficina Principal - Calle 50, Edificio Global Bank, Piso 15, Ciudad de Panamá"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-clipboard"></i> Descripción del Trabajo</label>
                            <textarea class="form-control" name="descripcion" rows="4"
                                      placeholder="Descripción detallada del trabajo a realizar (opcional)

Ejemplo:
• Mantenimiento preventivo trimestral
• Revisión de 3 unidades split
• Limpieza de filtros y serpentines
• Verificación de niveles de refrigerante
• Ajuste de termostatos"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-tools"></i> Herramientas por Llevar</label>
                            <textarea class="form-control" name="herramientas_llevar" rows="4"
                                      placeholder="Liste las herramientas y equipos que debe llevar al trabajo

Ejemplo:
• Manómetros de presión
• Multímetro
• Destornilladores variados
• Llaves hexagonales
• Bomba de vacío
• Detector de fugas
• Aspiradora portátil
• Escalera telescópica"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-box"></i> Recursos y Materiales (Opcional)</label>
                            <textarea class="form-control" name="recursos_necesarios" rows="3"
                                      placeholder="Materiales que posiblemente se necesiten

Ejemplo:
• Filtros de repuesto 20x25
• Refrigerante R-410A (2 lbs)
• Cinta para ductos
• Productos de limpieza especializados"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-flag"></i> Estado</label>
                                    <select class="form-select" name="estado">
                                        <option value="pendiente">Pendiente</option>
                                        <option value="en_proceso">En Proceso</option>
                                        <option value="completado">Completado</option>
                                        <option value="cancelado">Cancelado</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-sticky-note"></i> Notas Adicionales</label>
                                    <input type="text" class="form-control" name="notas" 
                                           placeholder="Notas importantes, contacto, etc.">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Programar Trabajo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cambiarMes(direccion) {
            const mes = <?= $mes ?>;
            const año = <?= $año ?>;
            
            let nuevoMes = mes + direccion;
            let nuevoAño = año;
            
            if (nuevoMes < 1) {
                nuevoMes = 12;
                nuevoAño--;
            } else if (nuevoMes > 12) {
                nuevoMes = 1;
                nuevoAño++;
            }
            
            window.location.href = `calendario.php?mes=${nuevoMes}&año=${nuevoAño}`;
        }
        
        function irHoy() {
            window.location.href = 'calendario.php';
        }
        
        function verTrabajo(id) {
            window.open(`ver_trabajo.php?id=${id}`, '_blank');
        }
        
        function editarTrabajo(id) {
            alert('Función de edición en desarrollo');
        }
        
        function confirmarEliminar(id, cliente) {
            if (confirm(`¿Está seguro de eliminar el trabajo de "${cliente}"?`)) {
                window.location.href = `calendario.php?eliminar=${id}`;
            }
        }
    </script>
</body>
</html>