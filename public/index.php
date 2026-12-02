<?php
try {
    require_once __DIR__ . '/../routes/rutas.php';
} catch (ConexionBaseDatosException $error) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'No se pudo conectar a la base de datos de ISHUME. ' . $error->getMessage();
}
