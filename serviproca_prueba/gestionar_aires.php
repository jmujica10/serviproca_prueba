<?php
require_once 'config.php';

// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

$response = ['success' => false, 'message' => '', 'data' => []];

try {
    $pdo = conectarDB();
    $accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

    switch ($accion) {
        case 'obtener_marcas':
            $buscar = $_GET['buscar'] ?? '';
            $sql = "SELECT id, nombre FROM marcas_aires WHERE activo = 1";
            $params = [];
            
            if ($buscar) {
                $sql .= " AND nombre LIKE ?";
                $params[] = "%$buscar%";
            }
            
            $sql .= " ORDER BY nombre ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;

        case 'obtener_capacidades':
            $buscar = $_GET['buscar'] ?? '';
            $sql = "SELECT id, capacidad, btu FROM capacidades_aires WHERE activo = 1";
            $params = [];
            
            if ($buscar) {
                $sql .= " AND (capacidad LIKE ? OR btu LIKE ?)";
                $params[] = "%$buscar%";
                $params[] = "%$buscar%";
            }
            
            $sql .= " ORDER BY CAST(SUBSTRING_INDEX(capacidad, ' ', 1) AS DECIMAL) ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;

        case 'obtener_modelos':
            $buscar = $_GET['buscar'] ?? '';
            $sql = "SELECT id, nombre, tipo FROM modelos_aires WHERE activo = 1";
            $params = [];
            
            if ($buscar) {
                $sql .= " AND (nombre LIKE ? OR tipo LIKE ?)";
                $params[] = "%$buscar%";
                $params[] = "%$buscar%";
            }
            
            $sql .= " ORDER BY tipo ASC, nombre ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            break;

        case 'agregar_marca':
            $nombre = trim($_POST['nombre'] ?? '');
            if (empty($nombre)) {
                throw new Exception('El nombre de la marca es requerido');
            }
            
            // Verificar si ya existe
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM marcas_aires WHERE nombre = ? AND activo = 1");
            $stmt->execute([$nombre]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Esta marca ya existe');
            }
            
            $stmt = $pdo->prepare("INSERT INTO marcas_aires (nombre) VALUES (?)");
            $stmt->execute([$nombre]);
            $nuevo_id = $pdo->lastInsertId();
            
            $response['data'] = ['id' => $nuevo_id, 'nombre' => $nombre];
            $response['message'] = 'Marca agregada exitosamente';
            $response['success'] = true;
            break;

        case 'agregar_capacidad':
            $capacidad = trim($_POST['capacidad'] ?? '');
            $btu = trim($_POST['btu'] ?? '');
            
            if (empty($capacidad)) {
                throw new Exception('La capacidad es requerida');
            }
            
            // Verificar si ya existe
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM capacidades_aires WHERE capacidad = ? AND activo = 1");
            $stmt->execute([$capacidad]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Esta capacidad ya existe');
            }
            
            $stmt = $pdo->prepare("INSERT INTO capacidades_aires (capacidad, btu) VALUES (?, ?)");
            $stmt->execute([$capacidad, $btu]);
            $nuevo_id = $pdo->lastInsertId();
            
            $response['data'] = ['id' => $nuevo_id, 'capacidad' => $capacidad, 'btu' => $btu];
            $response['message'] = 'Capacidad agregada exitosamente';
            $response['success'] = true;
            break;

        case 'agregar_modelo':
            $nombre = trim($_POST['nombre'] ?? '');
            $tipo = $_POST['tipo'] ?? 'mini_split';
            
            if (empty($nombre)) {
                throw new Exception('El nombre del modelo es requerido');
            }
            
            // Verificar si ya existe
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM modelos_aires WHERE nombre = ? AND activo = 1");
            $stmt->execute([$nombre]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('Este modelo ya existe');
            }
            
            $stmt = $pdo->prepare("INSERT INTO modelos_aires (nombre, tipo) VALUES (?, ?)");
            $stmt->execute([$nombre, $tipo]);
            $nuevo_id = $pdo->lastInsertId();
            
            $response['data'] = ['id' => $nuevo_id, 'nombre' => $nombre, 'tipo' => $tipo];
            $response['message'] = 'Modelo agregado exitosamente';
            $response['success'] = true;
            break;

        default:
            throw new Exception('Acción no válida: ' . $accion);
    }

} catch (PDOException $e) {
    $response['message'] = 'Error de base de datos: ' . $e->getMessage();
    error_log('Error PDO en gestionar_aires.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error en gestionar_aires.php: ' . $e->getMessage());
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit();
?>