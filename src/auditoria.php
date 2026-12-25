<?php

// Registra quién hizo qué. Nunca guardes contraseñas ni contenido sensible en $detalle.
function auditar(string $accion, string $entidad, ?int $entidadId = null, string $detalle = ''): void
{
    $u = usuario_actual();

    try {
        $stmt = conectar()->prepare(
            'INSERT INTO auditoria (usuario_id, usuario_nombre, accion, entidad, entidad_id, detalle, ip)
             VALUES (:uid, :nombre, :accion, :entidad, :eid, :detalle, :ip)'
        );
        $stmt->execute([
            ':uid'     => $u['id'] ?? null,
            ':nombre'  => $u['nombre'] ?? 'Sistema',
            ':accion'  => $accion,
            ':entidad' => $entidad,
            ':eid'     => $entidadId,
            ':detalle' => mb_substr($detalle, 0, 255),
            ':ip'      => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        ]);
    } catch (PDOException $e) {
        // Un fallo de auditoría se registra en el log, pero no tumba la operación del usuario
        error_log('Fallo de auditoría: ' . $e->getMessage());
    }
}