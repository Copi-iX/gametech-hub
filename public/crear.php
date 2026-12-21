<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
requerir_login();

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre      = trim($_POST['nombre'] ?? '');
    $categoria   = trim($_POST['categoria'] ?? '');
    $precio      = $_POST['precio'] ?? '';
    $stock       = $_POST['stock'] ?? '';
    $descripcion = trim($_POST['descripcion'] ?? '');

    if ($nombre === '')    $errores[] = 'El nombre es obligatorio.';
    if ($categoria === '') $errores[] = 'La categoría es obligatoria.';
    if (!is_numeric($precio) || $precio < 0) $errores[] = 'El precio no es válido.';
    if (!ctype_digit((string)$stock))        $errores[] = 'El stock debe ser un número entero.';

    if (empty($errores)) {
        $pdo = conectar();
        $sql = 'INSERT INTO productos (nombre, categoria, precio, stock, descripcion)
                VALUES (:nombre, :categoria, :precio, :stock, :descripcion)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nombre'      => $nombre,
            ':categoria'   => $categoria,
            ':precio'      => $precio,
            ':stock'       => $stock,
            ':descripcion' => $descripcion,
        ]);

        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nuevo producto - GameTech Hub</title>
</head>
<body>
    <h1>Nuevo producto</h1>

    <?php foreach ($errores as $e): ?>
        <p class="error"><?= htmlspecialchars($e) ?></p>
    <?php endforeach; ?>

    <form method="POST" class="formulario">
        <p><label>Nombre: <input type="text" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>"></label></p>
        <p><label>Categoría: <input type="text" name="categoria" value="<?= htmlspecialchars($_POST['categoria'] ?? '') ?>"></label></p>
        <p><label>Precio: <input type="number" step="0.01" name="precio" value="<?= htmlspecialchars($_POST['precio'] ?? '') ?>"></label></p>
        <p><label>Stock: <input type="number" name="stock" value="<?= htmlspecialchars($_POST['stock'] ?? '0') ?>"></label></p>
        <p><label>Descripción:<br><textarea name="descripcion"><?= htmlspecialchars($_POST['descripcion'] ?? '') ?></textarea></label></p>
        <button type="submit">Guardar</button>
        <a class="btn secundario" href="...">Cancelar</a>
    </form>
</body>
</html>