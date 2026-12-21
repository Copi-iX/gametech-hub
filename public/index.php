<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
requerir_login();

try {
    $pdo = conectar();
    $productos = $pdo->query('SELECT * FROM productos')->fetchAll();
} catch (PDOException $e) {
    die('Error de conexión: ' . $e->getMessage());
}
?>
<?php $titulo = 'Productos'; require __DIR__ . '/../src/header.php'; ?>
<h1>Productos</h1>
<p><a href="crear.php">+ Nuevo producto</a></p>
<ul>
    <?php foreach ($productos as $p): ?>
        <li>
            <?= htmlspecialchars($p['nombre']) ?> -
            $<?= number_format($p['precio'], 0, ',', '.') ?>
            (stock: <?= $p['stock'] ?>)
        </li>
    <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/../src/footer.php'; ?>