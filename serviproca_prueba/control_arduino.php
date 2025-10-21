<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['rol'] !== 'admin') {
    header('Location: index.php?error=acceso_denegado');
    exit;
}

$mensaje = '';
$error = '';

// Clase de cifrado idéntica al Arduino
class CifradoSERVIPROCA {
    private $clave = [0x5A, 0x3C, 0x9F, 0x12, 0x87, 0x45, 0xBC, 0x78];
    private static $contador = 0;
    
    public function cifrarComando($comando) {
        $byte_entrada = ord($comando);
        $clave_byte = $this->clave[self::$contador % 8];
        
        // XOR con clave
        $con_xor = $byte_entrada ^ $clave_byte;
        
        // Rotación de bits (igual que Arduino)
        $rotacion = (self::$contador % 4) + 1;
        $cifrado = (($con_xor << $rotacion) | ($con_xor >> (8 - $rotacion))) & 0xFF;
        
        self::$contador++;
        return $cifrado;
    }
    
    public function generarComandoCompleto($comando) {
        $cifrado = $this->cifrarComando($comando);
        return [
            'original' => $comando,
            'ascii' => sprintf('0x%02X', ord($comando)),
            'cifrado' => $cifrado,
            'hex' => sprintf('0x%02X', $cifrado),
            'timestamp' => date('H:i:s'),
            'instruccion' => $this->getInstruccion($comando)
        ];
    }
    
    private function getInstruccion($comando) {
        switch(strtoupper($comando)) {
            case 'A': return 'Encender equipo de aire acondicionado';
            case 'B': return 'Apagar equipo de aire acondicionado';
            case 'S': return 'Consultar estado del sistema';
            case 'T': return 'Ejecutar test de cifrado';
            default: return 'Comando no reconocido';
        }
    }
}

// Procesar comandos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comando'])) {
    $cifrado = new CifradoSERVIPROCA();
    $comando = strtoupper($_POST['comando']);
    
    try {
        $resultado = $cifrado->generarComandoCompleto($comando);
        $mensaje = "Comando generado exitosamente para Tinkercad";
        
        // Guardar en sesión para mostrar
        $_SESSION['ultimo_comando'] = $resultado;
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$ultimo_comando = $_SESSION['ultimo_comando'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Control Arduino - SERVIPROCA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .control-panel { background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
        .comando-btn { margin: 5px; min-width: 180px; transition: all 0.3s; }
        .comando-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .arduino-icon { font-size: 3em; color: #00979C; }
        .comando-display { 
            background: linear-gradient(45deg, #000 0%, #1a1a1a 100%); 
            color: #00ff00; 
            font-family: 'Courier New', monospace; 
            padding: 20px; 
            border-radius: 10px;
            border: 2px solid #00ff00;
        }
        .tinkercad-container { 
            background: #f8f9fa; 
            border-radius: 15px; 
            padding: 20px;
            box-shadow: inset 0 2px 10px rgba(0,0,0,0.1);
        }
        .status-led { 
            width: 15px; height: 15px; border-radius: 50%; 
            display: inline-block; margin-right: 8px;
            box-shadow: 0 0 10px currentColor;
        }
        .led-on { background: #28a745; }
        .led-off { background: #6c757d; }
        .pulse { animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.6; } }
        .demo-step { 
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin: 10px 0;
        }
        .cifrado-highlight { 
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            color: white;
            padding: 3px 8px;
            border-radius: 5px;
            font-weight: bold;
        }
        .iframe-container {
            border: 3px solid #00979C;
            border-radius: 10px;
            overflow: hidden;
            background: white;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container-fluid mt-4">
        <!-- Header Principal -->
         <div class="text-end mb-3">
    <a href="index.php" class="btn btn-outline-light btn-sm">
        ← Volver al inicio
    </a>
</div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="control-panel p-4 text-center">
                    <i class="arduino-icon fas fa-microchip mb-3"></i>
                    <h1 class="mb-2">Sistema de Control Arduino - SERVIPROCA</h1>
                    <p class="lead mb-0">
                        <span class="badge bg-primary me-2">Cifrado XOR + Rotación</span>
                        <span class="badge bg-success me-2">Tamaño: ~1KB</span>
                        <span class="badge bg-info">Demo Interactivo</span>
                    </p>
                </div>
            </div>
        </div>

        <?php if ($mensaje): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Panel de Control SERVIPROCA -->
            <div class="col-lg-6">
                <div class="control-panel p-4 mb-4">
                    <h3><i class="fas fa-laptop-code me-2"></i>Panel de Control SERVIPROCA</h3>
                    <p class="text-muted">Genera comandos cifrados para equipos Arduino</p>

                    <form method="POST" class="mb-4">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <button type="submit" name="comando" value="A" class="btn btn-success comando-btn w-100">
                                    <i class="fas fa-power-off me-2"></i>
                                    <strong>A</strong> - Encender Equipo
                                </button>
                            </div>
                            <div class="col-md-6">
                                <button type="submit" name="comando" value="B" class="btn btn-danger comando-btn w-100">
                                    <i class="fas fa-stop me-2"></i>
                                    <strong>B</strong> - Apagar Equipo
                                </button>
                            </div>
                            <div class="col-md-6">
                                <button type="submit" name="comando" value="S" class="btn btn-info comando-btn w-100">
                                    <i class="fas fa-chart-line me-2"></i>
                                    <strong>S</strong> - Estado Sistema
                                </button>
                            </div>
                            <div class="col-md-6">
                                <button type="submit" name="comando" value="T" class="btn btn-warning comando-btn w-100">
                                    <i class="fas fa-key me-2"></i>
                                    <strong>T</strong> - Demo Cifrado
                                </button>
                            </div>
                        </div>
                    </form>

                    <?php if ($ultimo_comando): ?>
                        <div class="comando-display mb-4">
                            <div class="row">
                                <div class="col-12 mb-3">
                                    <h5 class="text-success mb-2">
                                        <i class="fas fa-satellite-dish me-2"></i>Comando Generado:
                                    </h5>
                                    <p class="mb-1"><strong>Instrucción:</strong> <?= $ultimo_comando['instruccion'] ?></p>
                                    <small class="text-info">Generado a las <?= $ultimo_comando['timestamp'] ?></small>
                                </div>
                                <div class="col-md-4">
                                    <strong>Original:</strong><br>
                                    <span class="fs-3">'<?= $ultimo_comando['original'] ?>'</span><br>
                                    <small><?= $ultimo_comando['ascii'] ?></small>
                                </div>
                                <div class="col-md-4">
                                    <strong>Cifrado:</strong><br>
                                    <span class="fs-3 cifrado-highlight"><?= $ultimo_comando['hex'] ?></span><br>
                                    <small>XOR + Rotación</small>
                                </div>
                                <div class="col-md-4">
                                    <strong>Decimal:</strong><br>
                                    <span class="fs-3"><?= $ultimo_comando['cifrado'] ?></span><br>
                                    <small>Valor numérico</small>
                                </div>
                            </div>
                        </div>

                        <div class="demo-step">
                            <h6><i class="fas fa-arrow-right me-2"></i>Pasos para Demo:</h6>
                            <ol class="mb-0">
                                <li><strong>Ve al Arduino simulado</strong> (lado derecho)</li>
                                <li><strong>Click "Start Simulation"</strong> si no está iniciado</li>
                                <li><strong>Abre Monitor Serial</strong> (ícono de terminal)</li>
                                <li><strong>Escribe:</strong> <code class="bg-dark text-warning px-2 py-1"><?= $ultimo_comando['original'] ?></code></li>
                                <li><strong>¡Observa el LED cambiar!</strong></li>
                            </ol>
                        </div>
                    <?php endif; ?>

                    <!-- Estado Virtual del Sistema -->
                    <div class="card bg-dark text-white mt-4">
                        <div class="card-body">
                            <h6><i class="fas fa-tv me-2"></i>Estado Virtual del Sistema:</h6>
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="status-led led-off pulse" id="virtual-led"></span>
                                    <span id="led-status">Sistema en espera</span>
                                </div>
                                <button class="btn btn-sm btn-outline-light" onclick="simularRespuesta()">
                                    <i class="fas fa-sync me-1"></i>Simular
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel de Información Técnica -->
                <div class="control-panel p-4">
                    <h5><i class="fas fa-info-circle me-2"></i>Especificaciones Técnicas</h5>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="card text-center">
                                <div class="card-body py-2">
                                    <h6 class="mb-1">Algoritmo</h6>
                                    <span class="badge bg-primary">XOR + Rotación</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="card text-center">
                                <div class="card-body py-2">
                                    <h6 class="mb-1">Tamaño</h6>
                                    <span class="badge bg-success">~1KB</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="card text-center">
                                <div class="card-body py-2">
                                    <h6 class="mb-1">Memoria</h6>
                                    <span class="badge bg-warning">EEPROM</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="card text-center">
                                <div class="card-body py-2">
                                    <h6 class="mb-1">Velocidad</h6>
                                    <span class="badge bg-info">Ultra Rápida</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h6>Tabla de Comandos:</h6>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Cmd</th>
                                <th>ASCII</th>
                                <th>Función</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>A</strong></td><td><code>0x41</code></td><td>Encender equipo</td></tr>
                            <tr><td><strong>B</strong></td><td><code>0x42</code></td><td>Apagar equipo</td></tr>
                            <tr><td><strong>S</strong></td><td><code>0x53</code></td><td>Estado sistema</td></tr>
                            <tr><td><strong>T</strong></td><td><code>0x54</code></td><td>Test cifrado</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Simulación Arduino -->
            <div class="col-lg-6">
                <div class="tinkercad-container">
                    <h3 class="mb-3">
                        <i class="fas fa-microchip me-2"></i>Simulación Arduino
                        <span class="badge bg-success ms-2">Tinkercad Integrado</span>
                    </h3>
                    
                    <!-- Alert de información -->
                    <div class="alert alert-info mb-3">
                        <h6><i class="fas fa-info-circle me-2"></i>Simulación Arduino Integrada:</h6>
                        <p class="mb-0">Si no se carga correctamente, usa el botón de respaldo abajo</p>
                    </div>

                    <!-- Iframe principal -->
                    <div class="iframe-container mb-3">
                        <iframe id="tinkercad-frame" 
                                width="100%" 
                                height="500px" 
                                src="https://www.tinkercad.com/embed/hoWguapmJ7d-sistema-cifrado-serviproca-arduino" 
                                frameborder="0" 
                                allowfullscreen 
                                style="display: block;">
                        </iframe>
                        
                        <!-- Fallback si no carga el iframe -->
                        <div id="iframe-fallback" style="display: none; background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); padding: 40px; text-align: center; min-height: 400px; color: white; border-radius: 10px;">
                            <i class="fas fa-exclamation-triangle fa-4x mb-3"></i>
                            <h4>No se pudo cargar la simulación integrada</h4>
                            <p class="mb-3">Tu simulación está disponible, pero necesita abrirse en una nueva pestaña</p>
                            <a href="https://www.tinkercad.com/things/hoWguapmJ7d-sistema-cifrado-serviproca-arduino?sharecode=oQdydWuzW0rr1dxsyV7TmaJ2Yn6iA4nqcUbCuRtvdfU" target="_blank" class="btn btn-light btn-lg">
                                <i class="fas fa-external-link-alt me-2"></i>Abrir Tinkercad en Nueva Pestaña
                            </a>
                        </div>
                    </div>

                    <!-- Botones de control -->
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <button class="btn btn-outline-primary btn-sm me-2" onclick="recargarFrame()">
                                <i class="fas fa-sync me-1"></i>Recargar
                            </button>
                            <button class="btn btn-outline-warning btn-sm" onclick="mostrarFallback()">
                                <i class="fas fa-exclamation-triangle me-1"></i>Plan B
                            </button>
                        </div>
                        <a href="https://www.tinkercad.com/things/hoWguapmJ7d-sistema-cifrado-serviproca-arduino?sharecode=oQdydWuzW0rr1dxsyV7TmaJ2Yn6iA4nqcUbCuRtvdfU" target="_blank" class="btn btn-success btn-sm">
                            <i class="fas fa-external-link-alt me-1"></i>Nueva Pestaña
                        </a>
                    </div>
                </div>

                <!-- Monitor Serial Virtual -->
                <div class="control-panel p-4 mt-4">
                    <h5><i class="fas fa-terminal me-2"></i>Monitor Serial Virtual</h5>
                    <div id="monitor-serial" class="comando-display" style="height: 250px; overflow-y: auto; font-size: 0.9em;">
                        <div>> === SISTEMA CIFRADO SERVIPROCA ===</div>
                        <div>> Status: READY</div>
                        <div>> Comandos disponibles:</div>
                        <div>>   A = Encender LED (Equipo ON)</div>
                        <div>>   B = Apagar LED (Equipo OFF)</div>
                        <div>>   S = Estado del sistema</div>
                        <div>>   T = Test de cifrado</div>
                        <div>> ===================================</div>
                        <div>> Esperando comandos...</div>
                    </div>
                    <div class="mt-3">
                        <button class="btn btn-sm btn-success me-2" onclick="simularComando('A')">
                            <i class="fas fa-play me-1"></i>Simular A
                        </button>
                        <button class="btn btn-sm btn-danger me-2" onclick="simularComando('B')">
                            <i class="fas fa-stop me-1"></i>Simular B
                        </button>
                        <button class="btn btn-sm btn-info me-2" onclick="simularComando('S')">
                            <i class="fas fa-chart-line me-1"></i>Simular S
                        </button>
                        <button class="btn btn-sm btn-warning me-2" onclick="simularComando('T')">
                            <i class="fas fa-key me-1"></i>Simular T
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" onclick="limpiarMonitor()">
                            <i class="fas fa-trash me-1"></i>Limpiar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel de Demo Completo -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="control-panel p-4">
                    <h3 class="text-center mb-4">
                        <i class="fas fa-trophy me-2"></i>Demo Completo para Concurso
                    </h3>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="card text-center h-100 border-primary">
                                <div class="card-body">
                                    <i class="fas fa-laptop-code fa-3x text-primary mb-3"></i>
                                    <h5>1. SERVIPROCA Web</h5>
                                    <p class="small">Sistema genera comandos cifrados para equipos de campo</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center h-100 border-success">
                                <div class="card-body">
                                    <i class="fas fa-lock fa-3x text-success mb-3"></i>
                                    <h5>2. Cifrado XOR</h5>
                                    <p class="small">Algoritmo optimizado de 1KB para Arduino</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center h-100 border-warning">
                                <div class="card-body">
                                    <i class="fas fa-microchip fa-3x text-warning mb-3"></i>
                                    <h5>3. Arduino Integrado</h5>
                                    <p class="small">Simulación directa en la misma página</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center h-100 border-info">
                                <div class="card-body">
                                    <i class="fas fa-lightbulb fa-3x text-info mb-3"></i>
                                    <h5>4. Respuesta Visual</h5>
                                    <p class="small">LED cambia estado + confirmación del sistema</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let ledEstado = false;

        function simularRespuesta() {
            const led = document.getElementById('virtual-led');
            const status = document.getElementById('led-status');
            
            // Simular cambio de estado
            ledEstado = !ledEstado;
            
            if (ledEstado) {
                led.className = 'status-led led-on pulse';
                status.textContent = 'Equipo ENCENDIDO';
            } else {
                led.className = 'status-led led-off';
                status.textContent = 'Equipo APAGADO';
            }
        }

        function simularComando(comando) {
            const monitor = document.getElementById('monitor-serial');
            const timestamp = new Date().toLocaleTimeString();
            
            // Agregar comando recibido
            monitor.innerHTML += `<div class="text-warning">> [${timestamp}] Comando recibido: '${comando}'</div>`;
            
            // Simular respuesta según comando
            switch(comando) {
                case 'A':
                    monitor.innerHTML += `<div class="text-success">> ✓ EQUIPO ENCENDIDO</div>`;
                    monitor.innerHTML += `<div>> SERVIPROCA: Aire acondicionado activado</div>`;
                    monitor.innerHTML += `<div>> LED: ON</div>`;
                    ledEstado = true;
                    break;
                case 'B':
                    monitor.innerHTML += `<div class="text-danger">> ✓ EQUIPO APAGADO</div>`;
                    monitor.innerHTML += `<div>> SERVIPROCA: Aire acondicionado desactivado</div>`;
                    monitor.innerHTML += `<div>> LED: OFF</div>`;
                    ledEstado = false;
                    break;
                case 'S':
                    monitor.innerHTML += `<div class="text-info">> === ESTADO DEL SISTEMA ===</div>`;
                    monitor.innerHTML += `<div>> LED Estado: ${ledEstado ? 'ENCENDIDO' : 'APAGADO'}</div>`;
                    monitor.innerHTML += `<div>> Memoria libre: 1536 bytes</div>`;
                    monitor.innerHTML += `<div>> EEPROM usada: 8 bytes</div>`;
                    monitor.innerHTML += `<div>> Sistema: OPERATIVO</div>`;
                    monitor.innerHTML += `<div class="text-info">> ==========================</div>`;
                    break;
                case 'T':
                    monitor.innerHTML += `<div class="text-warning">> === DEMO DE CIFRADO ===</div>`;
                    monitor.innerHTML += `<div>> 'A' original = 0x41</div>`;
                    monitor.innerHTML += `<div class="text-warning">> 'A' cifrado  = 0x36</div>`;
                    monitor.innerHTML += `<div>> 'B' original = 0x42</div>`;
                    monitor.innerHTML += `<div class="text-warning">> 'B' cifrado  = 0xF9</div>`;
                    monitor.innerHTML += `<div class="text-warning">> =======================</div>`;
                    break;
            }
            
            monitor.innerHTML += `<div>> -----------------------------------</div>`;
            monitor.scrollTop = monitor.scrollHeight;
            
            // Actualizar LED virtual
            const led = document.getElementById('virtual-led');
            const status = document.getElementById('led-status');
            if (ledEstado) {
                led.className = 'status-led led-on pulse';
                status.textContent = 'Equipo ENCENDIDO';
            } else {
                led.className = 'status-led led-off';
                status.textContent = 'Equipo APAGADO';
            }
        }

        function limpiarMonitor() {
            document.getElementById('monitor-serial').innerHTML = '<div class="text-success">> Monitor serial limpiado</div><div>> Esperando comandos...</div>';
        }

        // Función para recargar el iframe
        function recargarFrame() {
            const frame = document.getElementById('tinkercad-frame');
            frame.src = frame.src;
            console.log('Recargando iframe...');
        }

        // Función para mostrar fallback manualmente
        function mostrarFallback() {
            const frame = document.getElementById('tinkercad-frame');
            const fallback = document.getElementById('iframe-fallback');
            
            frame.style.display = 'none';
            fallback.style.display = 'block';
        }

        // Verificar si el iframe carga
        function verificarIframe() {
            const frame = document.getElementById('tinkercad-frame');
            const fallback = document.getElementById('iframe-fallback');
            
            // Timeout para verificar carga
            setTimeout(() => {
                try {
                    // Intentar acceder al contenido del iframe
                    if (!frame.contentDocument && !frame.contentWindow) {
                        console.log('Iframe no cargó, mostrando fallback');
                        frame.style.display = 'none';
                        fallback.style.display = 'block';
                    }
                } catch (e) {
                    console.log('Error accediendo al iframe:', e);
                    // El iframe puede estar cargando correctamente pero ser cross-origin
                }
            }, 5000);
        }

        // Heartbeat simulado cada 15 segundos
        setInterval(() => {
            const monitor = document.getElementById('monitor-serial');
            const timestamp = new Date().toLocaleTimeString();
            monitor.innerHTML += `<div class="text-info">> [${timestamp}] ❤️ HEARTBEAT - Sistema SERVIPROCA activo</div>`;
            monitor.scrollTop = monitor.scrollHeight;
        }, 15000);

        // Efecto de escritura automática al cargar
        window.addEventListener('load', () => {
            // Simular actividad inicial
            setTimeout(() => {
                const monitor = document.getElementById('monitor-serial');
                monitor.innerHTML += `<div class="text-success">> Sistema iniciado correctamente</div>`;
                monitor.innerHTML += `<div class="text-info">> Clave de cifrado cargada desde EEPROM</div>`;
                monitor.scrollTop = monitor.scrollHeight;
            }, 2000);

            // Verificar iframe después de un tiempo
            verificarIframe();
        });
    </script>
</body>
</html>