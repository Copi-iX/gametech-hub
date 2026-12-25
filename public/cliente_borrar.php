<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: clientes.php');
    exit;
}

verificar_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($id) {
    $pdo = conectar();
    $cliente = obtener_cliente_permitido($pdo, $id);   // 404 si no es suyo

    $stmt = $pdo->prepare('DELETE FROM clientes WHERE id = :id');
    $stmt->execute([':id' => $id]);

    auditar('borrar', 'cliente', $id, 'Cliente: ' . $cliente['nombre']);
}

header('Location: clientes.php');
exit;