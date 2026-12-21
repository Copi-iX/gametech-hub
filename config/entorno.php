<?php
date_default_timezone_set('America/Bogota');

// Lee un valor de config/config.php (se carga una sola vez)
function config(string $clave, $defecto = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $archivo = __DIR__ . '/config.php';
        if (!is_file($archivo)) {
            http_response_code(500);
            error_log('Falta config/config.php');
            die('Error de configuración del servidor.');
        }
        $cfg = require $archivo;
    }
    return $cfg[$clave] ?? $defecto;
}

$enProduccion = config('entorno') === 'produccion';

// Errores: en desarrollo se ven; en producción solo van al archivo de log
error_reporting(E_ALL);
ini_set('display_errors', $enProduccion ? '0' : '1');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/php-errors.log');

if ($enProduccion) {
    set_exception_handler(function (Throwable $e) {
        error_log((string)$e);
        http_response_code(500);
        echo 'Ocurrió un error. Inténtalo de nuevo más tarde.';
    });
}

// Cabeceras de seguridad básicas
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');