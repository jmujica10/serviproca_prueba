<?php
require_once 'config.php';
requireLogin();

// Verificar que sea método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: calendario.php?error=metodo_invalido');
    exit;
}

try {
    $pdo = conectarDB();
    
    // Validar campos obligatorios
    if (empty($_POST['cliente_id']) || empty($_POST['fecha_trabajo']) || empty($_POST['tipo_trabajo'])) {
        header('Location: calendario.php?error=campos_obligatorios');
        exit;
    }
    
    // Obtener datos del formulario
    $cliente_id = (int) $_POST['cliente_id'];
    $tipo_trabajo = trim($_POST['tipo_trabajo']);
    $fecha_trabajo = $_POST['fecha_trabajo'];
    $hora_inicio = $_POST['hora_inicio'] ?? '08:00:00';
    $lugar = trim($_POST['lugar'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $herramientas_llevar = trim($_POST['herramientas_llevar'] ?? '');
    $recursos_necesarios = trim($_POST['recursos_necesarios'] ?? '');
    $estado = $_POST['estado'] ?? 'pendiente';
    $notas = trim($_POST['notas'] ?? '');
    
    // Obtener ID del usuario logueado
    $usuario_id = $_SESSION['usuario_id'];
    
    // Preparar la consulta SQL para insertar el trabajo
    $sql = "INSERT INTO calendario (
                cliente_id, tipo_trabajo, fecha_trabajo, hora_inicio, lugar, 
                descripcion, herramientas_llevar, recursos_necesarios, estado, 
                notas, usuario_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $resultado = $stmt->execute([
        $cliente_id, $tipo_trabajo, $fecha_trabajo, $hora_inicio, $lugar,
        $descripcion, $herramientas_llevar, $recursos_necesarios, $estado,
        $notas, $usuario_id
    ]);
    
    if (!$resultado) {
        throw new Exception("Error al insertar el trabajo en la base de datos");
    }
    
    // Obtener el ID del trabajo recién creado
    $trabajo_id = $pdo->lastInsertId();
    
    // Obtener información del cliente para el mensaje
    $stmt_cliente = $pdo->prepare("SELECT nombre FROM clientes WHERE id = ?");
    $stmt_cliente->execute([$cliente_id]);
    $cliente = $stmt_cliente->fetch(PDO::FETCH_ASSOC);
    $nombre_cliente = $cliente ? $cliente['nombre'] : 'Cliente';
    
    // Mensaje de éxito con información del trabajo
    $fecha_formateada = date('d/m/Y', strtotime($fecha_trabajo));
    $hora_formateada = date('H:i', strtotime($hora_inicio));
    
    $mensaje_success = "Trabajo programado correctamente para {$nombre_cliente} el {$fecha_formateada} a las {$hora_formateada}";
    
    // Redirigir con mensaje de éxito
    header("Location: calendario.php?success=" . urlencode($mensaje_success));
    exit;
    
} catch (Exception $e) {
    error_log("Error en procesar_trabajo.php: " . $e->getMessage());
    header('Location: calendario.php?error=' . urlencode("Error al procesar: " . $e->getMessage()));
    exit;
}
?>