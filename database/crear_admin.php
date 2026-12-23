<?php
// Uso: php database/crear_admin.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo se ejecuta desde la terminal.');
}

require __DIR__ . '/../config/database.php';

function leer_clave(string $mensaje): string
{
    echo $mensaje;
    if (stripos(PHP_OS, 'WIN') === 0) {
        // PowerShell lee la clave sin mostrarla
        $cmd = 'powershell -NoProfile -Command "$p = Read-Host -AsSecureString; '
             . '[Runtime.InteropServices.Marshal]::PtrToStringAuto('
             . '[Runtime.InteropServices.Marshal]::SecureStringToBSTR($p))"';
        $clave = rtrim((string)shell_exec($cmd), "\r\n");
    } else {
        shell_exec('stty -echo');
        $clave = rtrim((string)fgets(STDIN), "\r\n");
        shell_exec('stty echo');
        echo "\n";
    }
    return $clave;
}

$pdo = conectar();

$existe = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'")->fetchColumn();
if ($existe > 0) {
    exit("Ya existe un administrador. Usa el CRM para crear más usuarios.\n");
}

echo "Crear el primer administrador\n";
$nombre = trim((string)readline('Nombre: '));
$email  = trim((string)readline('Email: '));

if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Nombre o email no válidos.\n");
}

$clave  = leer_clave('Contraseña (mínimo 8 caracteres): ');
$clave2 = leer_clave('Repite la contraseña: ');

if (strlen($clave) < 8 || $clave !== $clave2) {
    exit("Las contraseñas no coinciden o son demasiado cortas.\n");
}

$stmt = $pdo->prepare(
    'INSERT INTO usuarios (nombre, email, password_hash, rol)
     VALUES (:nombre, :email, :hash, :rol)'
);
$stmt->execute([
    ':nombre' => $nombre,
    ':email'  => mb_strtolower($email),
    ':hash'   => password_hash($clave, PASSWORD_DEFAULT),
    ':rol'    => 'admin',
]);

echo "Administrador creado: $email\n";