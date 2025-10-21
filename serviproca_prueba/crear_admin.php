<?php
require_once 'config.php';

echo "<h2>Crear Usuario Administrador</h2>";

// Generar hash para la contraseña "admin123"
$password = 'admin123';
$password_hash = password_hash($password, PASSWORD_DEFAULT);

echo "<p><strong>Contraseña:</strong> $password</p>";
echo "<p><strong>Hash generado:</strong> $password_hash</p>";

try {
    $pdo = conectarDB();
    
    // Verificar si ya existe el usuario admin
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = 'admin'");
    $stmt->execute();
    
    if ($stmt->fetch()) {
        // Actualizar usuario existente
        $stmt = $pdo->prepare("UPDATE usuarios SET password = ?, nombre = ?, rol = 'admin', activo = 1 WHERE usuario = 'admin'");
        $stmt->execute([$password_hash, 'Administrador SERVIPROCA']);
        echo "<p style='color: green;'>✅ Usuario admin actualizado correctamente</p>";
    } else {
        // Crear nuevo usuario admin
        $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, password, nombre, email, rol, activo) VALUES (?, ?, ?, ?, 'admin', 1)");
        $stmt->execute(['admin', $password_hash, 'Administrador SERVIPROCA', 'admin@serviproca.com']);
        echo "<p style='color: green;'>✅ Usuario admin creado correctamente</p>";
    }
    
    // Verificar que se puede autenticar
    echo "<h3>Verificación de autenticación:</h3>";
    $stmt = $pdo->prepare("SELECT id, usuario, password, nombre FROM usuarios WHERE usuario = 'admin'");
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        echo "<p style='color: green;'>✅ Autenticación verificada - El login funcionará</p>";
    } else {
        echo "<p style='color: red;'>❌ Error en la autenticación</p>";
    }
    
    echo "<hr>";
    echo "<h3>Credenciales para login:</h3>";
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
    echo "<strong>Usuario:</strong> admin<br>";
    echo "<strong>Contraseña:</strong> admin123<br>";
    echo "</div>";
    echo "<br>";
    echo "<a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Ir al Login</a>";
    
} catch(Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>