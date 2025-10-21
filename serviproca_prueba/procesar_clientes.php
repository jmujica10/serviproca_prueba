<?php
require_once 'config.php';
requireLogin();

if ($_POST) {
    try {
        $pdo = conectarDB();
        
        // Insertar nuevo cliente
        $sql = "INSERT INTO clientes (nombre, telefono, email, direccion, ciudad, cedula_ruc, tipo_cliente, notas) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['nombre'],
            $_POST['telefono'],
            $_POST['email'],
            $_POST['direccion'],
            $_POST['ciudad'],
            $_POST['cedula_ruc'],
            $_POST['tipo_cliente'],
            $_POST['notas']
        ]);
        
        header('Location: clientes.php?success=1');
        exit;
        
    } catch (Exception $e) {
        header('Location: clientes.php?error=' . urlencode($e->getMessage()));
        exit;
    }
} else {
    header('Location: clientes.php');
    exit;
}
?>