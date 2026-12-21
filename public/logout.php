<?php
require __DIR__ . '/../src/auth.php';

iniciar_sesion_segura();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $_SESSION = [];
    session_destroy();
}

header('Location: login.php');
exit;