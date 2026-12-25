<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/auditoria.php';

iniciar_sesion_segura();

if (usuario_actual()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();

    $email    = normalizar_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $pdo = conectar();

    if (login_bloqueado($pdo, $email)) {
        // No se verifica la contraseña, ni siquiera si fuera la correcta
        $error = 'Demasiados intentos fallidos. Espera ' . LOGIN_VENTANA_MIN . ' minutos e inténtalo de nuevo.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            limpiar_fallos_login($pdo, $email);
            session_regenerate_id(true);
            $_SESSION['usuario'] = [
                'id'     => $usuario['id'],
                'nombre' => $usuario['nombre'],
                'email'  => $usuario['email'],
                'rol'    => $usuario['rol'],
            ];
            header('Location: dashboard.php');
            exit;
        }

        registrar_fallo_login($pdo, $email);
        $error = 'Email o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión - GameTech CRM</title>
    <link rel="stylesheet" href="/css/estilos.css">
</head>
<body class="login-pagina">
    <div class="login-caja">
        <div class="logo">🎮 GameTech CRM</div>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" class="formulario" style="border:0; padding:0; background:none;">
            <input type="hidden" name="csrf" value="<?= token_csrf() ?>">
            <label>Email <input type="email" name="email" required></label>
            <label>Contraseña <input type="password" name="password" required></label>
            <button type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>