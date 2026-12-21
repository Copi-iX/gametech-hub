<?php
require_once __DIR__ . '/../config/entorno.php';
// Valida una fecha en formato AAAA-MM-DD, incluyendo que exista en el calendario
function fecha_valida(string $f): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d !== false && $d->format('Y-m-d') === $f;
}

function iniciar_sesion_segura(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');   // rechaza IDs de sesión inventados
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => (bool)config('cookie_segura', false),   // solo viaja por HTTPS
        ]);
        session_start();
    }
}

function usuario_actual(): ?array
{
    // Se calcula una sola vez por petición, aunque la llames muchas veces
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }

    iniciar_sesion_segura();

    $id = $_SESSION['usuario']['id'] ?? null;
    if (!$id) {
        return $cache = null;
    }

    // auth.php puede cargarse sin database.php (por ejemplo en logout.php)
    if (!function_exists('conectar')) {
        require __DIR__ . '/../config/database.php';
    }

    $stmt = conectar()->prepare('SELECT id, nombre, email, rol FROM usuarios WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $fila = $stmt->fetch();

    if (!$fila) {
        // El usuario fue borrado: se cierra su sesión
        unset($_SESSION['usuario']);
        return $cache = null;
    }

    // Refresca la sesión con los datos actuales (rol, nombre, email)
    $_SESSION['usuario'] = $fila;
    return $cache = $fila;
}

function requerir_login(): void
{
    if (!usuario_actual()) {
        header('Location: login.php');
        exit;
    }
}

function requerir_admin(): void
{
    requerir_login();
    if (usuario_actual()['rol'] !== 'admin') {
        http_response_code(403);
        die('No tienes permiso para ver esta página.');
    }
}

function token_csrf(): string
{
    iniciar_sesion_segura();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verificar_csrf(): void
{
    iniciar_sesion_segura();
    $enviado = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $enviado)) {
        http_response_code(403);
        die('Solicitud no válida (token CSRF).');
    }
}

function es_admin(): bool
{
    return (usuario_actual()['rol'] ?? '') === 'admin';
}

function obtener_cliente_permitido(PDO $pdo, int $id): array
{
    $sql = 'SELECT * FROM clientes WHERE id = :id';
    $params = [':id' => $id];

    if (!es_admin()) {
        $sql .= ' AND usuario_id = :u';
        $params[':u'] = usuario_actual()['id'];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cliente = $stmt->fetch();

    if (!$cliente) {
        http_response_code(404);
        die('Cliente no encontrado.');
    }
    return $cliente;
}

function puede_ver_oportunidad(PDO $pdo, int $id): bool
{
    $sql = 'SELECT COUNT(*) FROM oportunidades o
            JOIN clientes c ON c.id = o.cliente_id
            WHERE o.id = :id';
    $params = [':id' => $id];

    if (!es_admin()) {
        $sql .= ' AND c.usuario_id = :u';
        $params[':u'] = usuario_actual()['id'];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn() > 0;
}

const LOGIN_MAX_POR_CUENTA = 5;    // fallos por (email + IP) en la ventana
const LOGIN_MAX_POR_IP     = 20;   // fallos desde una misma IP, con cualquier email
const LOGIN_VENTANA_MIN    = 15;   // minutos que dura el bloqueo

function ip_cliente(): string
{
    // REMOTE_ADDR es la única IP confiable; X-Forwarded-For lo puede falsificar cualquiera
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function normalizar_email(string $email): string
{
    return mb_substr(mb_strtolower(trim($email)), 0, 150);
}

function login_bloqueado(PDO $pdo, string $email): bool
{
    $ip = ip_cliente();
    $ventana = 'creado_en > (NOW() - INTERVAL ' . LOGIN_VENTANA_MIN . ' MINUTE)';

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_intentos WHERE email = :e AND ip = :i AND $ventana");
    $stmt->execute([':e' => $email, ':i' => $ip]);
    if ((int)$stmt->fetchColumn() >= LOGIN_MAX_POR_CUENTA) {
        return true;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_intentos WHERE ip = :i AND $ventana");
    $stmt->execute([':i' => $ip]);
    return (int)$stmt->fetchColumn() >= LOGIN_MAX_POR_IP;
}

function registrar_fallo_login(PDO $pdo, string $email): void
{
    $stmt = $pdo->prepare('INSERT INTO login_intentos (email, ip) VALUES (:e, :i)');
    $stmt->execute([':e' => $email, ':i' => ip_cliente()]);

    // Limpieza: borra registros de más de un día
    $pdo->exec('DELETE FROM login_intentos WHERE creado_en < (NOW() - INTERVAL 1 DAY)');
}

function limpiar_fallos_login(PDO $pdo, string $email): void
{
    $stmt = $pdo->prepare('DELETE FROM login_intentos WHERE email = :e AND ip = :i');
    $stmt->execute([':e' => $email, ':i' => ip_cliente()]);
}