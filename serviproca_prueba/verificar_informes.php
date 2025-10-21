<?php
echo "<h2>🔍 Verificación del archivo informes.php</h2>";

$archivo_informes = 'informes.php';

if (file_exists($archivo_informes)) {
    echo "<div style='background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "✅ El archivo informes.php existe<br>";
    echo "📅 Última modificación: " . date('Y-m-d H:i:s', filemtime($archivo_informes));
    echo "</div>";
    
    // Leer el contenido del archivo
    $contenido = file_get_contents($archivo_informes);
    
    // Verificar si tiene la consulta correcta
    if (strpos($contenido, 'SELECT id, nombre FROM clientes WHERE activo = 1') !== false) {
        echo "<div style='background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "✅ El archivo contiene la consulta correcta de clientes";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "❌ El archivo NO contiene la consulta correcta de clientes<br>";
        echo "Esto significa que el archivo no está actualizado.";
        echo "</div>";
    }
    
    // Verificar si tiene los dropdowns de aires
    if (strpos($contenido, 'marca_aire_select') !== false) {
        echo "<div style='background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "✅ El archivo contiene los dropdowns de aires acondicionados";
        echo "</div>";
    } else {
        echo "<div style='background: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "⚠️ El archivo NO contiene los dropdowns de aires acondicionados<br>";
        echo "Puede ser una versión antigua.";
        echo "</div>";
    }
    
    // Buscar líneas específicas problemáticas
    $lineas = explode("\n", $contenido);
    $linea_clientes = -1;
    
    foreach ($lineas as $num => $linea) {
        if (strpos($linea, 'SELECT id, nombre FROM clientes') !== false) {
            $linea_clientes = $num + 1;
            break;
        }
    }
    
    if ($linea_clientes > 0) {
        echo "<div style='background: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "📍 Consulta de clientes encontrada en la línea: $linea_clientes<br>";
        echo "<code>" . htmlspecialchars(trim($lineas[$linea_clientes - 1])) . "</code>";
        echo "</div>";
    }
    
} else {
    echo "<div style='background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "❌ El archivo informes.php NO existe en este directorio";
    echo "</div>";
}

echo "<hr>";
echo "<h3>🔧 Acciones recomendadas:</h3>";
echo "<ol>";
echo "<li><strong>Si el archivo está desactualizado:</strong> Reemplázalo con el código completo que te proporcioné</li>";
echo "<li><strong>Si está actualizado:</strong> Es un problema de cache del navegador</li>";
echo "<li><strong>Si no existe:</strong> Crea el archivo con el código completo</li>";
echo "</ol>";

echo "<div style='margin: 20px 0;'>";
echo "<a href='informes.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Probar Informes</a>";
echo "<a href='test_dropdown.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test Dropdown</a>";
echo "</div>";
?>