<?php
// Habilitar TODOS los errores para ver qué está pasando
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<!DOCTYPE html>";
echo "<html><head><title>Debug Simple</title></head><body>";
echo "<h1>🔍 Debug Simple - SERVIPROCA</h1>";

// Mostrar información básica
echo "<p><strong>Fecha/Hora:</strong> " . date('Y-m-d H:i:s') . "</p>";
echo "<p><strong>Método:</strong> " . $_SERVER['REQUEST_METHOD'] . "</p>";

// Verificar si es POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<p>✅ Datos POST recibidos</p>";
    
    // Mostrar todos los datos POST
    echo "<h3>📦 Datos enviados:</h3>";
    echo "<pre style='background: #f0f0f0; padding: 10px; border: 1px solid #ccc;'>";
    print_r($_POST);
    echo "</pre>";
    
    // Verificar datos específicos
    echo "<h3>🔍 Verificación de campos:</h3>";
    $campos = ['cliente_id', 'titulo', 'descripcion', 'estado_pago'];
    
    foreach ($campos as $campo) {
        if (isset($_POST[$campo])) {
            echo "<p>✅ $campo: " . htmlspecialchars($_POST[$campo]) . "</p>";
        } else {
            echo "<p>❌ $campo: NO EXISTE</p>";
        }
    }
    
} else {
    echo "<p>⚠️ No hay datos POST - Acceso directo al archivo</p>";
    echo "<p><a href='informes.php'>← Ir a Informes</a></p>";
}

// Verificar archivos importantes
echo "<h3>📁 Verificación de archivos:</h3>";

$archivos = ['config.php', 'procesar_informe.php'];
foreach ($archivos as $archivo) {
    if (file_exists($archivo)) {
        echo "<p>✅ $archivo existe</p>";
    } else {
        echo "<p>❌ $archivo NO existe</p>";
    }
}

// Verificar conexión a base de datos
echo "<h3>🗄️ Verificación de base de datos:</h3>";
try {
    if (file_exists('config.php')) {
        require_once 'config.php';
        echo "<p>✅ config.php cargado</p>";
        
        $pdo = conectarDB();
        echo "<p>✅ Conexión a base de datos exitosa</p>";
        
        // Verificar tabla informes
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM informes");
        $total = $stmt->fetch()['total'];
        echo "<p>✅ Tabla informes accesible ($total registros)</p>";
        
    } else {
        echo "<p>❌ config.php no encontrado</p>";
    }
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>📋 Instrucciones:</h3>";
echo "<ol>";
echo "<li><strong>Cambiar el action del formulario temporalmente:</strong><br>";
echo "En informes.php, busca: <code>&lt;form action=\"procesar_informe.php\"</code><br>";
echo "Cámbialo por: <code>&lt;form action=\"debug_simple.php\"</code></li>";
echo "<li><strong>Llenar el formulario</strong> y hacer clic en 'Guardar Informe'</li>";
echo "<li><strong>Ver qué datos llegan</strong> aquí</li>";
echo "</ol>";

echo "<p><a href='informes.php'>← Volver a Informes</a></p>";
echo "</body></html>";
?>