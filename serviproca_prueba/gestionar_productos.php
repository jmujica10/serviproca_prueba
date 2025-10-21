<?php
require_once 'config.php';
requireLogin();

header('Content-Type: application/json');

$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

try {
    $pdo = conectarDB();
    
    switch ($accion) {
        case 'buscar_productos':
            $term = $_GET['term'] ?? '';
            
            $sql = "SELECT id, 
                           codigo,
                           nombre, 
                           descripcion, 
                           precio,
                           marca,
                           modelo,
                           btu,
                           es_inverter
                    FROM productos_servicios 
                    WHERE activo = 1 AND (
                        nombre LIKE ? OR 
                        codigo LIKE ? OR 
                        descripcion LIKE ?
                    )
                    ORDER BY nombre 
                    LIMIT 20";
            
            $searchTerm = "%$term%";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
            $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $result = [];
            foreach ($productos as $producto) {
                // Crear etiqueta descriptiva
                $label = $producto['nombre'];
                
                if (!empty($producto['codigo'])) {
                    $label = $producto['codigo'] . ' - ' . $label;
                }
                
                if (!empty($producto['marca'])) {
                    $label .= ' (' . $producto['marca'];
                    if (!empty($producto['modelo'])) {
                        $label .= ' ' . $producto['modelo'];
                    }
                    $label .= ')';
                }
                
                if ($producto['btu'] > 0) {
                    $label .= ' - ' . number_format($producto['btu']) . ' BTU';
                }
                
                if ($producto['es_inverter']) {
                    $label .= ' INVERTER';
                }
                
                $label .= ' - $' . number_format($producto['precio'], 2);
                
                $result[] = [
                    'id' => $producto['id'],
                    'label' => $label,
                    'value' => $producto['nombre'],
                    'precio' => $producto['precio'],
                    'descripcion' => !empty($producto['descripcion']) ? $producto['descripcion'] : $producto['nombre'],
                    'codigo' => $producto['codigo'] ?? '',
                    'marca' => $producto['marca'] ?? '',
                    'modelo' => $producto['modelo'] ?? '',
                    'btu' => $producto['btu'] ?? 0,
                    'es_inverter' => $producto['es_inverter'] ?? 0
                ];
            }
            
            echo json_encode($result);
            break;
            
        case 'obtener_producto':
            $id = $_GET['id'] ?? 0;
            
            $stmt = $pdo->prepare("SELECT * FROM productos_servicios WHERE id = ? AND activo = 1");
            $stmt->execute([$id]);
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($producto) {
                echo json_encode(['success' => true, 'producto' => $producto]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Producto no encontrado']);
            }
            break;
            
        case 'agregar_producto':
            $tipo = $_POST['tipo'] ?? 'producto';
            $nombre = $_POST['nombre'] ?? '';
            $descripcion = $_POST['descripcion'] ?? '';
            $precio = $_POST['precio'] ?? 0;
            $categoria = $_POST['categoria'] ?? '';
            
            if (empty($nombre) || $precio <= 0) {
                echo json_encode(['success' => false, 'message' => 'Nombre y precio son obligatorios']);
                break;
            }
            
            // Generar código automático
            $prefijo = strtoupper(substr($tipo, 0, 4));
            $stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTRING(codigo, 6) AS UNSIGNED)) as ultimo FROM productos_servicios WHERE codigo LIKE ?");
            $stmt->execute([$prefijo . '-%']);
            $ultimo = $stmt->fetch()['ultimo'] ?? 0;
            $codigo = $prefijo . '-' . str_pad($ultimo + 1, 4, '0', STR_PAD_LEFT);
            
            $sql = "INSERT INTO productos_servicios (codigo, nombre, descripcion, tipo, categoria, precio, activo) 
                    VALUES (?, ?, ?, ?, ?, ?, 1)";
            
            $stmt = $pdo->prepare($sql);
            $resultado = $stmt->execute([$codigo, $nombre, $descripcion, $tipo, $categoria, $precio]);
            
            if ($resultado) {
                echo json_encode(['success' => true, 'message' => 'Producto agregado exitosamente']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al agregar el producto']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>