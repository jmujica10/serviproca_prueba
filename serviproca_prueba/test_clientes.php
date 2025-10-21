<?php
require_once 'config.php';

echo "<h3>Prueba de Clientes en la Base de Datos</h3>";

try {
    $pdo = conectarDB();
    echo "<p>✅ Conexión a base de datos exitosa</p>";
    
    // Verificar estructura de la tabla
    echo "<h4>Estructura de la tabla clientes:</h4>";
    $stmt = $pdo->query("DESCRIBE clientes");
    $campos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($campos as $campo) {
        echo "<tr>";
        echo "<td>{$campo['Field']}</td>";
        echo "<td>{$campo['Type']}</td>";
        echo "<td>{$campo['Null']}</td>";
        echo "<td>{$campo['Key']}</td>";
        echo "<td>{$campo['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Contar total de clientes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes");
    $total = $stmt->fetch()['total'];
    echo "<h4>Total de clientes: $total</h4>";
    
    // Mostrar todos los clientes
    echo "<h4>Lista de clientes:</h4>";
    $stmt = $pdo->query("SELECT id, nombre, telefono, activo FROM clientes ORDER BY id");
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($clientes) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Teléfono</th><th>Activo</th></tr>";
        foreach ($clientes as $cliente) {
            echo "<tr>";
            echo "<td>{$cliente['id']}</td>";
            echo "<td>{$cliente['nombre']}</td>";
            echo "<td>{$cliente['telefono']}</td>";
            echo "<td>{$cliente['activo']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>❌ No hay clientes en la base de datos</p>";
        echo "<p>Deberías crear algunos clientes primero en el módulo de Clientes</p>";
    }
    
    // Verificar valores del campo activo
    echo "<h4>Valores únicos en el campo 'activo':</h4>";
    $stmt = $pdo->query("SELECT DISTINCT activo, COUNT(*) as cantidad FROM clientes GROUP BY activo");
    $valores_activo = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($valores_activo as $valor) {
        echo "<p>Valor: '{$valor['activo']}' - Cantidad: {$valor['cantidad']}</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='informes.php'>← Volver a Informes</a> | <a href='clientes.php'>Ir a Clientes</a></p>";
?>