<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
requerir_admin();

$pdo = conectar();

$porPagina    = 25;
$total        = (int)$pdo->query('SELECT COUNT(*) FROM auditoria')->fetchColumn();
$totalPaginas = max(1, (int)ceil($total / $porPagina));
$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?: 1;
$pagina = min(max(1, $pagina), $totalPaginas);
$offset = ($pagina - 1) * $porPagina;

$filas = $pdo->query(
    'SELECT * FROM auditoria ORDER BY id DESC LIMIT ' . $porPagina . ' OFFSET ' . $offset
)->fetchAll();

$clases = ['crear' => 'cliente', 'editar' => 'prospecto', 'borrar' => 'vencido'];

$titulo = 'Auditoría';
require __DIR__ . '/../src/header.php';
?>
<h1>Registro de actividad</h1>
<p style="color:var(--texto-suave)"><?= $total ?> evento(s) · Página <?= $pagina ?> de <?= $totalPaginas ?></p>

<div class="tabla-scroll"><table class="tabla">
    <tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Entidad</th><th>Detalle</th><th>IP</th></tr>
    <?php if (empty($filas)): ?>
        <tr><td colspan="6">Aún no hay actividad registrada.</td></tr>
    <?php endif; ?>
    <?php foreach ($filas as $f): ?>
        <tr>
            <td><?= htmlspecialchars($f['creado_en']) ?></td>
            <td><?= htmlspecialchars($f['usuario_nombre']) ?></td>
            <td><span class="badge <?= $clases[$f['accion']] ?? 'inactivo' ?>"><?= htmlspecialchars($f['accion']) ?></span></td>
            <td><?= htmlspecialchars($f['entidad']) ?><?= $f['entidad_id'] ? ' #' . (int)$f['entidad_id'] : '' ?></td>
            <td><?= htmlspecialchars($f['detalle']) ?></td>
            <td><?= htmlspecialchars($f['ip']) ?></td>
        </tr>
    <?php endforeach; ?>
</table></div>

<?php if ($totalPaginas > 1): ?>
    <nav class="paginacion">
        <?php if ($pagina > 1): ?><a href="auditoria.php?pagina=<?= $pagina - 1 ?>">← Anterior</a><?php endif; ?>
        <?php for ($i = max(1, $pagina - 2); $i <= min($totalPaginas, $pagina + 2); $i++): ?>
            <a href="auditoria.php?pagina=<?= $i ?>" class="<?= $i === $pagina ? 'actual' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($pagina < $totalPaginas): ?><a href="auditoria.php?pagina=<?= $pagina + 1 ?>">Siguiente →</a><?php endif; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/../src/footer.php'; ?>