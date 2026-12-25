<?php
// Variable esperada: $titulo
$paginaActual = basename($_SERVER['SCRIPT_NAME']);

function enlace_menu(string $archivo, string $texto, array $tambien = []): string
{
    global $paginaActual;
    $activo = ($paginaActual === $archivo || in_array($paginaActual, $tambien, true)) ? 'activo' : '';
    return '<a class="' . $activo . '" href="' . $archivo . '">' . $texto . '</a>';
}

// Devuelve una insignia según qué tan cerca esté el seguimiento
function etiqueta_seguimiento(?string $fecha): string
{
    if (!$fecha) {
        return '<span style="color:var(--texto-suave)">—</span>';
    }

    $hoy  = new DateTime('today');
    $dias = (int)$hoy->diff(new DateTime($fecha))->format('%r%a');   // negativo = ya pasó

    if ($dias < 0) {
        return '<span class="badge vencido">Vencido (hace ' . abs($dias) . ' d)</span>';
    }
    if ($dias === 0) {
        return '<span class="badge hoy">Hoy</span>';
    }
    return '<span class="badge proximo">En ' . $dias . ' d</span>';
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titulo ?? 'GameTech CRM') ?> - GameTech CRM</title>
    <link rel="stylesheet" href="/css/estilos.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="logo">🎮 GameTech CRM</div>
        <nav>
            <?= enlace_menu('dashboard.php', '📊 Dashboard') ?>
            <?= enlace_menu('clientes.php', '👥 Clientes', ['cliente.php', 'cliente_crear.php', 'cliente_editar.php']) ?>
            <?= enlace_menu('oportunidades.php', '💰 Oportunidades', ['oportunidad_crear.php']) ?>
            <?= enlace_menu('index.php', '🖥️ Productos', ['crear.php', 'producto_editar.php']) ?>
            <?php if (usuario_actual()['rol'] === 'admin'): ?>
                <?= enlace_menu('auditoria.php', '📜 Auditoría') ?>
    <?= enlace_menu('usuarios.php', '🔐 Usuarios', ['usuario_crear.php', 'usuario_editar.php']) ?>
<?php endif; ?>
        </nav>
        <div class="usuario">
            <?= htmlspecialchars(usuario_actual()['nombre']) ?><br>
            <form method="POST" action="logout.php" style="margin-top:8px">
                <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
                <button type="submit" class="chico secundario btn">Salir</button>
            </form>
        </div>
    </aside>
    <main class="contenido">