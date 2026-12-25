<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: usuarios.php');
    exit;
}

verificar_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($id) {
    if ($id === (int)usuario_actual()['id']) {
        $_SESSION['flash'] = 'No puedes borrar tu propio usuario.';
    } else {
        $pdo = conectar();
        $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
auditar('borrar', 'usuario', $id);
header('Location: usuarios.php');
exit;