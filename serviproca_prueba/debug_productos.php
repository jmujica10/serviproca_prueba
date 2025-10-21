<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Debug Productos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h2>🔍 Debug de Productos</h2>
        
        <div class="row">
            <div class="col-md-6">
                <h4>1. Respuesta Raw del Servidor</h4>
                <button class="btn btn-primary" onclick="probarRaw()">Ver Respuesta Raw</button>
                <pre id="raw-response" class="mt-3 p-3 border"></pre>
            </div>
            
            <div class="col-md-6">
                <h4>2. Headers de la Respuesta</h4>
                <button class="btn btn-info" onclick="verHeaders()">Ver Headers</button>
                <pre id="headers-response" class="mt-3 p-3 border"></pre>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-12">
                <h4>3. Test Directo de URL</h4>
                <p>Prueba esta URL directamente en tu navegador:</p>
                <code id="test-url">gestionar_productos.php?accion=buscar_productos&term=</code>
                <br><br>
                <button class="btn btn-warning" onclick="abrirURL()">Abrir URL en Nueva Pestaña</button>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-12">
                <h4>4. Test con XMLHttpRequest</h4>
                <button class="btn btn-success" onclick="testXHR()">Test XMLHttpRequest</button>
                <pre id="xhr-response" class="mt-3 p-3 border"></pre>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function probarRaw() {
            $('#raw-response').text('Cargando...');
            
            $.ajax({
                url: 'gestionar_productos.php?accion=buscar_productos&term=',
                method: 'GET',
                success: function(data, textStatus, xhr) {
                    console.log('Success data:', data);
                    console.log('TextStatus:', textStatus);
                    console.log('XHR:', xhr);
                    
                    $('#raw-response').text(JSON.stringify(data, null, 2));
                },
                error: function(xhr, status, error) {
                    $('#raw-response').text(`ERROR: ${error}\nStatus: ${status}\nResponse: ${xhr.responseText}`);
                }
            });
        }
        
        function verHeaders() {
            $('#headers-response').text('Cargando...');
            
            $.ajax({
                url: 'gestionar_productos.php?accion=buscar_productos&term=',
                method: 'GET',
                complete: function(xhr) {
                    let headers = '';
                    headers += 'Status: ' + xhr.status + '\n';
                    headers += 'Content-Type: ' + xhr.getResponseHeader('Content-Type') + '\n';
                    headers += 'Response Length: ' + xhr.responseText.length + '\n';
                    headers += 'First 200 chars: ' + xhr.responseText.substring(0, 200) + '\n';
                    
                    $('#headers-response').text(headers);
                }
            });
        }
        
        function abrirURL() {
            window.open('gestionar_productos.php?accion=buscar_productos&term=', '_blank');
        }
        
        function testXHR() {
            $('#xhr-response').text('Probando XMLHttpRequest...');
            
            const xhr = new XMLHttpRequest();
            xhr.open('GET', 'gestionar_productos.php?accion=buscar_productos&term=', true);
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    let response = '';
                    response += 'ReadyState: ' + xhr.readyState + '\n';
                    response += 'Status: ' + xhr.status + '\n';
                    response += 'StatusText: ' + xhr.statusText + '\n';
                    response += 'Response Length: ' + xhr.responseText.length + '\n';
                    response += 'Response: ' + xhr.responseText.substring(0, 500) + '...\n';
                    
                    $('#xhr-response').text(response);
                }
            };
            
            xhr.send();
        }
    </script>
</body>
</html>