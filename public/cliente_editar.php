<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
requerir_login();

$pdo = conectar();
$vendedores = es_admin()
    ? $pdo->query('SELECT id, nombre FROM usuarios ORDER BY nombre')->fetchAll()
    : [];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: clientes.php');
    exit;
}

$cliente = obtener_cliente_permitido($pdo, $id);

$estados  = ['prospecto', 'cliente', 'inactivo'];
$origenes = ['web', 'referido', 'redes', 'tienda', 'otro'];
$errores  = [];

// Si se envió el formulario, mostramos lo enviado; si no, los datos de la BD
$datos = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $cliente;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();

    $nombre   = trim($_POST['nombre'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $empresa  = trim($_POST['empresa'] ?? '');
    $estado   = $_POST['estado'] ?? '';
    $origen   = $_POST['origen'] ?? '';
    $notas    = trim($_POST['notas'] ?? '');
    $proximo = trim($_POST['proximo_contacto'] ?? '');

    if ($nombre === '') $errores[] = 'El nombre es obligatorio.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errores[] = 'El email no es válido.';
    if (!in_array($estado, $estados, true))  $errores[] = 'Estado no válido.';
    if (!in_array($origen, $origenes, true)) $errores[] = 'Origen no válido.';
    if ($proximo !== '' && !fecha_valida($proximo)) $errores[] = 'La fecha de próximo contacto no es válida.';

    $nuevoVendedor = null;
if (es_admin()) {
    $nuevoVendedor = filter_input(INPUT_POST, 'usuario_id', FILTER_VALIDATE_INT);
    $idsValidos = array_map('intval', array_column($vendedores, 'id'));
    if (!in_array($nuevoVendedor, $idsValidos, true)) $errores[] = 'Vendedor no válido.';
}

    if (empty($errores)) {
        try {
    $stmt = $pdo->prepare(
    'UPDATE clientes
     SET nombre = :nombre, email = :email, telefono = :telefono,
         empresa = :empresa, estado = :estado, origen = :origen,
         notas = :notas, proximo_contacto = :proximo
     WHERE id = :id'
);
$stmt->execute([
    ':nombre'   => $nombre,
    ':email'    => $email,
    ':telefono' => $telefono ?: null,
    ':empresa'  => $empresa ?: null,
    ':estado'   => $estado,
    ':origen'   => $origen,
    ':notas'    => $notas ?: null,
    ':proximo'  => $proximo ?: null,
    ':id'       => $id,
]);

    // El vendedor solo lo cambia un admin, en una consulta aparte
    if (es_admin()) {
        $stmt = $pdo->prepare('UPDATE clientes SET usuario_id = :v WHERE id = :id');
        $stmt->execute([
            ':v'  => $nuevoVendedor,
            ':id' => $id,
        ]);
    }

    header('Location: cliente.php?id=' . $id);
    exit;
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $errores[] = 'Ya existe otro cliente con ese email.';
    } else {
        throw $e;
    }
} catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe otro cliente con ese email.';
            } else {
                throw $e;
            }
        }
    }
}

$titulo = 'Editar cliente';
require __DIR__ . '/../src/header.php';
?>
<h1>Editar cliente</h1>

<?php foreach ($errores as $e): ?>
    <p class="error"><?= htmlspecialchars($e) ?></p>
<?php endforeach; ?>

<form method="POST" class="formulario">
    <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
    <p><label>Nombre: <input type="text" name="nombre" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>"></label></p>
    <p><label>Email: <input type="email" name="email" value="<?= htmlspecialchars($datos['email'] ?? '') ?>"></label></p>
    <p><label>Teléfono: <input type="text" name="telefono" value="<?= htmlspecialchars($datos['telefono'] ?? '') ?>"></label></p>
    <p><label>Empresa: <input type="text" name="empresa" value="<?= htmlspecialchars($datos['empresa'] ?? '') ?>"></label></p>
    <p><label>Estado:
        <select name="estado">
            <?php foreach ($estados as $op): ?>
                <option value="<?= $op ?>" <?= ($datos['estado'] ?? '') === $op ? 'selected' : '' ?>><?= ucfirst($op) ?></option>
            <?php endforeach; ?>
        </select></label></p>
    <p><label>Origen:
        <select name="origen">
            <?php foreach ($origenes as $op): ?>
                <option value="<?= $op ?>" <?= ($datos['origen'] ?? '') === $op ? 'selected' : '' ?>><?= ucfirst($op) ?></option>
            <?php endforeach; ?>
        </select></label></p>
        <?php if (es_admin()): ?>
    <p><label>Vendedor responsable:
        <select name="usuario_id">
            <?php foreach ($vendedores as $v): ?>
                <option value="<?= $v['id'] ?>"
                    <?= (int)($datos['usuario_id'] ?? 0) === (int)$v['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($v['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select></label></p>
<?php endif; ?>
    <p><label>Notas:<br><textarea name="notas"><?= htmlspecialchars($datos['notas'] ?? '') ?></textarea></label></p>
    <p><label>Próximo contacto (opcional):
    <input type="date" name="proximo_contacto" value="<?= htmlspecialchars($datos['proximo_contacto'] ?? '') ?>"></label></p>
    
    <button type="submit">Guardar cambios</button>
    <a class="btn secundario" href="...">Cancelar</a>
</form>
<?php require __DIR__ . '/../src/footer.php'; ?>