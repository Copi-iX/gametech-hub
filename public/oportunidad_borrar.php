<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: oportunidades.php');
    exit;
}

verificar_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($id) {
    $pdo = conectar();
    if (!puede_ver_oportunidad($pdo, $id)) {
        http_response_code(404);
        die('Oportunidad no encontrada.');
    }
    $stmt = $pdo->prepare('DELETE FROM oportunidades WHERE id = :id');
    $stmt->execute([':id' => $id]);
}
    auditar('borrar', 'oportunidad', $id);

header('Location: oportunidades.php');
exit;