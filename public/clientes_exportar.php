<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
requerir_login();

$pdo = conectar();

$estados  = ['prospecto', 'cliente', 'inactivo'];
$origenes = ['web', 'referido', 'redes', 'tienda', 'otro'];

// Mismos filtros que clientes.php
$q      = trim($_GET['q'] ?? '');
$estado = $_GET['estado'] ?? '';
$origen = $_GET['origen'] ?? '';
if (!in_array($estado, $estados, true))  $estado = '';
if (!in_array($origen, $origenes, true)) $origen = '';

$condiciones = [];
$params = [];

// El vendedor solo exporta lo suyo
if (!es_admin()) {
    $condiciones[] = 'c.usuario_id = :propio';
    $params[':propio'] = usuario_actual()['id'];
}
if ($q !== '') {
    $condiciones[] = '(c.nombre LIKE :q1 OR c.email LIKE :q2 OR c.empresa LIKE :q3)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
if ($estado !== '') {
    $condiciones[] = 'c.estado = :estado';
    $params[':estado'] = $estado;
}
if ($origen !== '') {
    $condiciones[] = 'c.origen = :origen';
    $params[':origen'] = $origen;
}
$donde = $condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '';

$stmt = $pdo->prepare(
    'SELECT c.id, c.nombre, c.email, c.telefono, c.empresa, c.estado, c.origen,
            u.nombre AS vendedor, c.proximo_contacto, c.creado_en
     FROM clientes c
     LEFT JOIN usuarios u ON u.id = c.usuario_id'
    . $donde . ' ORDER BY c.creado_en DESC, c.id DESC'
);
$stmt->execute($params);

// Neutraliza fórmulas: Excel ejecuta celdas que empiezan con = + - @
function celda_segura($valor): string
{
    $texto = (string)($valor ?? '');
    if ($texto !== '' && in_array($texto[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)) {
        return "'" . $texto;
    }
    return $texto;
}

$archivo = 'clientes_' . date('Y-m-d_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $archivo . '"');
header('Cache-Control: no-store');

$salida = fopen('php://output', 'w');
fwrite($salida, "\xEF\xBB\xBF");   // BOM: Excel reconoce las tildes y la ñ

$encabezados = ['ID', 'Nombre', 'Email', 'Teléfono', 'Empresa', 'Estado', 'Origen'];
if (es_admin()) $encabezados[] = 'Vendedor';
array_push($encabezados, 'Próximo contacto', 'Creado');
fputcsv($salida, $encabezados, ';', '"', '');

while ($c = $stmt->fetch()) {
    $fila = [
        $c['id'],
        celda_segura($c['nombre']),
        celda_segura($c['email']),
        celda_segura($c['telefono']),
        celda_segura($c['empresa']),
        $c['estado'],
        $c['origen'],
    ];
    if (es_admin()) $fila[] = celda_segura($c['vendedor'] ?? 'Sin asignar');
    array_push($fila, $c['proximo_contacto'] ?? '', $c['creado_en']);

    fputcsv($salida, $fila, ';', '"', '');
}

fclose($salida);
exit;