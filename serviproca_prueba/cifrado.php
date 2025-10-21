<?php
// 🔒 Guardar este archivo fuera de la carpeta pública
define('SECRET_KEY', 'ClaveSeguraDe32CaracteresParaAES256!!');
define('SECRET_IV', 'VectorInicial1234'); // Exactamente 16 bytes

function cifrar($textoPlano) {
    $clave = hash('sha256', SECRET_KEY);
    $iv = substr(hash('sha256', SECRET_IV), 0, 16);
    return base64_encode(openssl_encrypt($textoPlano, "AES-256-CBC", $clave, 0, $iv));
}

function descifrar($textoCifrado) {
    $clave = hash('sha256', SECRET_KEY);
    $iv = substr(hash('sha256', SECRET_IV), 0, 16);
    return openssl_decrypt(base64_decode($textoCifrado), "AES-256-CBC", $clave, 0, $iv);
}
