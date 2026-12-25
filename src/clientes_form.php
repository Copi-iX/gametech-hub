<?php
require_once __DIR__ . '/clientes_filtros.php';   // CLIENTES_ESTADOS y CLIENTES_ORIGENES
require_once __DIR__ . '/fechas.php';

// Lee y limpia los datos del formulario
function datos_cliente_desde_post(array $p): array
{
    $t = fn(string $k): string => is_string($p[$k] ?? null) ? trim($p[$k]) : '';

    return [
        'nombre'           => $t('nombre'),
        'email'            => $t('email'),
        'telefono'         => $t('telefono'),
        'empresa'          => $t('empresa'),
        'estado'           => $t('estado'),
        'origen'           => $t('origen'),
        'notas'            => $t('notas'),
        'proximo_contacto' => $t('proximo_contacto'),
        'usuario_id'       => filter_var($p['usuario_id'] ?? null, FILTER_VALIDATE_INT),
    ];
}

// Devuelve la lista de errores (vacía si todo está bien)
function validar_cliente(array $d, bool $esAdmin, array $idsVendedores): array
{
    $e = [];
    if ($d['nombre'] === '') $e[] = 'El nombre es obligatorio.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $e[] = 'El email no es válido.';
    if (!in_array($d['estado'], CLIENTES_ESTADOS, true))  $e[] = 'Estado no válido.';
    if (!in_array($d['origen'], CLIENTES_ORIGENES, true)) $e[] = 'Origen no válido.';
    if ($d['proximo_contacto'] !== '' && !fecha_valida($d['proximo_contacto'])) {
        $e[] = 'La fecha de próximo contacto no es válida.';
    }
    if ($esAdmin && !in_array($d['usuario_id'], $idsVendedores, true)) {
        $e[] = 'Debes asignar un vendedor válido.';
    }
    return $e;
}