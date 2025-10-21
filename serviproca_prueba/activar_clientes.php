<?php
require_once 'config.php';

echo "<h3>Activar Clientes - SERVIPROCA</h3>";

try {
    $pdo = conectarDB();
    
    // Ver estado actual de los clientes
    echo "<h4>Estado actual de los clientes:</h4>";
    $stmt = $pdo->query("SELECT id, nombre, telefono, activo FROM clientes ORDER BY id");
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($clientes) > 0) {
        echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>";
        echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Nombre</th><th>Teléfono</th><th>Estado</th></tr>";
        foreach ($clientes as $cliente) {
            $estado = $cliente['activo'] == 1 ? '✅ Activo' : '❌ Inactivo';
            $color = $cliente['activo'] == 1 ? '#d4edda' : '#f8d7da';
            echo "<tr style='background: $color;'>";
            echo "<td>{$cliente['id']}</td>";
            echo "<td>{$cliente['nombre']}</td>";
            echo "<td>{$cliente['telefono']}</td>";
            echo "<td>$estado</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Contar clientes inactivos
        $stmt = $pdo->query("SELECT COUNT(*) as inactivos FROM clientes WHERE activo = 0 OR activo IS NULL");
        $inactivos = $stmt->fetch()['inactivos'];
        
        if ($inactivos > 0) {
            echo "<div style='background: #fff3cd; padding: 15px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 10px 0;'>";
            echo "<h4>⚠️ Hay $inactivos cliente(s) inactivo(s)</h4>";
            echo "<p>Esto puede ser la razón por la que no aparecen en el dropdown de informes.</p>";
            echo "</div>";
            
            // Formulario para activar todos
            echo "<form method='POST' style='margin: 20px 0;'>";
            echo "<button type='submit' name='activar_todos' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>";
            echo "✅ Activar Todos los Clientes";
            echo "</button>";
            echo "</form>";
        } else {
            echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 10px 0;'>";
            echo "<h4>✅ Todos los clientes están activos</h4>";
            echo "<p>Los clientes deberían aparecer correctamente en el dropdown de informes.</p>";
            echo "</div>";
        }
        
    } else {
        echo "<div style='background: #f8d7da; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>❌ No hay clientes en la base de datos</h4>";
        echo "<p>Necesitas crear algunos clientes primero.</p>";
        echo "<a href='clientes.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Ir a Crear Clientes</a>";
        echo "</div>";
    }
    
    // Procesar activación
    if (isset($_POST['activar_todos'])) {
        $stmt = $pdo->query("UPDATE clientes SET activo = 1 WHERE activo = 0 OR activo IS NULL");
        $actualizados = $stmt->rowCount();
        
        if ($actualizados > 0) {
            echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 10px 0;'>";
            echo "<h4>✅ Éxito: $actualizados cliente(s) activado(s)</h4>";
            echo "<p>Ahora todos los clientes deberían aparecer en el dropdown de informes.</p>";
            echo "</div>";
            
            // Refrescar la página para mostrar cambios
            echo "<script>setTimeout(function(){ window.location.reload(); }, 2000);</script>";
        }
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px 0;'>";
    echo "<h4>❌ Error: " . $e->getMessage() . "</h4>";
    echo "</div>";
}

echo "<hr>";
echo "<div style='margin: 20px 0;'>";
echo "<a href='informes.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>← Volver a Informes</a>";
echo "<a href='clientes.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Gestionar Clientes</a>";
echo "</div>";
?>