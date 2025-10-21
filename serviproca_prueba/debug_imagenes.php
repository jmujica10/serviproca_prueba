<?php
require_once 'config.php';

echo "<h2>🔍 Debug de Imágenes - SERVIPROCA</h2>";

try {
    $pdo = conectarDB();
    
    // Verificar si existe la tabla imagenes_informe
    $stmt = $pdo->query("SHOW TABLES LIKE 'imagenes_informe'");
    $tabla_existe = $stmt->rowCount() > 0;
    
    if ($tabla_existe) {
        echo "<p>✅ La tabla imagenes_informe existe</p>";
        
        // Mostrar estructura de la tabla
        $stmt = $pdo->query("DESCRIBE imagenes_informe");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Estructura de la tabla:</h3>";
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>{$column['Field']}</td>";
            echo "<td>{$column['Type']}</td>";
            echo "<td>{$column['Null']}</td>";
            echo "<td>{$column['Key']}</td>";
            echo "<td>{$column['Default']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Contar imágenes
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM imagenes_informe");
        $total = $stmt->fetch()['total'];
        echo "<p><strong>Total de imágenes guardadas:</strong> $total</p>";
        
        if ($total > 0) {
            // Mostrar las imágenes
            $stmt = $pdo->query("SELECT i.*, inf.titulo FROM imagenes_informe i LEFT JOIN informes inf ON i.informe_id = inf.id ORDER BY i.fecha_subida DESC LIMIT 10");
            $imagenes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h3>Últimas 10 imágenes guardadas:</h3>";
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><th>ID</th><th>Informe</th><th>Archivo</th><th>Descripción</th><th>Existe Archivo</th><th>Fecha</th></tr>";
            
            foreach ($imagenes as $img) {
                $ruta = "uploads/informes/{$img['informe_id']}/{$img['nombre_archivo']}";
                $existe = file_exists($ruta) ? '✅ Sí' : '❌ No';
                
                echo "<tr>";
                echo "<td>{$img['id']}</td>";
                echo "<td>#{$img['informe_id']} - {$img['titulo']}</td>";
                echo "<td>{$img['nombre_archivo']}</td>";
                echo "<td>{$img['descripcion']}</td>";
                echo "<td>$existe</td>";
                echo "<td>{$img['fecha_subida']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } else {
        echo "<p>❌ La tabla imagenes_informe NO existe</p>";
        echo "<p><strong>SOLUCIÓN:</strong> Ejecuta este SQL en phpMyAdmin:</p>";
        echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px; border: 1px solid #ddd;'>";
        echo "CREATE TABLE imagenes_informe (
    id INT AUTO_INCREMENT PRIMARY KEY,
    informe_id INT NOT NULL,
    nombre_archivo VARCHAR(255) NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    descripcion TEXT,
    orden_imagen INT DEFAULT 1,
    fecha_subida DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (informe_id) REFERENCES informes(id) ON DELETE CASCADE
);";
        echo "</pre>";
    }
    
    // Verificar directorio uploads
    echo "<hr>";
    echo "<h3>🗂️ Verificación de directorios:</h3>";
    
    $directorios = ['uploads', 'uploads/informes'];
    foreach ($directorios as $dir) {
        if (is_dir($dir)) {
            echo "<p>✅ Directorio '$dir' existe</p>";
            
            if ($dir === 'uploads/informes') {
                $subdirs = glob('uploads/informes/*', GLOB_ONLYDIR);
                echo "<p>Subdirectorios de informes: " . count($subdirs) . "</p>";
                
                if (count($subdirs) > 0) {
                    echo "<ul>";
                    foreach (array_slice($subdirs, 0, 5) as $subdir) {
                        $informe_id = basename($subdir);
                        $archivos = glob("$subdir/*");
                        echo "<li>Informe #$informe_id - " . count($archivos) . " archivos</li>";
                    }
                    echo "</ul>";
                }
            }
        } else {
            echo "<p>❌ Directorio '$dir' NO existe</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='informes.php'>← Volver a Informes</a></p>";
?>
