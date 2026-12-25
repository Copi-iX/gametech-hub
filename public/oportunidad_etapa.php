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

$etapas = ['nuevo', 'contactado', 'propuesta', 'negociacion', 'ganado', 'perdido'];
$id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$etapa  = $_POST['etapa'] ?? '';

if ($id && in_array($etapa, $etapas, true)) {
    $pdo = conectar();
    if (!puede_ver_oportunidad($pdo, $id)) {
        http_response_code(404);
        die('Oportunidad no encontrada.');
    }
    $stmt = $pdo->prepare('UPDATE oportunidades SET etapa = :etapa WHERE id = :id');
    $stmt->execute([':etapa' => $etapa, ':id' => $id]);
}
auditar('editar', 'oportunidad', $id, 'Etapa: ' . $etapa);
header('Location: oportunidades.php');
exit;