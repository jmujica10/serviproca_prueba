<?php
// Habilitar visualización de errores para debug
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h2>🔍 Debug del Error 500 - SERVIPROCA</h2>";

try {
    echo "<p>✅ 1. PHP funcionando correctamente</p>";
    
    // Verificar si viene de POST
    echo "<p>📥 2. Método de envío: " . $_SERVER['REQUEST_METHOD'] . "</p>";
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo "<p>✅ 3. Datos POST recibidos</p>";
        echo "<pre>Datos POST:\n";
        print_r($_POST);
        echo "</pre>";
        
        // Verificar archivo config.php
        if (file_exists('config.php')) {
            echo "<p>✅ 4. Archivo config.php existe</p>";
            
            try {
                require_once 'config.php';
                echo "<p>✅ 5. Config.php cargado correctamente</p>";
                
                // Verificar función requireLogin
                if (function_exists('requireLogin')) {
                    echo "<p>✅ 6. Función requireLogin existe</p>";
                } else {
                    echo "<p>❌ 6. Función requireLogin NO existe</p>";
                }
                
                // Verificar función conectarDB
                if (function_exists('conectarDB')) {
                    echo "<p>✅ 7. Función conectarDB existe</p>";
                    
                    try {
                        $pdo = conectarDB();
                        echo "<p>✅ 8. Conexión a base de datos exitosa</p>";
                        
                        // Verificar estructura de tabla informes
                        $stmt = $pdo->query("DESCRIBE informes");
                        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
                        echo "<p>✅ 9. Tabla informes existe</p>";
                        echo "<pre>Columnas de informes:\n";
                        print_r($columns);
                        echo "</pre>";
                        
                        // Verificar si existen las columnas de pago
                        $columnasRequeridas = ['estado_pago', 'tipo_pago', 'monto_pendiente', 'fecha_pago', 'notas_pago'];
                        $columnasFaltantes = [];
                        
                        foreach ($columnasRequeridas as $columna) {
                            if (!in_array($columna, $columns)) {
                                $columnasFaltantes[] = $columna;
                            }
                        }
                        
                        if (empty($columnasFaltantes)) {
                            echo "<p>✅ 10. Todas las columnas de pago existen</p>";
                        } else {
                            echo "<p>❌ 10. Faltan columnas de pago: " . implode(', ', $columnasFaltantes) . "</p>";
                            echo "<p><strong>SOLUCIÓN:</strong> Ejecuta este SQL en phpMyAdmin:</p>";
                            echo "<pre>";
                            foreach ($columnasFaltantes as $columna) {
                                switch($columna) {
                                    case 'estado_pago':
                                        echo "ALTER TABLE informes ADD COLUMN estado_pago ENUM('pendiente', 'pagado') DEFAULT 'pendiente' AFTER estado;\n";
                                        break;
                                    case 'tipo_pago':
                                        echo "ALTER TABLE informes ADD COLUMN tipo_pago ENUM('efectivo', 'yappy', 'ach', 'cheque') NULL AFTER estado_pago;\n";
                                        break;
                                    case 'monto_pendiente':
                                        echo "ALTER TABLE informes ADD COLUMN monto_pendiente DECIMAL(10,2) NULL AFTER tipo_pago;\n";
                                        break;
                                    case 'fecha_pago':
                                        echo "ALTER TABLE informes ADD COLUMN fecha_pago DATE NULL AFTER monto_pendiente;\n";
                                        break;
                                    case 'notas_pago':
                                        echo "ALTER TABLE informes ADD COLUMN notas_pago TEXT NULL AFTER fecha_pago;\n";
                                        break;
                                }
                            }
                            echo "</pre>";
                        }
                        
                        // Simular INSERT para ver si funcionaría
                        echo "<p>🧪 11. Simulando INSERT de informe...</p>";
                        
                        $campos_requeridos = ['cliente_id', 'titulo', 'descripcion'];
                        $campos_faltantes = [];
                        
                        foreach ($campos_requeridos as $campo) {
                            if (empty($_POST[$campo])) {
                                $campos_faltantes[] = $campo;
                            }
                        }
                        
                        if (empty($campos_faltantes)) {
                            echo "<p>✅ 12. Todos los campos requeridos están presentes</p>";
                        } else {
                            echo "<p>❌ 12. Faltan campos requeridos: " . implode(', ', $campos_faltantes) . "</p>";
                        }
                        
                    } catch (Exception $e) {
                        echo "<p>❌ 8. Error de conexión a base de datos: " . $e->getMessage() . "</p>";
                    }
                    
                } else {
                    echo "<p>❌ 7. Función conectarDB NO existe</p>";
                }
                
            } catch (Exception $e) {
                echo "<p>❌ 5. Error al cargar config.php: " . $e->getMessage() . "</p>";
            }
            
        } else {
            echo "<p>❌ 4. Archivo config.php NO existe</p>";
        }
        
    } else {
        echo "<p>⚠️ 3. No hay datos POST - acceso directo al archivo</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error general: " . $e->getMessage() . "</p>";
    echo "<pre>Stack trace:\n" . $e->getTraceAsString() . "</pre>";
}

echo "<hr>";
echo "<h3>🔧 Instrucciones:</h3>";
echo "<ol>";
echo "<li><strong>Cambiar temporalmente el action del formulario:</strong><br>";
echo "En informes.php, busca: <code>&lt;form action=\"procesar_informe.php\"</code><br>";
echo "Cámbialo por: <code>&lt;form action=\"debug_procesar_informe.php\"</code></li>";
echo "<li><strong>Llenar el formulario</strong> y hacer clic en 'Guardar Informe'</li>";
echo "<li><strong>Ver el resultado</strong> de este diagnóstico</li>";
echo "<li><strong>Aplicar las correcciones</strong> que aparezcan aquí</li>";
echo "<li><strong>Cambiar de vuelta</strong> el action a procesar_informe.php</li>";
echo "</ol>";

echo "<p><a href='informes.php' class='btn btn-primary'>← Volver a Informes</a></p>";
?>