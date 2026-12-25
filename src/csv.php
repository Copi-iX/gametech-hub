<?php

// Neutraliza fórmulas: Excel ejecuta celdas que empiezan con = + - @
function celda_segura($valor): string
{
    $texto = (string)($valor ?? '');
    if ($texto !== '' && in_array($texto[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)) {
        return "'" . $texto;
    }
    return $texto;
}