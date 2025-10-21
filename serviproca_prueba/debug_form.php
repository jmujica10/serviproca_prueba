<?php
require_once 'config.php';

echo "<h2>🔍 Debug del Formulario de Informe</h2>";
echo "<style>
    .success { background: #d4edda; padding: 10px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; padding: 10px; border: 1px solid #bee5eb; border-radius: 5px; margin: 10px 0; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow: auto; }
</style>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<div class='success'>✅ Datos recibidos por POST</div>";
    
    echo "<h3>📋 Datos generales:</h3>";
    echo "<pre>";
    foreach ($_POST as $key => $value) {
        if (!is_array($value)) {
            echo "$key: " . htmlspecialchars($value) . "\n";
        }
    }
    echo "</pre>";
    
    echo "<h3>❄️ Datos de aires acondicionados (arrays):</h3>";
    $arrays_aires = ['marca_aire_id', 'capacidad_aire_id', 'modelo_aire_id', 'ubicacion_aire', 'observaciones_aire'];
    
    foreach ($arrays_aires as $array_name) {
        if (isset($_POST[$array_name]) && is_array($_POST[$array_name])) {
            echo "<h4>$array_name:</h4>";
            echo "<pre>";
            print_r($_POST[$array_name]);
            echo "</pre>";
        } else {
            echo "<div class='error'>❌ $array_name no es un array o no existe</div>";
        }
    }
    
    echo "<h3>🔄 Simulación de procesamiento:</h3>";
    
    // Validar campos obligatorios
    $errores = [];
    if (empty($_POST['cliente_id'])) $errores[] = "cliente_id vacío";
    if (empty($_POST['titulo'])) $errores[] = "titulo vacío";
    if (empty($_POST['tipo_informe'])) $errores[] = "tipo_informe vacío";
    if (empty($_POST['fecha_informe'])) $errores[] = "fecha_informe vacío";
    if (empty($_POST['descripcion'])) $errores[] = "descripcion vacío";
    
    if ($errores) {
        echo "<div class='error'>❌ Errores encontrados:<br>" . implode("<br>", $errores) . "</div>";
    } else {
        echo "<div class='success'>✅ Todos los campos obligatorios están completos</div>";
        
        // Mostrar cómo se procesarían los aires
        if (isset($_POST['marca_aire_id']) && is_array($_POST['marca_aire_id'])) {
            echo "<h4>🔧 Aires que se procesarían:</h4>";
            $marcas = $_POST['marca_aire_id'];
            $capacidades = $_POST['capacidad_aire_id'] ?? [];
            $modelos = $_POST['modelo_aire_id'] ?? [];
            $ubicaciones = $_POST['ubicacion_aire'] ?? [];
            $observaciones_aires = $_POST['observaciones_aire'] ?? [];
            
            for ($i = 0; $i < count($marcas); $i++) {
                echo "<div class='info'>";
                echo "<strong>Aire #" . ($i + 1) . ":</strong><br>";
                echo "Marca ID: " . ($marcas[$i] ?: 'No seleccionada') . "<br>";
                echo "Capacidad ID: " . ($capacidades[$i] ?? 'No seleccionada') . "<br>";
                echo "Modelo ID: " . ($modelos[$i] ?? 'No seleccionado') . "<br>";
                echo "Ubicación: " . ($ubicaciones[$i] ?? 'No especificada') . "<br>";
                echo "Observaciones: " . ($observaciones_aires[$i] ?? 'Ninguna') . "<br>";
                echo "</div>";
            }
        }
    }
    
    echo "<h3>📝 SQL que se ejecutaría:</h3>";
    echo "<pre>";
    echo "INSERT INTO informes (cliente_id, titulo, tipo_informe, fecha_informe, duracion_trabajo, descripcion, recursos_necesarios, marca_aire_id, capacidad_aire_id, modelo_aire_id, observaciones, estado, usuario_id) VALUES (\n";
    echo "  " . ($_POST['cliente_id'] ?? 'NULL') . ",\n";
    echo "  '" . ($_POST['titulo'] ?? '') . "',\n";
    echo "  '" . ($_POST['tipo_informe'] ?? '') . "',\n";
    echo "  '" . ($_POST['fecha_informe'] ?? '') . "',\n";
    echo "  '" . ($_POST['duracion_trabajo'] ?? '') . "',\n";
    echo "  '" . ($_POST['descripcion'] ?? '') . "',\n";
    echo "  '" . ($_POST['recursos_necesarios'] ?? '') . "',\n";
    echo "  " . ($_POST['marca_aire_id'][0] ?? 'NULL') . ",\n";
    echo "  " . ($_POST['capacidad_aire_id'][0] ?? 'NULL') . ",\n";
    echo "  " . ($_POST['modelo_aire_id'][0] ?? 'NULL') . ",\n";
    echo "  '" . ($_POST['observaciones'] ?? '') . "',\n";
    echo "  '" . ($_POST['estado'] ?? '') . "',\n";
    echo "  " . ($_SESSION['usuario_id'] ?? 'NULL') . "\n";
    echo ");";
    echo "</pre>";
    
} else {
    echo "<div class='info'>ℹ️ No hay datos POST. Este archivo debe recibir datos del formulario.</div>";
    echo "<p>Para usar este debug:</p>";
    echo "<ol>";
    echo "<li>Cambia temporalmente el action del formulario en informes.php de 'procesar_informe.php' a 'debug_form.php'</li>";
    echo "<li>Llena el formulario y haz clic en 'Guardar Informe'</li>";
    echo "<li>Verás exactamente qué datos se están enviando</li>";
    echo "<li>Luego cambia de vuelta el action a 'procesar_informe.php'</li>";
    echo "</ol>";
}

echo "<hr>";
echo "<div style='margin: 20px 0;'>";
echo "<a href='informes.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>← Volver a Informes</a>";
echo "</div>";
?>