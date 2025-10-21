<?php
require_once 'config.php';

echo "<h2>🔍 Diagnóstico de Clientes - SERVIPROCA</h2>";
echo "<style>
    .success { background: #d4edda; padding: 10px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; padding: 10px; border: 1px solid #bee5eb; border-radius: 5px; margin: 10px 0; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>";

try {
    $pdo = conectarDB();
    echo "<div class='success'>✅ Conexión a base de datos exitosa</div>";
    
    // 1. Verificar estructura de la tabla
    echo "<h3>1. Estructura de la tabla clientes:</h3>";
    $stmt = $pdo->query("DESCRIBE clientes");
    $campos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Default</th></tr>";
    foreach ($campos as $campo) {
        echo "<tr><td>{$campo['Field']}</td><td>{$campo['Type']}</td><td>{$campo['Null']}</td><td>{$campo['Default']}</td></tr>";
    }
    echo "</table>";
    
    // 2. Contar total de clientes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes");
    $total = $stmt->fetch()['total'];
    echo "<h3>2. Total de clientes en la base de datos: <strong>$total</strong></h3>";
    
    if ($total == 0) {
        echo "<div class='error'>❌ No hay clientes en la base de datos. Esto explica por qué el dropdown está vacío.</div>";
        echo "<p><a href='clientes.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Ir a crear clientes</a></p>";
    } else {
        // 3. Mostrar todos los clientes
        echo "<h3>3. Lista completa de clientes:</h3>";
        $stmt = $pdo->query("SELECT id, nombre, telefono, activo FROM clientes ORDER BY id");
        $todos_clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Teléfono</th><th>Activo</th><th>Estado</th></tr>";
        foreach ($todos_clientes as $cliente) {
            $estado_texto = $cliente['activo'] == 1 ? '✅ Activo' : '❌ Inactivo';
            $color = $cliente['activo'] == 1 ? '#d4edda' : '#f8d7da';
            echo "<tr style='background: $color;'>";
            echo "<td>{$cliente['id']}</td>";
            echo "<td>{$cliente['nombre']}</td>";
            echo "<td>{$cliente['telefono']}</td>";
            echo "<td>{$cliente['activo']}</td>";
            echo "<td>$estado_texto</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // 4. Probar la consulta que usa informes.php
        echo "<h3>4. Probando la consulta exacta de informes.php:</h3>";
        echo "<div class='info'><strong>Consulta:</strong> SELECT id, nombre FROM clientes WHERE activo = 1 ORDER BY nombre</div>";
        
        $stmt = $pdo->query("SELECT id, nombre FROM clientes WHERE activo = 1 ORDER BY nombre");
        $clientes_activos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p><strong>Clientes encontrados con esta consulta: " . count($clientes_activos) . "</strong></p>";
        
        if (count($clientes_activos) > 0) {
            echo "<div class='success'>✅ Se encontraron clientes activos. El dropdown DEBERÍA funcionar.</div>";
            echo "<table>";
            echo "<tr><th>ID</th><th>Nombre</th></tr>";
            foreach ($clientes_activos as $cliente) {
                echo "<tr><td>{$cliente['id']}</td><td>{$cliente['nombre']}</td></tr>";
            }
            echo "</table>";
        } else {
            echo "<div class='error'>❌ No hay clientes activos (activo = 1). Esto explica el problema.</div>";
            
            // Contar clientes inactivos
            $stmt = $pdo->query("SELECT COUNT(*) as inactivos FROM clientes WHERE activo = 0 OR activo IS NULL");
            $inactivos = $stmt->fetch()['inactivos'];
            
            if ($inactivos > 0) {
                echo "<p>Hay <strong>$inactivos</strong> cliente(s) inactivo(s). Necesitas activarlos:</p>";
                echo "<form method='POST'>";
                echo "<button type='submit' name='activar_todos' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>✅ Activar Todos los Clientes</button>";
                echo "</form>";
            }
        }
        
        // 5. Simular el dropdown de informes.php
        echo "<h3>5. Simulación del dropdown de informes.php:</h3>";
        echo "<select style='width: 300px; padding: 5px;'>";
        echo "<option value=''>Seleccionar cliente...</option>";
        foreach ($clientes_activos as $cliente) {
            echo "<option value='{$cliente['id']}'>" . htmlspecialchars($cliente['nombre']) . "</option>";
        }
        echo "</select>";
        
        if (count($clientes_activos) == 0) {
            echo "<p style='color: red;'><strong>↑ Este dropdown está vacío porque no hay clientes activos</strong></p>";
        }
    }
    
    // Procesar activación
    if (isset($_POST['activar_todos'])) {
        $stmt = $pdo->query("UPDATE clientes SET activo = 1 WHERE activo = 0 OR activo IS NULL");
        $actualizados = $stmt->rowCount();
        
        if ($actualizados > 0) {
            echo "<div class='success'>✅ $actualizados cliente(s) activado(s). <strong>Recarga esta página para ver los cambios.</strong></div>";
            echo "<script>setTimeout(function(){ window.location.reload(); }, 2000);</script>";
        }
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
}

echo "<hr>";
echo "<h3>📋 Acciones recomendadas:</h3>";
echo "<div style='margin: 20px 0;'>";
echo "<a href='informes.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>← Probar Informes</a>";
echo "<a href='clientes.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Gestionar Clientes</a>";
echo "</div>";
?>