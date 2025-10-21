<?php
require_once 'config.php';
requireLogin();

$trabajo_id = $_GET['id'] ?? 0;

if (!$trabajo_id) {
    die('ID de trabajo no válido');
}

try {
    $pdo = conectarDB();
    $stmt = $pdo->prepare("
        SELECT c.*, cl.nombre as cliente_nombre, cl.telefono, cl.email, 
               u.nombre as usuario_nombre
        FROM calendario c 
        LEFT JOIN clientes cl ON c.cliente_id = cl.id 
        LEFT JOIN usuarios u ON c.usuario_id = u.id 
        WHERE c.id = ?
    ");
    $stmt->execute([$trabajo_id]);
    $trabajo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$trabajo) {
        die('Trabajo no encontrado');
    }
    
} catch (Exception $e) {
    die('Error al cargar el trabajo');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trabajo - <?= $trabajo['cliente_nombre'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .trabajo-header {
            background: linear-gradient(135deg, #007bff 0%, #6f42c1 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .info-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid #007bff;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-4">
        <!-- Header del trabajo -->
        <div class="trabajo-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-calendar-check"></i> Trabajo Programado</h2>
                    <p class="mb-0">Cliente: <?= $trabajo['cliente_nombre'] ?></p>
                </div>
                <div class="col-md-4 text-end">
                    <span class="badge bg-light text-dark fs-6"><?= ucfirst($trabajo['estado']) ?></span>
                </div>
            </div>
        </div>

        <!-- Información básica -->
        <div class="row">
            <div class="col-md-6">
                <div class="info-section">
                    <h5><i class="fas fa-info-circle text-primary"></i> Información General</h5>
                    <p><strong>Tipo de Trabajo:</strong> <?= $trabajo['tipo_trabajo'] ?></p>
                    <p><strong>Fecha:</strong> <?= date('d/m/Y', strtotime($trabajo['fecha_trabajo'])) ?></p>
                    <p><strong>Hora:</strong> <?= date('H:i', strtotime($trabajo['hora_inicio'])) ?></p>
                    <p><strong>Estado:</strong> 
                        <span class="badge <?= $trabajo['estado'] == 'pendiente' ? 'bg-warning' : ($trabajo['estado'] == 'completado' ? 'bg-success' : 'bg-danger') ?>">
                            <?= ucfirst($trabajo['estado']) ?>
                        </span>
                    </p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="info-section">
                    <h5><i class="fas fa-user text-primary"></i> Información del Cliente</h5>
                    <p><strong>Nombre:</strong> <?= $trabajo['cliente_nombre'] ?></p>
                    <?php if ($trabajo['telefono']): ?>
                        <p><strong>Teléfono:</strong> <?= $trabajo['telefono'] ?></p>
                    <?php endif; ?>
                    <?php if ($trabajo['email']): ?>
                        <p><strong>Email:</strong> <?= $trabajo['email'] ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Lugar -->
        <div class="info-section">
            <h5><i class="fas fa-map-marker-alt text-primary"></i> Lugar del Trabajo</h5>
            <p><?= $trabajo['lugar'] ?></p>
        </div>

        <!-- Descripción -->
        <?php if ($trabajo['descripcion']): ?>
        <div class="info-section">
            <h5><i class="fas fa-clipboard text-primary"></i> Descripción del Trabajo</h5>
            <div style="white-space: pre-line;"><?= $trabajo['descripcion'] ?></div>
        </div>
        <?php endif; ?>

        <!-- Herramientas -->
        <?php if ($trabajo['herramientas_llevar']): ?>
        <div class="info-section">
            <h5><i class="fas fa-tools text-primary"></i> Herramientas por Llevar</h5>
            <div style="white-space: pre-line;"><?= $trabajo['herramientas_llevar'] ?></div>
        </div>
        <?php endif; ?>

        <!-- Recursos -->
        <?php if ($trabajo['recursos_necesarios']): ?>
        <div class="info-section">
            <h5><i class="fas fa-box text-primary"></i> Recursos Necesarios</h5>
            <div style="white-space: pre-line;"><?= $trabajo['recursos_necesarios'] ?></div>
        </div>
        <?php endif; ?>

        <!-- Notas -->
        <?php if ($trabajo['notas']): ?>
        <div class="info-section" style="border-left-color: #ffc107;">
            <h5><i class="fas fa-sticky-note text-warning"></i> Notas Adicionales</h5>
            <p><?= $trabajo['notas'] ?></p>
        </div>
        <?php endif; ?>

        <!-- Botones -->
        <div class="text-center mt-4 mb-4">
            <a href="calendario.php" class="btn btn-secondary me-2">
                <i class="fas fa-calendar"></i> Volver al Calendario
            </a>
            <button class="btn btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Imprimir
            </button>
        </div>
    </div>
</body>
</html>