<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_admin();

$roles   = ['admin', 'vendedor'];
$errores = [];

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
    if (strlen($password) < 8) $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    if ($password !== $password2) $errores[] = 'Las contraseñas no coinciden.';

    if (empty($errores)) {
        try {
            $pdo = conectar();
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (nombre, email, password_hash, rol)
                 VALUES (:nombre, :email, :hash, :rol)'
            );
            $stmt->execute([
                ':nombre' => $nombre,
                ':email'  => $email,
                ':hash'   => password_hash($password, PASSWORD_DEFAULT),
                ':rol'    => $rol,
            ]);
            auditar('crear', 'usuario', (int)$pdo->lastInsertId(), $email . ' (' . $rol . ')');
            header('Location: usuarios.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe un usuario con ese email.';
            } else {
                throw $e;
            }
        }
    }
}

$titulo = 'Nuevo usuario';
require __DIR__ . '/../src/header.php';
?>
<h1>Nuevo usuario</h1>

<?php foreach ($errores as $e): ?>
    <p class="error"><?= htmlspecialchars($e) ?></p>
<?php endforeach; ?>

<form method="POST" class="formulario">
    <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
    <p><label>Nombre: <input type="text" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>"></label></p>
    <p><label>Email: <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"></label></p>
    <p><label>Rol:
        <select name="rol">
            <?php foreach ($roles as $r): ?>
                <option value="<?= $r ?>" <?= ($_POST['rol'] ?? 'vendedor') === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
            <?php endforeach; ?>
        </select></label></p>
    <p><label>Contraseña (mín. 8 caracteres): <input type="password" name="password"></label></p>
    <p><label>Repetir contraseña: <input type="password" name="password2"></label></p>
    <button type="submit">Crear usuario</button>
    <a class="btn secundario" href="usuarios.php">Cancelar</a>
</form>
<?php require __DIR__ . '/../src/footer.php'; ?>