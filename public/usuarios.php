<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_admin();

$pdo = conectar();
$usuarios = $pdo->query('SELECT id, nombre, email, rol, creado_en FROM usuarios ORDER BY nombre')->fetchAll();
$yo = usuario_actual()['id'];

// Mensaje de una sola vez (lo deja otra página antes de redirigir)
$mensaje = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$titulo = 'Usuarios';
require __DIR__ . '/../src/header.php';
?>
<h1>Usuarios</h1>
<p><a class="btn" href="usuario_crear.php">+ Nuevo usuario</a></p>

<?php if ($mensaje): ?>
    <p class="error"><?= htmlspecialchars($mensaje) ?></p>
<?php endif; ?>

<div class="tabla-scroll"><table class="tabla">
    <tr><th>Nombre</th><th>Email</th><th>Rol</th><th>Creado</th><th>Acciones</th></tr>
    <?php foreach ($usuarios as $u): ?>
        <tr>
            <td>
                <?= htmlspecialchars($u['nombre']) ?>
                <?= (int)$u['id'] === (int)$yo ? '<small>(tú)</small>' : '' ?>
            </td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><span class="badge <?= $u['rol'] === 'admin' ? 'cliente' : 'prospecto' ?>"><?= htmlspecialchars($u['rol']) ?></span></td>
            <td><?= htmlspecialchars($u['creado_en']) ?></td>
            <td>
                <a href="usuario_editar.php?id=<?= $u['id'] ?>">Editar</a>
                <?php if ((int)$u['id'] !== (int)$yo): ?>
                    <form method="POST" action="usuario_borrar.php" style="display:inline"
                          onsubmit="return confirm('¿Borrar este usuario?');">
                        <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <button type="submit" class="peligro chico">Borrar</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/../src/footer.php'; ?>