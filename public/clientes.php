<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/clientes_filtros.php';
require __DIR__ . '/../src/auditoria.php';
requerir_login();

$pdo = conectar();

$f = filtros_clientes($_GET);
[$donde, $params] = where_clientes($f);
$hayFiltros = ($f['q'] !== '' || $f['estado'] !== '' || $f['origen'] !== '');

// 1. Total de resultados
$stmt = $pdo->prepare('SELECT COUNT(*) FROM clientes c' . $donde);
$stmt->execute($params);
$totalClientes = (int)$stmt->fetchColumn();

// 2. Paginación
$porPagina    = 10;
$totalPaginas = max(1, (int)ceil($totalClientes / $porPagina));
$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?: 1;
$pagina = min(max(1, $pagina), $totalPaginas);
$offset = ($pagina - 1) * $porPagina;

// 3. Clientes de la página actual, con el nombre del vendedor
$sql = 'SELECT c.*, u.nombre AS vendedor
        FROM clientes c
        LEFT JOIN usuarios u ON u.id = c.usuario_id'
     . $donde
     . ' ORDER BY c.creado_en DESC, c.id DESC LIMIT ' . $porPagina . ' OFFSET ' . $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clientes = $stmt->fetchAll();

// Construye una URL conservando los filtros actuales
function url_pagina(int $n): string
{
    $query = $_GET;
    $query['pagina'] = $n;
    return 'clientes.php?' . http_build_query($query);
}

$titulo = 'Clientes';
require __DIR__ . '/../src/header.php';
?>
<h1>Clientes</h1>
<p>
    <a class="btn" href="cliente_crear.php">+ Nuevo cliente</a>
    <a class="btn secundario"
       href="clientes_exportar.php?<?= htmlspecialchars(http_build_query(array_diff_key($_GET, ['pagina' => 1]))) ?>">
        ⬇ Exportar CSV
    </a>
</p>

<form method="GET" class="filtros">
    <input type="text" name="q" placeholder="Buscar por nombre, email o empresa"
           value="<?= htmlspecialchars($f['q']) ?>">

    <select name="estado">
        <option value="">Todos los estados</option>
        <?php foreach (CLIENTES_ESTADOS as $op): ?>
            <option value="<?= $op ?>" <?= $f['estado'] === $op ? 'selected' : '' ?>><?= ucfirst($op) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="origen">
        <option value="">Todos los orígenes</option>
        <?php foreach (CLIENTES_ORIGENES as $op): ?>
            <option value="<?= $op ?>" <?= $f['origen'] === $op ? 'selected' : '' ?>><?= ucfirst($op) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Filtrar</button>
    <?php if ($hayFiltros): ?>
        <a class="btn secundario" href="clientes.php">Limpiar</a>
    <?php endif; ?>
</form>

<p style="color:var(--texto-suave)">
    <?= $totalClientes ?> cliente(s) encontrado(s) · Página <?= $pagina ?> de <?= $totalPaginas ?>
</p>

<div class="tabla-scroll"><table class="tabla">
    <tr>
        <th>Nombre</th><th>Email</th><th>Teléfono</th>
        <th>Empresa</th><th>Estado</th><th>Origen</th>
        <?php if (es_admin()): ?><th>Vendedor</th><?php endif; ?>
        <th>Próximo contacto</th>
        <th>Acciones</th>
    </tr>
    <?php if (empty($clientes)): ?>
        <tr><td colspan="<?= es_admin() ? 9 : 8 ?>">No se encontraron clientes con esos criterios.</td></tr>
    <?php endif; ?>
    <?php foreach ($clientes as $c): ?>
        <tr>
            <td><a href="cliente.php?id=<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></a></td>
            <td><?= htmlspecialchars($c['email']) ?></td>
            <td><?= htmlspecialchars($c['telefono'] ?? '') ?></td>
            <td><?= htmlspecialchars($c['empresa'] ?? '') ?></td>
            <td><span class="badge <?= $c['estado'] ?>"><?= htmlspecialchars($c['estado']) ?></span></td>
            <td><?= htmlspecialchars($c['origen']) ?></td>
            <?php if (es_admin()): ?>
                <td><?= htmlspecialchars($c['vendedor'] ?? 'Sin asignar') ?></td>
            <?php endif; ?>
            <td><?= etiqueta_seguimiento($c['proximo_contacto']) ?></td>
            <td>
                <a href="cliente_editar.php?id=<?= $c['id'] ?>">Editar</a>
                <form method="POST" action="cliente_borrar.php" style="display:inline"
                      onsubmit="return confirm('¿Borrar este cliente y todo su historial?');">
                    <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button type="submit" class="peligro chico">Borrar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table></div>

<?php if ($totalPaginas > 1): ?>
    <nav class="paginacion">
        <?php if ($pagina > 1): ?>
            <a href="<?= htmlspecialchars(url_pagina($pagina - 1)) ?>">← Anterior</a>
        <?php endif; ?>

        <?php for ($i = max(1, $pagina - 2); $i <= min($totalPaginas, $pagina + 2); $i++): ?>
            <a href="<?= htmlspecialchars(url_pagina($i)) ?>"
               class="<?= $i === $pagina ? 'actual' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>

        <?php if ($pagina < $totalPaginas): ?>
            <a href="<?= htmlspecialchars(url_pagina($pagina + 1)) ?>">Siguiente →</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<?php require __DIR__ . '/../src/footer.php'; ?>