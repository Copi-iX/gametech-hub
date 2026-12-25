<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

verificar_csrf();

$id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$accion = $_POST['accion'] ?? '';

// Solo dos destinos posibles, nunca una URL que venga del formulario
$destino = (($_POST['volver'] ?? '') === 'dashboard' || !$id)
    ? 'dashboard.php'
    : 'cliente.php?id=' . $id;

if ($id) {
    $pdo = conectar();
    obtener_cliente_permitido($pdo, $id);   // 404 si no es suyo

    if ($accion === 'hecho') {
        $stmt = $pdo->prepare('UPDATE clientes SET proximo_contacto = NULL WHERE id = :id');
        $stmt->execute([':id' => $id]);

    } elseif ($accion === 'posponer') {
        $dias = filter_input(INPUT_POST, 'dias', FILTER_VALIDATE_INT);
        if (in_array($dias, [1, 3, 7], true)) {
            // $dias viene de una lista blanca de enteros, por eso es seguro ponerlo en el SQL
            $stmt = $pdo->prepare(
                'UPDATE clientes SET proximo_contacto = DATE_ADD(CURDATE(), INTERVAL ' . $dias . ' DAY) WHERE id = :id'
            );
            $stmt->execute([':id' => $id]);
        }

    } elseif ($accion === 'fecha') {
        $fecha = trim($_POST['fecha'] ?? '');
        if (fecha_valida($fecha)) {
            $stmt = $pdo->prepare('UPDATE clientes SET proximo_contacto = :f WHERE id = :id');
            $stmt->execute([':f' => $fecha, ':id' => $id]);
        }
    }
}

header('Location: ' . $destino);
exit;