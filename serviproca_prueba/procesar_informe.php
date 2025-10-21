<?php
require_once 'config.php';
requireLogin();

// Verificar que sea método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: informes.php?error=metodo_invalido');
    exit;
}

try {
    $pdo = conectarDB();
    
    // Validar campos obligatorios
    if (empty($_POST['cliente_id']) || empty($_POST['titulo']) || empty($_POST['descripcion'])) {
        header('Location: informes.php?error=campos_obligatorios');
        exit;
    }
    
    // Obtener datos del formulario
    $cliente_id = (int) $_POST['cliente_id'];
    $tipo_informe = $_POST['tipo_informe'] ?? 'mantenimiento';
    $titulo = trim($_POST['titulo']);
    $duracion_trabajo = trim($_POST['duracion_trabajo'] ?? '');
    $fecha_informe = $_POST['fecha_informe'] ?? date('Y-m-d');
    $descripcion = trim($_POST['descripcion']);
    $recursos_necesarios = trim($_POST['recursos_necesarios'] ?? '');
    $observaciones = trim($_POST['observaciones'] ?? '');
    $garantia = trim($_POST['garantia'] ?? ''); // NUEVO CAMPO
    $estado = $_POST['estado'] ?? 'borrador';
    
    // Campos de pago
    $estado_pago = $_POST['estado_pago'] ?? 'pendiente';
    $tipo_pago = $_POST['tipo_pago'] ?? null;
    $monto_pendiente = !empty($_POST['monto_pendiente']) ? (float) $_POST['monto_pendiente'] : null;
    $fecha_pago = $_POST['fecha_pago'] ?? null;
    $notas_pago = trim($_POST['notas_pago'] ?? '');
    
    // Si está marcado como pagado pero no hay tipo de pago, error
    if ($estado_pago === 'pagado' && empty($tipo_pago)) {
        header('Location: informes.php?error=tipo_pago_requerido');
        exit;
    }
    
    // Si está pendiente, limpiar campos de pago
    if ($estado_pago === 'pendiente') {
        $tipo_pago = null;
        $fecha_pago = null;
    }
    
    // Obtener ID del usuario logueado
    $usuario_id = $_SESSION['usuario_id'];
    
    // Datos del primer aire (de la tabla principal)
    $marca_aire_id = !empty($_POST['marca_aire_id'][0]) ? (int) $_POST['marca_aire_id'][0] : null;
    $capacidad_aire_id = !empty($_POST['capacidad_aire_id'][0]) ? (int) $_POST['capacidad_aire_id'][0] : null;
    $modelo_aire_id = !empty($_POST['modelo_aire_id'][0]) ? (int) $_POST['modelo_aire_id'][0] : null;
    
    // Preparar la consulta SQL - AGREGAMOS el campo garantia
    $sql = "INSERT INTO informes (
                cliente_id, titulo, tipo_informe, fecha_informe, duracion_trabajo, 
                descripcion, recursos_necesarios, marca_aire_id, capacidad_aire_id, 
                modelo_aire_id, observaciones, garantia, estado, estado_pago, tipo_pago, 
                monto_pendiente, fecha_pago, notas_pago, usuario_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $resultado = $stmt->execute([
        $cliente_id, $titulo, $tipo_informe, $fecha_informe, $duracion_trabajo,
        $descripcion, $recursos_necesarios, $marca_aire_id, $capacidad_aire_id,
        $modelo_aire_id, $observaciones, $garantia, $estado, $estado_pago, $tipo_pago,
        $monto_pendiente, $fecha_pago, $notas_pago, $usuario_id
    ]);
    
    if (!$resultado) {
        throw new Exception("Error al insertar el informe en la base de datos");
    }
    
    // Obtener el ID del informe recién creado
    $informe_id = $pdo->lastInsertId();
    
    // Procesar aires adicionales (si los hay)
    $aires_adicionales = 0;
    if (isset($_POST['marca_aire_id']) && is_array($_POST['marca_aire_id'])) {
        // Verificar que existe la tabla detalle_aires_informe
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS detalle_aires_informe (
                id INT AUTO_INCREMENT PRIMARY KEY,
                informe_id INT NOT NULL,
                marca_aire_id INT,
                capacidad_aire_id INT,
                modelo_aire_id INT,
                ubicacion VARCHAR(100),
                observaciones TEXT,
                fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
        } catch (Exception $e) {
            // Tabla ya existe o error al crearla, continuar
        }
        
        // Insertar aires adicionales (desde el índice 1 en adelante)
        for ($i = 1; $i < count($_POST['marca_aire_id']); $i++) {
            $marca_id = !empty($_POST['marca_aire_id'][$i]) ? (int) $_POST['marca_aire_id'][$i] : null;
            $capacidad_id = !empty($_POST['capacidad_aire_id'][$i]) ? (int) $_POST['capacidad_aire_id'][$i] : null;
            $modelo_id = !empty($_POST['modelo_aire_id'][$i]) ? (int) $_POST['modelo_aire_id'][$i] : null;
            $ubicacion = trim($_POST['ubicacion_aire'][$i] ?? '');
            $observaciones_aire = trim($_POST['observaciones_aire'][$i] ?? '');
            
            // Solo insertar si al menos tiene marca
            if ($marca_id) {
                $stmt_detalle = $pdo->prepare("INSERT INTO detalle_aires_informe 
                    (informe_id, marca_aire_id, capacidad_aire_id, modelo_aire_id, ubicacion, observaciones) 
                    VALUES (?, ?, ?, ?, ?, ?)");
                
                if ($stmt_detalle->execute([$informe_id, $marca_id, $capacidad_id, $modelo_id, $ubicacion, $observaciones_aire])) {
                    $aires_adicionales++;
                }
            }
        }
    }
    
    // Procesar imágenes subidas
    $imagenes_subidas = 0;
    if (isset($_FILES['imagenes']) && !empty($_FILES['imagenes']['name'][0])) {
        // Crear directorio si no existe
        $upload_dir = "uploads/informes/$informe_id";
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Crear tabla de imágenes si no existe
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS imagenes_informe (
                id INT AUTO_INCREMENT PRIMARY KEY,
                informe_id INT NOT NULL,
                nombre_archivo VARCHAR(255) NOT NULL,
                nombre_original VARCHAR(255) NOT NULL,
                descripcion TEXT,
                orden_imagen INT DEFAULT 1,
                fecha_subida DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
        } catch (Exception $e) {
            // Tabla ya existe
        }
        
        $total_imagenes = count($_FILES['imagenes']['name']);
        
        for ($i = 0; $i < $total_imagenes; $i++) {
            if ($_FILES['imagenes']['error'][$i] === UPLOAD_ERR_OK) {
                $nombre_original = $_FILES['imagenes']['name'][$i];
                $tmp_name = $_FILES['imagenes']['tmp_name'][$i];
                $descripcion = $_POST['descripciones_imagenes'][$i] ?? '';
                
                // Validar tipo de archivo
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $file_type = mime_content_type($tmp_name);
                
                if (!in_array($file_type, $allowed_types)) {
                    continue; // Saltar archivos no válidos
                }
                
                // Validar tamaño (5MB máximo)
                if ($_FILES['imagenes']['size'][$i] > 5 * 1024 * 1024) {
                    continue; // Saltar archivos muy grandes
                }
                
                // Generar nombre único
                $extension = pathinfo($nombre_original, PATHINFO_EXTENSION);
                $nombre_archivo = "img_{$informe_id}_{$i}_" . time() . ".$extension";
                $ruta_completa = "$upload_dir/$nombre_archivo";
                
                // Mover archivo
                if (move_uploaded_file($tmp_name, $ruta_completa)) {
                    // Guardar en base de datos
                    $stmt_imagen = $pdo->prepare("INSERT INTO imagenes_informe 
                        (informe_id, nombre_archivo, nombre_original, descripcion, orden_imagen) 
                        VALUES (?, ?, ?, ?, ?)");
                    
                    if ($stmt_imagen->execute([$informe_id, $nombre_archivo, $nombre_original, $descripcion, $i + 1])) {
                        $imagenes_subidas++;
                    }
                }
            }
        }
    }
    
    // Mensaje de éxito
    $total_aires = 1 + $aires_adicionales;
    $mensaje_success = "Informe creado correctamente con ID: $informe_id";
    
    if ($total_aires > 1) {
        $mensaje_success .= " ($total_aires aires acondicionados)";
    }
    
    if ($imagenes_subidas > 0) {
        $mensaje_success .= " ($imagenes_subidas imágenes subidas)";
    }
    
    header("Location: informes.php?success=" . urlencode($mensaje_success));
    exit;
    
} catch (Exception $e) {
    error_log("Error en procesar_informe.php: " . $e->getMessage());
    header('Location: informes.php?error=' . urlencode("Error al procesar: " . $e->getMessage()));
    exit;
}
?>