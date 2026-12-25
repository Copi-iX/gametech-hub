<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
require __DIR__ . '/../src/clientes_form.php';
requerir_login();

$pdo = conectar();

$vendedores = es_admin()
    ? $pdo->query('SELECT id, nombre FROM usuarios ORDER BY nombre')->fetchAll()
    : [];

$errores = [];
$datos = [
    'nombre' => '', 'email' => '', 'telefono' => '', 'empresa' => '',
    'estado' => 'prospecto', 'origen' => 'otro', 'notas' => '',
    'proximo_contacto' => '', 'usuario_id' => (int)usuario_actual()['id'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();

    $datos   = datos_cliente_desde_post($_POST);
    $ids     = array_map('intval', array_column($vendedores, 'id'));
    $errores = validar_cliente($datos, es_admin(), $ids);

    // El vendedor siempre se asigna a sí mismo, sin importar lo que envíe el formulario
    $propietario = es_admin() ? $datos['usuario_id'] : (int)usuario_actual()['id'];

    if (empty($errores)) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO clientes (usuario_id, nombre, email, telefono, empresa, estado, origen, notas, proximo_contacto)
                 VALUES (:usuario_id, :nombre, :email, :telefono, :empresa, :estado, :origen, :notas, :proximo)'
            );
            $stmt->execute([
                ':usuario_id' => $propietario,
                ':nombre'     => $datos['nombre'],
                ':email'      => $datos['email'],
                ':telefono'   => $datos['telefono'] ?: null,
                ':empresa'    => $datos['empresa'] ?: null,
                ':estado'     => $datos['estado'],
                ':origen'     => $datos['origen'],
                ':notas'      => $datos['notas'] ?: null,
                ':proximo'    => $datos['proximo_contacto'] ?: null,
            ]);

            auditar('crear', 'cliente', (int)$pdo->lastInsertId(), 'Cliente: ' . $datos['nombre']);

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
    <?php require __DIR__ . '/../src/cliente_campos.php'; ?>
    <button type="submit">Guardar</button>
    <a class="btn secundario" href="clientes.php">Cancelar</a>
</form>
<?php require __DIR__ . '/../src/footer.php'; ?>