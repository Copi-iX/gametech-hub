<?php
require_once __DIR__ . '/entorno.php';

function conectar(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . config('db_host') . ';dbname=' . config('db_nombre') . ';charset=utf8mb4';

    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    return $pdo = new PDO($dsn, config('db_usuario'), config('db_clave'), $opciones);
}