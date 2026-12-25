<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_login();

$pdo = conectar();

$etapas = [
    'nuevo'       => 'Nuevo',
    'contactado'  => 'Contactado',
    'propuesta'   => 'Propuesta',
    'negociacion' => 'Negociación',
    'ganado'      => 'Ganado',
    'perdido'     => 'Perdido',
];

$sql = 'SELECT o.*, c.nombre AS cliente, p.nombre AS producto
        FROM oportunidades o
        JOIN clientes c ON c.id = o.cliente_id
        LEFT JOIN productos p ON p.id = o.producto_id';
$params = [];
if (!es_admin()) {
    $sql .= ' WHERE c.usuario_id = :u';
    $params[':u'] = usuario_actual()['id'];
}
$sql .= ' ORDER BY o.creado_en DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$todas = $stmt->fetchAll();

// Agrupamos por etapa y sumamos valores
$porEtapa = array_fill_keys(array_keys($etapas), []);
$totales  = array_fill_keys(array_keys($etapas), 0);
foreach ($todas as $o) {
    $porEtapa[$o['etapa']][] = $o;
    $totales[$o['etapa']] += $o['valor'];
}

$titulo = 'Oportunidades';
require __DIR__ . '/../src/header.php';
?>
<h1>Pipeline de ventas</h1>
<p><a href="oportunidad_crear.php">+ Nueva oportunidad</a></p>

<div class="pipeline">
<?php foreach ($etapas as $clave => $nombre): ?>
    <div class="columna">
        <h3><?= $nombre ?> (<?= count($porEtapa[$clave]) ?>)</h3>
        <small>Total: $<?= number_format($totales[$clave], 0, ',', '.') ?></small>

        <?php foreach ($porEtapa[$clave] as $o): ?>
            <div class="oportunidad">
                <strong><?= htmlspecialchars($o['titulo']) ?></strong><br>
                <a href="cliente.php?id=<?= $o['cliente_id'] ?>"><?= htmlspecialchars($o['cliente']) ?></a><br>
                <?php if ($o['producto']): ?>
                    <small><?= htmlspecialchars($o['producto']) ?></small><br>
                <?php endif; ?>
                $<?= number_format($o['valor'], 0, ',', '.') ?>

                <form method="POST" action="oportunidad_etapa.php">
                    <input type="hidden" name="id" value="<?= $o['id'] ?>">
                    <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
                    <select name="etapa" onchange="this.form.submit()">
                        <?php foreach ($etapas as $k => $n): ?>
                            <option value="<?= $k ?>" <?= $k === $o['etapa'] ? 'selected' : '' ?>><?= $n ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <form method="POST" action="oportunidad_borrar.php"
                      onsubmit="return confirm('¿Borrar esta oportunidad?');">
                    <input type="hidden" name="id" value="<?= $o['id'] ?>">
                    <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
                    <button type="submit" class="peligro chico">Borrar</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/../src/footer.php'; ?>