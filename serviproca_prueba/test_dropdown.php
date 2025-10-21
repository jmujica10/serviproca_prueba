<?php
require_once 'config.php';

echo "<h2>🧪 Prueba del Dropdown de Clientes</h2>";
echo "<style>
    .success { background: #d4edda; padding: 10px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; padding: 10px; border: 1px solid #bee5eb; border-radius: 5px; margin: 10px 0; }
</style>";

try {
    $pdo = conectarDB();
    echo "<div class='success'>✅ Conexión exitosa</div>";
    
    // Exactamente la misma consulta que usa informes.php
    echo "<h3>Ejecutando la consulta exacta de informes.php:</h3>";
    echo "<div class='info'><code>SELECT id, nombre FROM clientes WHERE activo = 1 ORDER BY nombre</code></div>";
    
    $stmt = $pdo->query("SELECT id, nombre FROM clientes WHERE activo = 1 ORDER BY nombre");
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Clientes encontrados: " . count($clientes) . "</strong></p>";
    
    // Mostrar el array completo
    echo "<h4>Array de clientes (como lo ve PHP):</h4>";
    echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 5px; overflow: auto;'>";
    print_r($clientes);
    echo "</pre>";
    
    // Crear el dropdown exacto
    echo "<h3>Dropdown generado (igual que en informes.php):</h3>";
    echo "<select class='form-select' name='cliente_id' style='width: 100%; padding: 10px; font-size: 16px;' required>";
    echo "<option value=''>Seleccionar cliente...</option>";
    
    foreach ($clientes as $cliente) {
        echo "<option value='" . $cliente['id'] . "'>" . htmlspecialchars($cliente['nombre']) . "</option>";
        echo "<!-- Debug: ID=" . $cliente['id'] . ", Nombre=" . $cliente['nombre'] . " -->\n";
    }
    echo "</select>";
    
    // Generar el código HTML/JavaScript para copiar
    echo "<h3>Código HTML generado:</h3>";
    echo "<textarea style='width: 100%; height: 200px; font-family: monospace;'>";
    echo "<select class='form-select' name='cliente_id' required>\n";
    echo "    <option value=''>Seleccionar cliente...</option>\n";
    foreach ($clientes as $cliente) {
        echo "    <option value='" . $cliente['id'] . "'>" . htmlspecialchars($cliente['nombre']) . "</option>\n";
    }
    echo "</select>";
    echo "</textarea>";
    
    // Test con JavaScript
    echo "<h3>Test interactivo:</h3>";
    echo "<p>Selecciona un cliente del dropdown de arriba para verificar que funciona:</p>";
    echo "<script>
    document.querySelector('select[name=\"cliente_id\"]').addEventListener('change', function() {
        if (this.value) {
            alert('Cliente seleccionado: ID=' + this.value + ', Texto=' + this.options[this.selectedIndex].text);
        }
    });
    </script>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
}

echo "<hr>";
echo "<div style='margin: 20px 0;'>";
echo "<a href='informes.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>← Ir a Informes</a>";
echo "<a href='debug_clientes.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Diagnóstico Completo</a>";
echo "</div>";

echo "<div class='info'>";
echo "<h4>🔧 Si el dropdown de arriba funciona pero el de informes.php no:</h4>";
echo "<ol>";
echo "<li><strong>Problema de cache:</strong> Presiona Ctrl+F5 en informes.php</li>";
echo "<li><strong>Código diferente:</strong> El informes.php puede tener código desactualizado</li>";
echo "<li><strong>Error de JavaScript:</strong> Verifica la consola del navegador (F12)</li>";
echo "<li><strong>Archivo equivocado:</strong> Asegúrate de estar editando el informes.php correcto</li>";
echo "</ol>";
echo "</div>";
?>