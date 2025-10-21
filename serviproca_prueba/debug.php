<?php
// Activar reporte de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h1>Test de PHP</h1>";
echo "PHP está funcionando correctamente<br>";
echo "Versión PHP: " . phpversion() . "<br>";
echo "Fecha actual: " . date('Y-m-d H:i:s') . "<br>";

// Test de conexión a MySQL
try {
    $pdo = new PDO("mysql:host=localhost;dbname=sv_db;charset=utf8", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<span style='color: green;'>✓ Conexión a base de datos exitosa</span><br>";
} catch(PDOException $e) {
    echo "<span style='color: red;'>✗ Error de conexión: " . $e->getMessage() . "</span><br>";
}

// Verificar archivos
$archivos = ['config.php', 'index.php', 'login.php'];
foreach ($archivos as $archivo) {
    if (file_exists($archivo)) {
        echo "<span style='color: green;'>✓ $archivo existe</span><br>";
    } else {
        echo "<span style='color: red;'>✗ $archivo NO existe</span><br>";
    }
}

phpinfo();
?>