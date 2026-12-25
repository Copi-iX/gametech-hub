<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/clientes_filtros.php';
require __DIR__ . '/../src/auditoria.php';
require __DIR__ . '/../src/csv.php';

requerir_login();

$pdo = conectar();

$f = filtros_clientes($_GET);
[$donde, $params] = where_clientes($f);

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
fwrite($salida, "\xEF\xBB\xBF");   // BOM para tildes y ñ en Excel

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