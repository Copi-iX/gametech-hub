<?php

const CLIENTES_ESTADOS  = ['prospecto', 'cliente', 'inactivo'];
const CLIENTES_ORIGENES = ['web', 'referido', 'redes', 'tienda', 'otro'];

// Lee y limpia los filtros que llegan por la URL
function filtros_clientes(array $entrada): array
{
    $q      = is_string($entrada['q'] ?? null) ? trim($entrada['q']) : '';
    $estado = $entrada['estado'] ?? '';
    $origen = $entrada['origen'] ?? '';

    // Lista blanca: un valor inválido (o un arreglo) simplemente se ignora
    if (!in_array($estado, CLIENTES_ESTADOS, true))  $estado = '';
    if (!in_array($origen, CLIENTES_ORIGENES, true)) $origen = '';

    return ['q' => $q, 'estado' => $estado, 'origen' => $origen];
}

// Construye el WHERE y sus parámetros, respetando los permisos del usuario
function where_clientes(array $f): array
{
    $condiciones = [];
    $params = [];

    // El vendedor solo ve lo suyo
    if (!es_admin()) {
        $condiciones[] = 'c.usuario_id = :propio';
        $params[':propio'] = usuario_actual()['id'];
    }
    if ($f['q'] !== '') {
        $condiciones[] = '(c.nombre LIKE :q1 OR c.email LIKE :q2 OR c.empresa LIKE :q3)';
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
    }
    if ($f['estado'] !== '') {
        $condiciones[] = 'c.estado = :estado';
        $params[':estado'] = $f['estado'];
    }
    if ($f['origen'] !== '') {
        $condiciones[] = 'c.origen = :origen';
        $params[':origen'] = $f['origen'];
    }

    $donde = $condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '';
    return [$donde, $params];
}