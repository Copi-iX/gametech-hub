<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
require __DIR__ . '/../src/clientes_form.php';
requerir_login();

$pdo = conectar();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: clientes.php');
    exit;
}

$cliente = obtener_cliente_permitido($pdo, $id);   // 404 si no existe o no es suyo

$vendedores = es_admin()
    ? $pdo->query('SELECT id, nombre FROM usuarios ORDER BY nombre')->fetchAll()
    : [];

$errores = [];
$datos   = $cliente;   // la primera vez se muestra lo que hay en la base

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();

    $datos = datos_cliente_desde_post($_POST);
    if (!es_admin()) {
        $datos['usuario_id'] = (int)$cliente['usuario_id'];   // un vendedor no cambia el propietario
    }

    $ids     = array_map('intval', array_column($vendedores, 'id'));
    $errores = validar_cliente($datos, es_admin(), $ids);

    if (empty($errores)) {
        $set = 'nombre = :nombre, email = :email, telefono = :telefono, empresa = :empresa,
                estado = :estado, origen = :origen, notas = :notas, proximo_contacto = :proximo';
        $params = [
            ':nombre'   => $datos['nombre'],
            ':email'    => $datos['email'],
            ':telefono' => $datos['telefono'] ?: null,
            ':empresa'  => $datos['empresa'] ?: null,
            ':estado'   => $datos['estado'],
            ':origen'   => $datos['origen'],
            ':notas'    => $datos['notas'] ?: null,
            ':proximo'  => $datos['proximo_contacto'] ?: null,
            ':id'       => $id,
        ];

        // Solo el admin puede cambiar el vendedor: se agrega la columna y su parámetro juntos
        if (es_admin()) {
            $set .= ', usuario_id = :vendedor';
            $params[':vendedor'] = $datos['usuario_id'];
        }

        try {
            $stmt = $pdo->prepare('UPDATE clientes SET ' . $set . ' WHERE id = :id');
            $stmt->execute($params);

            // Qué campos cambiaron (sin guardar su contenido)
            $cambios = [];
            foreach (['nombre', 'email', 'telefono', 'empresa', 'estado', 'origen', 'notas', 'proximo_contacto'] as $campo) {
                if ((string)($cliente[$campo] ?? '') !== (string)$datos[$campo]) $cambios[] = $campo;
            }
            if ((int)$cliente['usuario_id'] !== (int)$datos['usuario_id']) $cambios[] = 'vendedor';

            auditar('editar', 'cliente', $id, $cambios ? 'Cambió: ' . implode(', ', $cambios) : 'Sin cambios');

            header('Location: cliente.php?id=' . $id);
            exit;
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
    <?php require __DIR__ . '/../src/cliente_campos.php'; ?>
    <button type="submit">Guardar cambios</button>
    <a class="btn secundario" href="cliente.php?id=<?= $id ?>">Cancelar</a>
</form>
<?php require __DIR__ . '/../src/footer.php'; ?>