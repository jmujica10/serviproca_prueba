<?php
require_once 'config.php';
requireLogin();

header('Content-Type: application/json');

if (!isset($_GET['cliente_id']) || empty($_GET['cliente_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de cliente no proporcionado']);
    exit;
}

try {
    $pdo = conectarDB();
    $cliente_id = (int)$_GET['cliente_id'];
    
    // Obtener información del cliente
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ? AND activo = 1");
    $stmt->execute([$cliente_id]);
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cliente) {
        echo json_encode(['success' => false, 'message' => 'Cliente no encontrado']);
        exit;
    }
    
    // Obtener informes pendientes de facturar del cliente
    $stmt = $pdo->prepare("
        SELECT i.*, 
               COALESCE(i.monto_pendiente, 0) as monto_trabajo
        FROM informes i 
        WHERE i.cliente_id = ? 
          AND i.estado_pago = 'pendiente'
          AND i.estado = 'finalizado'
          AND COALESCE(i.monto_pendiente, 0) > 0
        ORDER BY i.fecha_informe DESC
    ");
    $stmt->execute([$cliente_id]);
    $informes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formatear los informes para el frontend
    $informes_formateados = [];
    foreach ($informes as $informe) {
        $informes_formateados[] = [
            'id' => (int)$informe['id'],
            'titulo' => $informe['titulo'],
            'fecha_informe' => $informe['fecha_informe'],
            'monto_pendiente' => floatval($informe['monto_trabajo']),
            'estado_pago' => $informe['estado_pago'],
            'descripcion' => $informe['descripcion']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'cliente' => [
            'id' => (int)$cliente['id'],
            'nombre' => $cliente['nombre'],
            'telefono' => $cliente['telefono'],
            'email' => $cliente['email'],
            'cedula_ruc' => $cliente['cedula_ruc'],
            'direccion' => $cliente['direccion']
        ],
        'informes' => $informes_formateados,
        'total_informes' => count($informes_formateados),
        'total_pendiente' => array_sum(array_column($informes_formateados, 'monto_pendiente'))
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error al obtener informes: ' . $e->getMessage()
    ]);
}
?>