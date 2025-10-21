<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Autocomplete</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
</head>
<body>
    <div class="container mt-5">
        <h2>🧪 Test de Autocomplete</h2>
        
        <div class="row">
            <div class="col-md-6">
                <h4>1. Probar conexión directa</h4>
                <p>Primero vamos a ver si tienes productos en la base de datos:</p>
                
                <?php
                try {
                    require_once 'config.php';
                    $pdo = conectarDB();
                    
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM productos_servicios WHERE activo = 1");
                    $total = $stmt->fetch()['total'];
                    
                    echo "<div class='alert alert-info'>✅ Total productos activos: <strong>$total</strong></div>";
                    
                    if ($total > 0) {
                        $stmt = $pdo->query("SELECT codigo, nombre, precio FROM productos_servicios WHERE activo = 1 LIMIT 5");
                        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        echo "<h5>Primeros 5 productos:</h5><ul>";
                        foreach ($productos as $prod) {
                            echo "<li>{$prod['codigo']} - {$prod['nombre']} - \${$prod['precio']}</li>";
                        }
                        echo "</ul>";
                    }
                    
                } catch (Exception $e) {
                    echo "<div class='alert alert-danger'>❌ Error: " . $e->getMessage() . "</div>";
                }
                ?>
            </div>
            
            <div class="col-md-6">
                <h4>2. Probar AJAX</h4>
                <button class="btn btn-primary" onclick="probarAjax()">Probar gestionar_productos.php</button>
                <div id="resultado-ajax" class="mt-3"></div>
            </div>
        </div>
        
        <hr class="my-5">
        
        <div class="row">
            <div class="col-12">
                <h4>3. Probar Autocomplete Real</h4>
                <p>Escribe en este campo para probar el autocomplete:</p>
                
                <div class="mb-3">
                    <label class="form-label">Buscar Producto/Servicio:</label>
                    <input type="text" class="form-control" id="test-producto" 
                           placeholder="Escribe para buscar o haz clic para ver todo...">
                </div>
                
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label">ID Producto:</label>
                        <input type="text" class="form-control" id="producto-id" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Precio:</label>
                        <input type="text" class="form-control" id="producto-precio" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Descripción:</label>
                        <input type="text" class="form-control" id="producto-descripcion" readonly>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script>
        // Función para probar AJAX
        function probarAjax() {
            $('#resultado-ajax').html('<p>🔄 Probando...</p>');
            
            $.ajax({
                url: 'gestionar_productos.php',
                data: { accion: 'buscar_productos', term: '' },
                method: 'GET',
                success: function(response) {
                    console.log('Respuesta:', response);
                    try {
                        const productos = JSON.parse(response);
                        if (Array.isArray(productos)) {
                            $('#resultado-ajax').html(`
                                <div class="alert alert-success">
                                    ✅ AJAX funciona correctamente<br>
                                    📦 Productos encontrados: ${productos.length}<br>
                                    🎯 Primeros 3: ${productos.slice(0,3).map(p => p.label).join(', ')}
                                </div>
                            `);
                        } else {
                            $('#resultado-ajax').html(`
                                <div class="alert alert-warning">
                                    ⚠️ Respuesta inesperada: ${JSON.stringify(productos)}
                                </div>
                            `);
                        }
                    } catch(e) {
                        $('#resultado-ajax').html(`
                            <div class="alert alert-danger">
                                ❌ Error parsing JSON: ${e.message}<br>
                                📄 Respuesta raw: ${response}
                            </div>
                        `);
                    }
                },
                error: function(xhr, status, error) {
                    $('#resultado-ajax').html(`
                        <div class="alert alert-danger">
                            ❌ Error AJAX: ${error}<br>
                            📊 Status: ${status}<br>
                            📄 Response: ${xhr.responseText}
                        </div>
                    `);
                }
            });
        }
        
        // Configurar autocomplete para la prueba
        $(document).ready(function() {
            $('#test-producto').autocomplete({
                source: function(request, response) {
                    console.log('Buscando:', request.term);
                    $.ajax({
                        url: 'gestionar_productos.php',
                        data: {
                            accion: 'buscar_productos',
                            term: request.term
                        },
                        success: function(data) {
                            console.log('Datos recibidos:', data);
                            try {
                                const productos = JSON.parse(data);
                                response(productos);
                            } catch(e) {
                                console.error('Error parsing:', e);
                                response([]);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Error AJAX:', error);
                            response([]);
                        }
                    });
                },
                minLength: 0,
                select: function(event, ui) {
                    $('#producto-id').val(ui.item.value);
                    $('#producto-precio').val(ui.item.precio);
                    $('#producto-descripcion').val(ui.item.descripcion);
                    return false;
                }
            }).focus(function() {
                $(this).autocomplete("search", "");
            });
        });
    </script>
</body>
</html>