<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_login();

$pdo = conectar();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: clientes.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM clientes WHERE id = :id');
$stmt->execute([':id' => $id]);
$cliente = $stmt->fetch();

$cliente = obtener_cliente_permitido($pdo, $id);

$tipos = ['llamada', 'correo', 'whatsapp', 'reunion', 'nota'];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();

    $tipo    = $_POST['tipo'] ?? '';
    $detalle = trim($_POST['detalle'] ?? '');

    if (!in_array($tipo, $tipos, true)) $errores[] = 'Tipo de interacción no válido.';
    if ($detalle === '')                $errores[] = 'El detalle es obligatorio.';

    if (empty($errores)) {
        $stmt = $pdo->prepare(
            'INSERT INTO interacciones (cliente_id, tipo, detalle)
             VALUES (:cliente_id, :tipo, :detalle)'
        );
        $stmt->execute([
            ':cliente_id' => $id,
            ':tipo'       => $tipo,
            ':detalle'    => $detalle,
        ]);
        header('Location: cliente.php?id=' . $id);
        exit;
    }
}

$stmt = $pdo->prepare('SELECT * FROM interacciones WHERE cliente_id = :id ORDER BY fecha DESC');
$stmt->execute([':id' => $id]);
$interacciones = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT * FROM oportunidades WHERE cliente_id = :id ORDER BY creado_en DESC');
$stmt->execute([':id' => $id]);
$oportunidades = $stmt->fetchAll();

$titulo = $cliente['nombre'];
require __DIR__ . '/../src/header.php';
?>
<h1><?= htmlspecialchars($cliente['nombre']) ?></h1>
<p>
    <a href="cliente_editar.php?id=<?= $cliente['id'] ?>">Editar</a> |
    <a href="clientes.php">← Volver a clientes</a>
</p>

<h2>Datos</h2>
<ul>
    <li><strong>Email:</strong> <?= htmlspecialchars($cliente['email']) ?></li>
    <li><strong>Teléfono:</strong> <?= htmlspecialchars($cliente['telefono'] ?? '—') ?></li>
    <li><strong>Empresa:</strong> <?= htmlspecialchars($cliente['empresa'] ?? '—') ?></li>
    <li><strong>Estado:</strong> <?= htmlspecialchars($cliente['estado']) ?></li>
    <li><strong>Origen:</strong> <?= htmlspecialchars($cliente['origen']) ?></li>
    <li><strong>Cliente desde:</strong> <?= htmlspecialchars($cliente['creado_en']) ?></li>
    <li><strong>Notas:</strong> <?= nl2br(htmlspecialchars($cliente['notas'] ?? '—')) ?></li>
</ul>

<h2>Seguimiento</h2>
<p>Próximo contacto: <?= etiqueta_seguimiento($cliente['proximo_contacto']) ?>
    <?php if ($cliente['proximo_contacto']): ?>
        (<?= htmlspecialchars($cliente['proximo_contacto']) ?>)
    <?php endif; ?>
</p>

<form method="POST" action="seguimiento_actualizar.php" class="filtros">
    <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
    <input type="hidden" name="id" value="<?= $cliente['id'] ?>">
    <input type="hidden" name="accion" value="fecha">
    <input type="date" name="fecha" required style="width:auto">
    <button type="submit">Programar</button>
</form>
<?php if ($cliente['proximo_contacto']): ?>
    <form method="POST" action="seguimiento_actualizar.php" style="display:inline">
        <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
        <input type="hidden" name="id" value="<?= $cliente['id'] ?>">
        <input type="hidden" name="accion" value="hecho">
        <button type="submit" class="btn secundario chico">Quitar seguimiento</button>
    </form>
<?php endif; ?>

<h2>Oportunidades</h2>
<p><a href="oportunidad_crear.php?cliente_id=<?= $cliente['id'] ?>">+ Nueva oportunidad</a></p>
<?php if (empty($oportunidades)): ?>
    <p>Este cliente no tiene oportunidades.</p>
<?php else: ?>
    <ul>
        <?php foreach ($oportunidades as $o): ?>
            <li>
                <?= htmlspecialchars($o['titulo']) ?> -
                $<?= number_format($o['valor'], 0, ',', '.') ?>
                (<?= htmlspecialchars($o['etapa']) ?>)
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<h2>Registrar interacción</h2>
<?php foreach ($errores as $e): ?>
<p class="error"><?= htmlspecialchars($e) ?></p>
<?php endforeach; ?>

<form method="POST" class="formulario">
    <p><label>Tipo:
        <select name="tipo">
            <?php foreach ($tipos as $t): ?>
                <option value="<?= $t ?>"><?= ucfirst($t) ?></option>
            <?php endforeach; ?>
        </select></label></p>
    <p><label>Detalle:<br><textarea name="detalle" rows="3" cols="50"></textarea></label></p>
    <button type="submit">Guardar interacción</button>
</form>

<h2>Historial</h2>
<?php if (empty($interacciones)): ?>
    <p>Aún no hay interacciones con este cliente.</p>
<?php else: ?>
    <ul>
        <?php foreach ($interacciones as $i): ?>
            <li>
                <strong><?= ucfirst(htmlspecialchars($i['tipo'])) ?></strong>
                (<?= htmlspecialchars($i['fecha']) ?>):
                <?= nl2br(htmlspecialchars($i['detalle'])) ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php require __DIR__ . '/../src/footer.php'; ?>