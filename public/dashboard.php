<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';
requerir_login();

$pdo = conectar();

// Filtro por vendedor: el admin ve todo, el vendedor solo lo suyo
$filtro = es_admin() ? '' : ' WHERE c.usuario_id = :u';
$p      = es_admin() ? [] : [':u' => usuario_actual()['id']];

// Ejecuta una consulta preparada y devuelve el statement
function consultar(PDO $pdo, string $sql, array $params): PDOStatement
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// 1. Clientes por estado
$estados = array_fill_keys(['prospecto', 'cliente', 'inactivo'], 0);
$filas = consultar($pdo,
    'SELECT c.estado, COUNT(*) AS total FROM clientes c' . $filtro . ' GROUP BY c.estado',
    $p
)->fetchAll();
foreach ($filas as $f) {
    $estados[$f['estado']] = (int)$f['total'];
}
$totalClientes = array_sum($estados);

// 2. Resumen del pipeline
$resumen = consultar($pdo,
    "SELECT
        SUM(o.etapa NOT IN ('ganado','perdido')) AS abiertas,
        COALESCE(SUM(CASE WHEN o.etapa NOT IN ('ganado','perdido') THEN o.valor END), 0) AS valor_abierto,
        SUM(o.etapa = 'ganado') AS ganadas,
        COALESCE(SUM(CASE WHEN o.etapa = 'ganado' THEN o.valor END), 0) AS valor_ganado,
        SUM(o.etapa = 'perdido') AS perdidas
     FROM oportunidades o
     JOIN clientes c ON c.id = o.cliente_id" . $filtro,
    $p
)->fetch();

$abiertas     = (int)$resumen['abiertas'];
$ganadas      = (int)$resumen['ganadas'];
$perdidas     = (int)$resumen['perdidas'];
$valorAbierto = $resumen['valor_abierto'];
$valorGanado  = $resumen['valor_ganado'];

$cerradas   = $ganadas + $perdidas;
$conversion = $cerradas > 0 ? round($ganadas / $cerradas * 100) : 0;

// 3. Valor por etapa
$etapas = [
    'nuevo' => 'Nuevo', 'contactado' => 'Contactado', 'propuesta' => 'Propuesta',
    'negociacion' => 'Negociación', 'ganado' => 'Ganado', 'perdido' => 'Perdido',
];
$porEtapa = array_fill_keys(array_keys($etapas), ['cant' => 0, 'total' => 0]);
$filas = consultar($pdo,
    'SELECT o.etapa, COUNT(*) AS cant, SUM(o.valor) AS total
     FROM oportunidades o
     JOIN clientes c ON c.id = o.cliente_id' . $filtro . ' GROUP BY o.etapa',
    $p
)->fetchAll();
foreach ($filas as $f) {
    $porEtapa[$f['etapa']] = ['cant' => (int)$f['cant'], 'total' => (float)$f['total']];
}
$maxEtapa = max(array_column($porEtapa, 'total')) ?: 1;

// 4. Últimas interacciones
$ultimas = consultar($pdo,
    'SELECT i.tipo, i.detalle, i.fecha, c.id AS cliente_id, c.nombre
     FROM interacciones i
     JOIN clientes c ON c.id = i.cliente_id' . $filtro . '
     ORDER BY i.fecha DESC, i.id DESC
     LIMIT 5',
    $p
)->fetchAll();

// 5. Productos con poco stock (el catálogo es de todos, no se filtra)
$pocoStock = $pdo->query('SELECT nombre, stock FROM productos WHERE stock <= 5 ORDER BY stock ASC')->fetchAll();

// 6. Seguimientos: vencidos y de los próximos 7 días
$sqlSeg = 'SELECT c.id, c.nombre, c.proximo_contacto
           FROM clientes c
           WHERE c.proximo_contacto IS NOT NULL
             AND c.proximo_contacto <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)';
if (!es_admin()) {
    $sqlSeg .= ' AND c.usuario_id = :u';
}
$sqlSeg .= ' ORDER BY c.proximo_contacto ASC, c.id ASC LIMIT 15';
$seguimientos = consultar($pdo, $sqlSeg, $p)->fetchAll();

$titulo = 'Dashboard';
require __DIR__ . '/../src/header.php';


?>
<h1>Dashboard</h1>
<p style="color:var(--texto-suave)">
    <?= es_admin() ? 'Vista general de toda la empresa.' : 'Resumen de tu cartera de clientes.' ?>
</p>

<div class="tarjetas">
    <div class="tarjeta">
        <small>Clientes</small><br>
        <strong"><?= $totalClientes ?></strong><br>
        <small><?= $estados['prospecto'] ?> prospectos · <?= $estados['cliente'] ?> clientes · <?= $estados['inactivo'] ?> inactivos</small>
    </div>
    <div class="tarjeta">
        <small>Pipeline abierto</small><br>
        <strong">$<?= number_format($valorAbierto, 0, ',', '.') ?></strong><br>
        <small><?= $abiertas ?> oportunidades</small>
    </div>
    <div class="tarjeta">
        <small>Ventas ganadas</small><br>
        <strong">$<?= number_format($valorGanado, 0, ',', '.') ?></strong><br>
        <small><?= $ganadas ?> oportunidades</small>
    </div>
    <div class="tarjeta">
        <small>Tasa de conversión</small><br>
        <strong"><?= $conversion ?>%</strong><br>
        <small><?= $ganadas ?> ganadas de <?= $cerradas ?> cerradas</small>
    </div>
</div>

<h2>Seguimientos pendientes</h2>
<?php if (empty($seguimientos)): ?>
    <p>No hay seguimientos vencidos ni para los próximos 7 días. 🎉</p>
<?php else: ?>
    <div class="tabla-scroll"><table class="tabla">
        <tr><th>Cliente</th><th>Fecha</th><th>Estado</th><th>Acciones</th></tr>
        <?php foreach ($seguimientos as $s): ?>
            <tr>
                <td><a href="cliente.php?id=<?= $s['id'] ?>"><?= htmlspecialchars($s['nombre']) ?></a></td>
                <td><?= htmlspecialchars($s['proximo_contacto']) ?></td>
                <td><?= etiqueta_seguimiento($s['proximo_contacto']) ?></td>
                <td>
                    <?php foreach ([1 => '+1 día', 3 => '+3 días', 7 => '+1 semana'] as $dias => $texto): ?>
                        <form method="POST" action="seguimiento_actualizar.php" style="display:inline">
                            <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                            <input type="hidden" name="volver" value="dashboard">
                            <input type="hidden" name="accion" value="posponer">
                            <input type="hidden" name="dias" value="<?= $dias ?>">
                            <button type="submit" class="btn secundario chico"><?= $texto ?></button>
                        </form>
                    <?php endforeach; ?>
                    <form method="POST" action="seguimiento_actualizar.php" style="display:inline">
                        <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                        <input type="hidden" name="volver" value="dashboard">
                        <input type="hidden" name="accion" value="hecho">
                        <button type="submit" class="chico">Hecho</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table></div>
<?php endif; ?>

<h2>Valor por etapa</h2>
<table cellpadding="4" cellspacing="0">
    <?php foreach ($etapas as $clave => $nombre): ?>
        <?php $ancho = round($porEtapa[$clave]['total'] / $maxEtapa * 100); ?>
        <tr>
            <td><?= $nombre ?> (<?= $porEtapa[$clave]['cant'] ?>)</td>
            <td style="width:300px;">
                <div class="barra" style="width:<?= $ancho ?>%;"></div>
            </td>
            <td>$<?= number_format($porEtapa[$clave]['total'], 0, ',', '.') ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2>Últimas interacciones</h2>
<?php if (empty($ultimas)): ?>
    <p>Aún no hay interacciones.</p>
<?php else: ?>
    <ul>
        <?php foreach ($ultimas as $u): ?>
            <li>
                <strong><?= ucfirst(htmlspecialchars($u['tipo'])) ?></strong> con
                <a href="cliente.php?id=<?= $u['cliente_id'] ?>"><?= htmlspecialchars($u['nombre']) ?></a>
                (<?= htmlspecialchars($u['fecha']) ?>):
                <?= htmlspecialchars(mb_strimwidth($u['detalle'], 0, 80, '…')) ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<h2>Stock bajo</h2>
<?php if (empty($pocoStock)): ?>
    <p>Todo el inventario está bien surtido.</p>
<?php else: ?>
    <ul>
        <?php foreach ($pocoStock as $p): ?>
            <li><?= htmlspecialchars($p['nombre']) ?>: <strong><?= (int)$p['stock'] ?></strong> unidades</li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php require __DIR__ . '/../src/footer.php'; ?>