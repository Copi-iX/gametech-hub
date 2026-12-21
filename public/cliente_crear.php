<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
requerir_login();

$estados  = ['prospecto', 'cliente', 'inactivo'];
$origenes = ['web', 'referido', 'redes', 'tienda', 'otro'];
$errores  = [];

$pdo = conectar();
$vendedores = es_admin()
    ? $pdo->query('SELECT id, nombre FROM usuarios ORDER BY nombre')->fetchAll()
    : [];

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

    if (es_admin()) {
        $propietario = filter_input(INPUT_POST, 'usuario_id', FILTER_VALIDATE_INT);
        $idsValidos  = array_map('intval', array_column($vendedores, 'id'));
        if (!in_array($propietario, $idsValidos, true)) {
            $errores[] = 'Debes asignar un vendedor válido.';
        }
    } else {
        $propietario = (int)usuario_actual()['id'];   // el vendedor se asigna a sí mismo
    }

    if ($nombre === '') $errores[] = 'El nombre es obligatorio.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errores[] = 'El email no es válido.';
    if (!in_array($estado, $estados, true))  $errores[] = 'Estado no válido.';
    if (!in_array($origen, $origenes, true)) $errores[] = 'Origen no válido.';

    if (empty($errores)) {
        try {
            $stmt = $pdo->prepare(
    'INSERT INTO clientes (usuario_id, nombre, email, telefono, empresa, estado, origen, notas, proximo_contacto)
     VALUES (:usuario_id, :nombre, :email, :telefono, :empresa, :estado, :origen, :notas, :proximo)'
);
$stmt->execute([
    ':usuario_id' => $propietario,
    ':nombre'     => $nombre,
    ':email'      => $email,
    ':telefono'   => $telefono ?: null,
    ':empresa'    => $empresa ?: null,
    ':estado'     => $estado,
    ':origen'     => $origen,
    ':notas'      => $notas ?: null,
    ':proximo'    => $proximo ?: null,
]);
            header('Location: clientes.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe un cliente con ese email.';
            } else {
                throw $e;
            }
        }
    }

    if ($proximo !== '' && !fecha_valida($proximo)) $errores[] = 'La fecha de próximo contacto no es válida.';

    
}


$titulo = 'Nuevo cliente';
require __DIR__ . '/../src/header.php';
?>
<h1>Nuevo cliente</h1>

<?php foreach ($errores as $e): ?>
    <p class="error"><?= htmlspecialchars($e) ?></p>
<?php endforeach; ?>

<form method="POST" class="formulario">
    <input type="hidden" name="csrf" value="<?= token_csrf() ?>">

    <p><label>Nombre: <input type="text" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>"></label></p>
    <p><label>Email: <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"></label></p>
    <p><label>Teléfono: <input type="text" name="telefono" value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>"></label></p>
    <p><label>Empresa: <input type="text" name="empresa" value="<?= htmlspecialchars($_POST['empresa'] ?? '') ?>"></label></p>

    <p><label>Estado:
        <select name="estado">
            <?php foreach ($estados as $op): ?>
                <option value="<?= $op ?>" <?= ($_POST['estado'] ?? 'prospecto') === $op ? 'selected' : '' ?>><?= ucfirst($op) ?></option>
            <?php endforeach; ?>
        </select></label></p>

    <p><label>Origen:
        <select name="origen">
            <?php foreach ($origenes as $op): ?>
                <option value="<?= $op ?>" <?= ($_POST['origen'] ?? 'otro') === $op ? 'selected' : '' ?>><?= ucfirst($op) ?></option>
            <?php endforeach; ?>
        </select></label></p>

    <?php if (es_admin()): ?>
        <p><label>Vendedor responsable:
            <select name="usuario_id">
                <?php foreach ($vendedores as $v): ?>
                    <option value="<?= $v['id'] ?>"
                        <?= (int)($_POST['usuario_id'] ?? usuario_actual()['id']) === (int)$v['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($v['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select></label></p>
    <?php endif; ?>

    <p><label>Notas:<br><textarea name="notas"><?= htmlspecialchars($_POST['notas'] ?? '') ?></textarea></label></p>

    <p><label>Próximo contacto (opcional):
    <input type="date" name="proximo_contacto" value="<?= htmlspecialchars($_POST['proximo_contacto'] ?? '') ?>"></label></p>
    
    <button type="submit">Guardar</button>
    <a class="btn secundario" href="clientes.php">Cancelar</a>
</form>
<?php require __DIR__ . '/../src/footer.php'; ?>