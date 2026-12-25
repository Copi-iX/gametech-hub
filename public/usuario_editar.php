<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_admin();

$pdo = conectar();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: usuarios.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id, nombre, email, rol FROM usuarios WHERE id = :id');
$stmt->execute([':id' => $id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    http_response_code(404);
    die('Usuario no encontrado.');
}

$roles   = ['admin', 'vendedor'];
$errores = [];
$datos   = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $usuario;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();

    $nombre    = trim($_POST['nombre'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $rol       = $_POST['rol'] ?? '';
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($nombre === '') $errores[] = 'El nombre es obligatorio.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errores[] = 'El email no es válido.';
    if (!in_array($rol, $roles, true)) $errores[] = 'Rol no válido.';
    if ($password !== '') {
        if (strlen($password) < 8) $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
        if ($password !== $password2) $errores[] = 'Las contraseñas no coinciden.';
    }

    // Nunca dejar el sistema sin administradores
    if ($usuario['rol'] === 'admin' && $rol === 'vendedor') {
        $admins = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'")->fetchColumn();
        if ($admins <= 1) $errores[] = 'Debe existir al menos un administrador.';
    }

    if (empty($errores)) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE usuarios SET nombre = :nombre, email = :email, rol = :rol WHERE id = :id'
            );
            $stmt->execute([':nombre' => $nombre, ':email' => $email, ':rol' => $rol, ':id' => $id]);

            if ($password !== '') {
                $stmt = $pdo->prepare('UPDATE usuarios SET password_hash = :hash WHERE id = :id');
                $stmt->execute([':hash' => password_hash($password, PASSWORD_DEFAULT), ':id' => $id]);
            }

            // Si me edité a mí mismo, actualizo los datos de mi sesión
            if ($id === (int)usuario_actual()['id']) {
                $_SESSION['usuario']['nombre'] = $nombre;
                $_SESSION['usuario']['email']  = $email;
                $_SESSION['usuario']['rol']    = $rol;
            }
            auditar('editar', 'usuario', $id, $email . ' (' . $rol . ')');
            header('Location: usuarios.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe otro usuario con ese email.';
            } else {
                throw $e;
            }
        }
    }
}

$titulo = 'Editar usuario';
require __DIR__ . '/../src/header.php';
?>
<h1>Editar usuario</h1>

<?php foreach ($errores as $e): ?>
    <p class="error"><?= htmlspecialchars($e) ?></p>
<?php endforeach; ?>

<form method="POST" class="formulario">
    <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
    <p><label>Nombre: <input type="text" name="nombre" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>"></label></p>
    <p><label>Email: <input type="email" name="email" value="<?= htmlspecialchars($datos['email'] ?? '') ?>"></label></p>
    <p><label>Rol:
        <select name="rol">
            <?php foreach ($roles as $r): ?>
                <option value="<?= $r ?>" <?= ($datos['rol'] ?? '') === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
            <?php endforeach; ?>
        </select></label></p>
    <p><label>Nueva contraseña (déjala vacía para no cambiarla): <input type="password" name="password"></label></p>
    <p><label>Repetir nueva contraseña: <input type="password" name="password2"></label></p>
    <button type="submit">Guardar cambios</button>
    <a class="btn secundario" href="usuarios.php">Cancelar</a>
</form>
<?php require __DIR__ . '/../src/footer.php'; ?>