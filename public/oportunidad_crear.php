<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_login();

$pdo = conectar();

if (es_admin()) {
    $clientes = $pdo->query('SELECT id, nombre FROM clientes ORDER BY nombre')->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT id, nombre FROM clientes WHERE usuario_id = :u ORDER BY nombre');
    $stmt->execute([':u' => usuario_actual()['id']]);
    $clientes = $stmt->fetchAll();
}

$etapas    = ['nuevo', 'contactado', 'propuesta', 'negociacion', 'ganado', 'perdido'];
$productos = $pdo->query('SELECT id, nombre FROM productos ORDER BY nombre')->fetchAll();
$errores   = [];

// Si venimos desde la ficha de un cliente, lo dejamos preseleccionado
$clientePre = filter_input(INPUT_GET, 'cliente_id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();

    $clienteId  = filter_input(INPUT_POST, 'cliente_id', FILTER_VALIDATE_INT);
    $productoId = filter_input(INPUT_POST, 'producto_id', FILTER_VALIDATE_INT);
    $tituloOp   = trim($_POST['titulo'] ?? '');
    $valor      = $_POST['valor'] ?? '';
    $etapa      = $_POST['etapa'] ?? '';

    if (!$clienteId) {
        $errores[] = 'Debes elegir un cliente.';
    } elseif (!in_array($clienteId, array_map('intval', array_column($clientes, 'id')), true)) {
        $errores[] = 'Cliente no válido.';
    }
    if ($tituloOp === '') $errores[] = 'El título es obligatorio.';
    if (!is_numeric($valor) || $valor < 0) $errores[] = 'El valor no es válido.';
    if (!in_array($etapa, $etapas, true)) $errores[] = 'Etapa no válida.';

    if (empty($errores)) {
        $stmt = $pdo->prepare(
            'INSERT INTO oportunidades (cliente_id, producto_id, titulo, valor, etapa)
             VALUES (:cliente_id, :producto_id, :titulo, :valor, :etapa)'
             
        );
        $stmt->execute([
            ':cliente_id'  => $clienteId,
            ':producto_id' => $productoId ?: null,
            ':titulo'      => $tituloOp,
            ':valor'       => $valor,
            ':etapa'       => $etapa,
        ]);
        auditar('crear', 'oportunidad', (int)$pdo->lastInsertId(), $tituloOp);
        header('Location: oportunidades.php');
        exit;
    }
}

$titulo = 'Nueva oportunidad';
require __DIR__ . '/../src/header.php';

$clienteSel = $_POST['cliente_id'] ?? $clientePre;
?>
<h1>Nueva oportunidad</h1>

<?php if (empty($clientes)): ?>
    <p class="error">No tienes clientes asignados. Crea un cliente primero o pide a un administrador que te asigne uno.</p>
<?php endif; ?>

<?php foreach ($errores as $e): ?>
    <p class="error"><?= htmlspecialchars($e) ?></p>
<?php endforeach; ?>

<form method="POST" class="formulario">
    <input type="hidden" name="csrf" value="<?= token_csrf() ?>">

    <p><label>Cliente:
        <select name="cliente_id">
            <option value="">-- Elegir --</option>
            <?php foreach ($clientes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (string)$clienteSel === (string)$c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select></label></p>

    <p><label>Producto (opcional):
        <select name="producto_id">
            <option value="">-- Ninguno --</option>
            <?php foreach ($productos as $p): ?>
                <option value="<?= $p['id'] ?>" <?= ($_POST['producto_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($p['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select></label></p>

    <p><label>Título: <input type="text" name="titulo" value="<?= htmlspecialchars($_POST['titulo'] ?? '') ?>"></label></p>
    <p><label>Valor estimado: <input type="number" step="0.01" name="valor" value="<?= htmlspecialchars($_POST['valor'] ?? '0') ?>"></label></p>

    <p><label>Etapa:
        <select name="etapa">
            <?php foreach ($etapas as $e): ?>
                <option value="<?= $e ?>" <?= ($_POST['etapa'] ?? 'nuevo') === $e ? 'selected' : '' ?>><?= ucfirst($e) ?></option>
            <?php endforeach; ?>
        </select></label></p>

    <button type="submit">Guardar</button>
    <a class="btn secundario" href="oportunidades.php">Cancelar</a>
</form>
<?php require __DIR__ . '/../src/footer.php'; ?>