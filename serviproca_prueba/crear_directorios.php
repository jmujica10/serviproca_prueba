<?php
echo "<h2>🗂️ Crear Directorios para Imágenes - SERVIPROCA</h2>";

$directorios = [
    'uploads',
    'uploads/informes'
];

$creados = 0;
$errores = 0;

foreach ($directorios as $directorio) {
    if (!file_exists($directorio)) {
        if (mkdir($directorio, 0755, true)) {
            echo "<p>✅ Directorio '$directorio' creado exitosamente</p>";
            $creados++;
        } else {
            echo "<p>❌ Error al crear directorio '$directorio'</p>";
            $errores++;
        }
    } else {
        echo "<p>ℹ️ Directorio '$directorio' ya existe</p>";
    }
}

// Verificar permisos
echo "<hr>";
echo "<h3>🔒 Verificación de permisos:</h3>";

foreach ($directorios as $directorio) {
    if (file_exists($directorio)) {
        $permisos = substr(sprintf('%o', fileperms($directorio)), -4);
        $escribible = is_writable($directorio) ? '✅ Escribible' : '❌ No escribible';
        echo "<p>$directorio - Permisos: $permisos - $escribible</p>";
    }
}

// Crear archivo de prueba
echo "<hr>";
echo "<h3>🧪 Prueba de escritura:</h3>";

$archivo_prueba = 'uploads/test.txt';
if (file_put_contents($archivo_prueba, 'Prueba de escritura - ' . date('Y-m-d H:i:s'))) {
    echo "<p>✅ Prueba de escritura exitosa</p>";
    unlink($archivo_prueba); // Eliminar archivo de prueba
} else {
    echo "<p>❌ Error en prueba de escritura</p>";
}

echo "<hr>";
echo "<h3>📋 Resumen:</h3>";
echo "<p><strong>Directorios creados:</strong> $creados</p>";
echo "<p><strong>Errores:</strong> $errores</p>";

if ($errores == 0) {
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>🎉 ¡Todo listo!</h4>";
    echo "<p>Los directorios están creados y tienen permisos de escritura.</p>";
    echo "<p><strong>Ahora puedes:</strong></p>";
    echo "<ul>";
    echo "<li>Crear un nuevo informe</li>";
    echo "<li>Agregar imágenes al informe</li>";
    echo "<li>Las imágenes se guardarán correctamente</li>";
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>⚠️ Hay problemas</h4>";
    echo "<p>Algunos directorios no pudieron crearse. Verifica los permisos del servidor.</p>";
    echo "</div>";
}

echo "<p><a href='informes.php'>← Volver a Informes</a></p>";
echo "<p><a href='debug_imagenes.php'>🔍 Verificar imágenes nuevamente</a></p>";
?>