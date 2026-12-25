<?php
/**
 * Espera estas variables, definidas por quien incluye el archivo:
 * @var array $datos       Valores actuales del formulario
 * @var array $vendedores  Lista de vendedores (vacía si no es admin)
 */
$vendedores ??= [];
$datos ??= [];
?>
<p><label>Nombre: <input type="text" name="nombre" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>"></label></p>
<p><label>Email: <input type="email" name="email" value="<?= htmlspecialchars($datos['email'] ?? '') ?>"></label></p>
<p><label>Teléfono: <input type="text" name="telefono" value="<?= htmlspecialchars($datos['telefono'] ?? '') ?>"></label></p>
<p><label>Empresa: <input type="text" name="empresa" value="<?= htmlspecialchars($datos['empresa'] ?? '') ?>"></label></p>

<p><label>Estado:
    <select name="estado">
        <?php foreach (CLIENTES_ESTADOS as $op): ?>
            <option value="<?= $op ?>" <?= ($datos['estado'] ?? '') === $op ? 'selected' : '' ?>><?= ucfirst($op) ?></option>
        <?php endforeach; ?>
    </select></label></p>

<p><label>Origen:
    <select name="origen">
        <?php foreach (CLIENTES_ORIGENES as $op): ?>
            <option value="<?= $op ?>" <?= ($datos['origen'] ?? '') === $op ? 'selected' : '' ?>><?= ucfirst($op) ?></option>
        <?php endforeach; ?>
    </select></label></p>

<?php if (es_admin()): ?>
    <p><label>Vendedor responsable:
        <select name="usuario_id">
            <?php foreach ($vendedores as $v): ?>
                <option value="<?= $v['id'] ?>"
                    <?= (int)($datos['usuario_id'] ?? 0) === (int)$v['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($v['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select></label></p>
<?php endif; ?>

<p><label>Próximo contacto (opcional):
    <input type="date" name="proximo_contacto" value="<?= htmlspecialchars($datos['proximo_contacto'] ?? '') ?>"></label></p>

<p><label>Notas:<br><textarea name="notas"><?= htmlspecialchars($datos['notas'] ?? '') ?></textarea></label></p>