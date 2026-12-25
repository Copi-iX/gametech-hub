<?php

// Valida una fecha en formato AAAA-MM-DD, incluyendo que exista en el calendario
function fecha_valida(string $f): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d !== false && $d->format('Y-m-d') === $f;
}