<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_admin();

$pdo = conectar();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM productos WHERE id = :id');
$stmt->execute([':id' => $id]);
$producto = $stmt->fetch();

if (!$producto) {
    http_response_code(404);
    die('Producto no encontrado.');
}

$errores = [];
$datos   = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $producto;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();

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
        $stmt = $pdo->prepare(
            'UPDATE productos
             SET nombre = :nombre, categoria = :categoria, precio = :precio,
                 stock = :stock, descripcion = :descripcion
             WHERE id = :id'
        );
        $stmt->execute([
            ':nombre'      => $nombre,
            ':categoria'   => $categoria,
            ':precio'      => $precio,
            ':stock'       => $stock,
            ':descripcion' => $descripcion ?: null,
            ':id'          => $id,
        ]);
        auditar('editar', 'producto', $id, $nombre);
        header('Location: index.php');
        exit;
    }
}

$titulo = 'Editar producto';
require __DIR__ . '/../src/header.php';
?>
<h1>Editar producto</h1>

<?php foreach ($errores as $e): ?>
    <p class="error"><?= htmlspecialchars($e) ?></p>
<?php endforeach; ?>

<form method="POST" class="formulario">
    <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
    <p><label>Nombre: <input type="text" name="nombre" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>"></label></p>
    <p><label>Categoría: <input type="text" name="categoria" value="<?= htmlspecialchars($datos['categoria'] ?? '') ?>"></label></p>
    <p><label>Precio: <input type="number" step="0.01" name="precio" value="<?= htmlspecialchars((string)($datos['precio'] ?? '')) ?>"></label></p>
    <p><label>Stock: <input type="number" name="stock" value="<?= htmlspecialchars((string)($datos['stock'] ?? '0')) ?>"></label></p>
    <p><label>Descripción:<br><textarea name="descripcion"><?= htmlspecialchars($datos['descripcion'] ?? '') ?></textarea></label></p>
    <button type="submit">Guardar cambios</button>
    <a class="btn secundario" href="index.php">Cancelar</a>
</form>
<?php require __DIR__ . '/../src/footer.php'; ?>