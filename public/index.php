<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_login();

$pdo = conectar();
$productos = $pdo->query('SELECT * FROM productos ORDER BY nombre')->fetchAll();

$titulo = 'Productos';
require __DIR__ . '/../src/header.php';
?>
<h1>Productos</h1>

<?php if (es_admin()): ?>
    <p><a class="btn" href="crear.php">+ Nuevo producto</a></p>
<?php endif; ?>

<div class="tabla-scroll"><table class="tabla">
    <tr>
        <th>Nombre</th><th>Categoría</th><th>Precio</th><th>Stock</th>
        <?php if (es_admin()): ?><th>Acciones</th><?php endif; ?>
    </tr>
    <?php if (empty($productos)): ?>
        <tr><td colspan="<?= es_admin() ? 5 : 4 ?>">Aún no hay productos.</td></tr>
    <?php endif; ?>
    <?php foreach ($productos as $p): ?>
        <tr>
            <td><?= htmlspecialchars($p['nombre']) ?></td>
            <td><?= htmlspecialchars($p['categoria']) ?></td>
            <td>$<?= number_format($p['precio'], 0, ',', '.') ?></td>
            <td><?= (int)$p['stock'] ?></td>
            <?php if (es_admin()): ?>
                <td>
                    <a href="producto_editar.php?id=<?= $p['id'] ?>">Editar</a>
                    <form method="POST" action="producto_borrar.php" style="display:inline"
                          onsubmit="return confirm('¿Borrar este producto? Las oportunidades que lo usan quedarán sin producto.');">
                        <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button type="submit" class="peligro chico">Borrar</button>
                    </form>
                </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
</table></div>
<?php require __DIR__ . '/../src/footer.php'; ?>