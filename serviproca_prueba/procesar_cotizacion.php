<?php
require_once 'config.php';
requireLogin();

// Manejar cambio de estado
if (isset($_GET['cambiar_estado'])) {
    $cotizacion_id = $_GET['cambiar_estado'];
    $nuevo_estado = $_GET['estado'];
    $cliente_id = $_GET['cliente_id'] ?? 0;
    
    try {
        $pdo = conectarDB();
        $stmt = $pdo->prepare("UPDATE cotizaciones SET estado = ? WHERE id = ?");
        $stmt->execute([$nuevo_estado, $cotizacion_id]);
        
        $redirect = $cliente_id ? "cotizaciones_cliente.php?cliente_id=$cliente_id" : "cotizaciones.php";
        header("Location: $redirect&mensaje=Estado actualizado correctamente");
        exit;
    } catch (Exception $e) {
        $redirect = $cliente_id ? "cotizaciones_cliente.php?cliente_id=$cliente_id" : "cotizaciones.php";
        header("Location: $redirect&error=" . urlencode($e->getMessage()));
        exit;
    }
}

// Verificar que sea método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cotizaciones.php?error=metodo_invalido');
    exit;
}

try {
    $pdo = conectarDB();
    $pdo->beginTransaction();
    
    // Validar campos obligatorios
    if (empty($_POST['cliente_id'])) {
        throw new Exception("Debe seleccionar un cliente");
    }
    
    if (!isset($_POST['items']) || empty($_POST['items'])) {
        throw new Exception("Debe agregar al menos un item a la cotización");
    }
    
    // Generar número de cotización
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(numero_cotizacion, 5) AS UNSIGNED)) as ultimo FROM cotizaciones");
    $ultimo = $stmt->fetch()['ultimo'] ?? 0;
    $numero_cotizacion = 'COT-' . str_pad($ultimo + 1, 6, '0', STR_PAD_LEFT);
    
    // Datos de la cotización
    $cliente_id = $_POST['cliente_id'];
    $fecha_cotizacion = $_POST['fecha_cotizacion'] ?? date('Y-m-d');
    $validez_dias = $_POST['validez_dias'] ?? 30;
    $estado = $_POST['estado'] ?? 'pendiente';
    $notas = $_POST['notas'] ?? '';
    $descuento = $_POST['descuento'] ?? 0;
    $subtotal = $_POST['subtotal_hidden'] ?? 0;
    $itbms = $_POST['itbms_hidden'] ?? 0;
    $total = $_POST['total_hidden'] ?? 0;
    $usuario_id = $_SESSION['usuario_id'];
    
    // Calcular fecha de vencimiento
    $fecha_vencimiento = date('Y-m-d', strtotime($fecha_cotizacion . ' + ' . $validez_dias . ' days'));
    
    // Insertar cotización
    $sql = "INSERT INTO cotizaciones (numero_cotizacion, cliente_id, fecha_cotizacion, fecha_vencimiento, 
            validez_dias, subtotal, descuento, itbms, total, estado, notas, usuario_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $numero_cotizacion, $cliente_id, $fecha_cotizacion, $fecha_vencimiento,
        $validez_dias, $subtotal, $descuento, $itbms, $total, $estado, $notas, $usuario_id
    ]);
    
    $cotizacion_id = $pdo->lastInsertId();
    
    // Insertar items de la cotización
    $stmt = $pdo->prepare("INSERT INTO detalle_cotizaciones (cotizacion_id, item, descripcion, 
                          cantidad, precio_unitario, producto_servicio_id) VALUES (?, ?, ?, ?, ?, ?)");
    
    foreach ($_POST['items'] as $item) {
        if (!empty($item['nombre']) || !empty($item['producto_id'])) {
            $producto_id = !empty($item['producto_id']) ? $item['producto_id'] : null;
            $descripcion = $item['descripcion'] ?? '';
            $cantidad = $item['cantidad'] ?? 1;
            $precio = $item['precio'] ?? 0;
            $nombre_item = $item['nombre'] ?? '';
            
            // Si hay producto_id, obtener el nombre del producto
            if ($producto_id) {
                $stmtProd = $pdo->prepare("SELECT nombre FROM productos_servicios WHERE id = ?");
                $stmtProd->execute([$producto_id]);
                $prod = $stmtProd->fetch();
                if ($prod) {
                    $nombre_item = $prod['nombre'];
                }
            }
            
            $stmt->execute([
                $cotizacion_id,
                $nombre_item,
                $descripcion,
                $cantidad,
                $precio,
                $producto_id
            ]);
        }
    }
    
    $pdo->commit();
    
    // Determinar redirección
    $accion = $_POST['accion'] ?? 'guardar';
    $desde_cliente = $_POST['desde_cliente'] ?? 0;
    
    if ($accion === 'guardar_y_pdf') {
        // Redirigir al PDF
        header("Location: generar_pdf_cotizacion.php?id=$cotizacion_id");
    } elseif ($desde_cliente) {
        // Redirigir a cotizaciones del cliente
        header("Location: cotizaciones_cliente.php?cliente_id=$cliente_id&mensaje=Cotización $numero_cotizacion creada correctamente");
    } else {
        // Redirigir a lista general de cotizaciones
        header("Location: cotizaciones.php?mensaje=Cotización $numero_cotizacion creada correctamente&pdf=$cotizacion_id");
    }
    
} catch (Exception $e) {
    $pdo->rollBack();
    
    // Determinar página de retorno en caso de error
    $cliente_id = $_POST['cliente_id'] ?? 0;
    $desde_cliente = $_POST['desde_cliente'] ?? 0;
    
    if ($desde_cliente && $cliente_id) {
        header("Location: cotizaciones_cliente.php?cliente_id=$cliente_id&error=" . urlencode($e->getMessage()));
    } else {
        header('Location: cotizaciones.php?error=' . urlencode($e->getMessage()));
    }
}

// AGREGAR ESTO AL FINAL DE TU procesar_cotizacion.php, DESPUÉS DE GUARDAR LA COTIZACIÓN

// Después de que se haya guardado exitosamente la cotización
$cotizacion_id = $pdo->lastInsertId(); // O el ID de la cotización guardada

// Verificar qué tipo de guardado se solicitó
$guardar_tipo = $_POST['guardar_tipo'] ?? 'guardar';

switch ($guardar_tipo) {
    case 'guardar_y_ver':
        // Guardar y ver PDF en nueva pestaña
        echo "<script>
                alert('Cotización guardada exitosamente');
                window.open('generar_pdf_cotizacion.php?id={$cotizacion_id}', '_blank');
                window.location.href = 'cotizaciones.php';
              </script>";
        break;
        
    case 'guardar_y_descargar':
        // Guardar y descargar PDF
        echo "<script>
                alert('Cotización guardada exitosamente');
                window.location.href = 'generar_pdf_cotizacion.php?id={$cotizacion_id}&download=1';
                setTimeout(function() {
                    window.location.href = 'cotizaciones.php';
                }, 2000);
              </script>";
        break;
        
    case 'guardar':
    default:
        // Solo guardar y redirigir
        header("Location: cotizaciones.php?mensaje=Cotización guardada exitosamente");
        exit;
}
?>