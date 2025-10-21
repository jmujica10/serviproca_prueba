<?php
// Archivo temporal para probar si gestionar_productos.php funciona
require_once 'config.php';

echo "<h3>Test de productos:</h3>";

try {
    $pdo = conectarDB();
    
    // Verificar si existe la tabla
    echo "<p>1. Verificando tabla productos_servicios...</p>";
    $stmt = $pdo->query("SHOW TABLES LIKE 'productos_servicios'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ Tabla productos_servicios existe</p>";
        
        // Contar registros
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM productos_servicios WHERE activo = 1");
        $total = $stmt->fetch()['total'];
        echo "<p>📊 Total productos activos: $total</p>";
        
        if ($total > 0) {
            // Mostrar algunos productos
            echo "<p>2. Primeros 5 productos:</p>";
            $stmt = $pdo->query("SELECT id, codigo, nombre, precio, tipo FROM productos_servicios WHERE activo = 1 LIMIT 5");
            $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<ul>";
            foreach ($productos as $prod) {
                echo "<li>ID: {$prod['id']} - {$prod['codigo']} - {$prod['nombre']} - \${$prod['precio']} ({$prod['tipo']})</li>";
            }
            echo "</ul>";
            
            // Probar la llamada AJAX
            echo "<p>3. Probando llamada AJAX:</p>";
            
            // Simular la llamada que hace el JavaScript
            $_GET['accion'] = 'obtener_productos';
            
            // Capturar la salida
            ob_start();
            include 'gestionar_productos.php';
            $output = ob_get_clean();
            
            echo "<p>Respuesta de gestionar_productos.php:</p>";
            echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd;'>";
            echo htmlspecialchars($output);
            echo "</pre>";
            
            // Verificar si es JSON válido
            $json = json_decode($output, true);
            if ($json) {
                echo "<p style='color: green;'>✅ JSON válido</p>";
                if (isset($json['success']) && $json['success']) {
                    echo "<p style='color: green;'>✅ Respuesta exitosa</p>";
                    echo "<p>Productos devueltos: " . count($json['data']) . "</p>";
                } else {
                    echo "<p style='color: red;'>❌ Respuesta indica error: " . ($json['message'] ?? 'Sin mensaje') . "</p>";
                }
            } else {
                echo "<p style='color: red;'>❌ No es JSON válido</p>";
            }
        } else {
            echo "<p style='color: orange;'>⚠️ No hay productos en la tabla</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Tabla productos_servicios no existe</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><strong>Instrucciones:</strong></p>";
echo "<ol>";
echo "<li>Ejecuta este archivo en tu navegador: <code>http://localhost/tu_proyecto/test_productos.php</code></li>";
echo "<li>Revisa los resultados y dime qué sale</li>";
echo "<li>Si hay errores, podremos solucionarlos paso a paso</li>";
echo "</ol>";
?>