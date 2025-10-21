<?php
require_once 'config.php';

echo "<h2>🔍 Diagnóstico Completo - Informes y Clientes</h2>";
echo "<style>
    .success { background: #d4edda; padding: 10px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; padding: 10px; border: 1px solid #bee5eb; border-radius: 5px; margin: 10px 0; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow: auto; }
</style>";

try {
    $pdo = conectarDB();
    echo "<div class='success'>✅ Conexión exitosa</div>";
    
    // 1. Verificar informes
    echo "<h3>1. Diagnóstico de Informes</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM informes");
    $total_informes = $stmt->fetch()['total'];
    echo "<p><strong>Total de informes en la base de datos: $total_informes</strong></p>";
    
    if ($total_informes > 0) {
        echo "<h4>Lista de informes existentes:</h4>";
        $stmt = $pdo->query("SELECT id, titulo, tipo_informe, fecha_informe, estado, cliente_id FROM informes ORDER BY id DESC");
        $informes_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table>";
        echo "<tr><th>ID</th><th>Título</th><th>Tipo</th><th>Fecha</th><th>Estado</th><th>Cliente ID</th></tr>";
        foreach ($informes_raw as $inf) {
            echo "<tr>";
            echo "<td>{$inf['id']}</td>";
            echo "<td>" . htmlspecialchars($inf['titulo']) . "</td>";
            echo "<td>{$inf['tipo_informe']}</td>";
            echo "<td>{$inf['fecha_informe']}</td>";
            echo "<td>{$inf['estado']}</td>";
            echo "<td>{$inf['cliente_id']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Probar la consulta exacta de informes.php
        echo "<h4>Probando consulta completa de informes.php:</h4>";
        $sql = "SELECT i.*, c.nombre as cliente_nombre, u.nombre as usuario_nombre,
                       m.nombre as marca_aire, cap.capacidad as capacidad_aire, 
                       mod.nombre as modelo_aire
                FROM informes i 
                LEFT JOIN clientes c ON i.cliente_id = c.id 
                LEFT JOIN usuarios u ON i.usuario_id = u.id
                LEFT JOIN marcas_aires m ON i.marca_aire_id = m.id
                LEFT JOIN capacidades_aires cap ON i.capacidad_aire_id = cap.id
                LEFT JOIN modelos_aires mod ON i.modelo_aire_id = mod.id
                ORDER BY i.fecha_informe DESC, i.fecha_creacion DESC";
        
        echo "<div class='info'><strong>Consulta:</strong><br><pre>$sql</pre></div>";
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $informes_join = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<p><strong>Resultados con JOIN: " . count($informes_join) . " informes</strong></p>";
            
            if (count($informes_join) > 0) {
                echo "<div class='success'>✅ La consulta funciona correctamente</div>";
                echo "<h5>Primeros 3 resultados:</h5>";
                echo "<table>";
                echo "<tr><th>ID</th><th>Título</th><th>Cliente</th><th>Usuario</th><th>Marca Aire</th></tr>";
                for ($i = 0; $i < min(3, count($informes_join)); $i++) {
                    $inf = $informes_join[$i];
                    echo "<tr>";
                    echo "<td>{$inf['id']}</td>";
                    echo "<td>" . htmlspecialchars($inf['titulo']) . "</td>";
                    echo "<td>" . htmlspecialchars($inf['cliente_nombre'] ?: 'NULL') . "</td>";
                    echo "<td>" . htmlspecialchars($inf['usuario_nombre'] ?: 'NULL') . "</td>";
                    echo "<td>" . htmlspecialchars($inf['marca_aire'] ?: 'NULL') . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            } else {
                echo "<div class='error'>❌ La consulta con JOIN no devuelve resultados</div>";
            }
            
        } catch (Exception $e) {
            echo "<div class='error'>❌ Error en consulta JOIN: " . $e->getMessage() . "</div>";
            echo "<p>Algunas tablas de aires acondicionados pueden no existir.</p>";
        }
        
    } else {
        echo "<div class='error'>❌ No hay informes en la base de datos</div>";
    }
    
    // 2. Verificar clientes
    echo "<h3>2. Diagnóstico de Clientes</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes");
    $total_clientes = $stmt->fetch()['total'];
    echo "<p><strong>Total de clientes en la base de datos: $total_clientes</strong></p>";
    
    if ($total_clientes > 0) {
        // Probar consulta de clientes activos
        $stmt = $pdo->query("SELECT id, nombre, activo FROM clientes WHERE activo = 1 ORDER BY nombre");
        $clientes_activos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p><strong>Clientes activos: " . count($clientes_activos) . "</strong></p>";
        
        if (count($clientes_activos) > 0) {
            echo "<div class='success'>✅ Hay clientes activos disponibles</div>";
            echo "<table>";
            echo "<tr><th>ID</th><th>Nombre</th><th>Activo</th></tr>";
            foreach ($clientes_activos as $cliente) {
                echo "<tr>";
                echo "<td>{$cliente['id']}</td>";
                echo "<td>" . htmlspecialchars($cliente['nombre']) . "</td>";
                echo "<td>{$cliente['activo']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<div class='error'>❌ No hay clientes activos (activo = 1)</div>";
            
            // Mostrar todos los clientes
            $stmt = $pdo->query("SELECT id, nombre, activo FROM clientes ORDER BY id");
            $todos_clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h4>Todos los clientes (incluyendo inactivos):</h4>";
            echo "<table>";
            echo "<tr><th>ID</th><th>Nombre</th><th>Activo</th></tr>";
            foreach ($todos_clientes as $cliente) {
                echo "<tr>";
                echo "<td>{$cliente['id']}</td>";
                echo "<td>" . htmlspecialchars($cliente['nombre']) . "</td>";
                echo "<td>{$cliente['activo']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } else {
        echo "<div class='error'>❌ No hay clientes en la base de datos</div>";
    }
    
    // 3. Verificar tablas de aires
    echo "<h3>3. Diagnóstico de Tablas de Aires Acondicionados</h3>";
    
    $tablas_aires = ['marcas_aires', 'capacidades_aires', 'modelos_aires'];
    foreach ($tablas_aires as $tabla) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM $tabla");
            $total = $stmt->fetch()['total'];
            echo "<p><strong>$tabla:</strong> $total registros</p>";
            
            if ($total > 0) {
                $stmt = $pdo->query("SELECT * FROM $tabla LIMIT 3");
                $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo "<details><summary>Ver primeros registros</summary>";
                echo "<pre>" . print_r($registros, true) . "</pre>";
                echo "</details>";
            }
        } catch (Exception $e) {
            echo "<div class='error'>❌ Tabla $tabla no existe: " . $e->getMessage() . "</div>";
        }
    }
    
    // 4. Verificar estructura de la tabla informes
    echo "<h3>4. Estructura de la tabla informes</h3>";
    try {
        $stmt = $pdo->query("DESCRIBE informes");
        $campos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<table>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Default</th></tr>";
        foreach ($campos as $campo) {
            echo "<tr>";
            echo "<td>{$campo['Field']}</td>";
            echo "<td>{$campo['Type']}</td>";
            echo "<td>{$campo['Null']}</td>";
            echo "<td>{$campo['Default']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } catch (Exception $e) {
        echo "<div class='error'>❌ Error al obtener estructura: " . $e->getMessage() . "</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Error de conexión: " . $e->getMessage() . "</div>";
}

echo "<hr>";
echo "<h3>📋 Resumen de Problemas Detectados:</h3>";
echo "<div style='margin: 20px 0;'>";
echo "<a href='informes.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>← Volver a Informes</a>";
echo "<a href='clientes.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Gestionar Clientes</a>";
echo "</div>";
?>