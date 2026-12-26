# GameTech CRM

CRM en PHP y MySQL para una tienda de hardware y videojuegos.

## Funciones
- Clientes con historial de interacciones y seguimientos
- Pipeline de oportunidades por etapas
- Catálogo de productos (solo administradores)
- Dashboard con métricas, filtros, paginación y exportación a CSV
- Usuarios con roles (admin / vendedor) y permisos por cliente
- Registro de auditoría
- Seguridad: CSRF, sentencias preparadas, límite de intentos de login

## Instalación local
1. Instala XAMPP y arranca MySQL.
2. En phpMyAdmin crea la base `gametech` (utf8mb4_unicode_ci) e importa `database/schema_completo.sql`.
3. Crea el usuario de la app:
   CREATE USER 'gametech_app'@'localhost' IDENTIFIED BY 'tu_clave';
   GRANT SELECT, INSERT, UPDATE, DELETE ON gametech.* TO 'gametech_app'@'localhost';
4. Copia `config/config.example.git.php` a `config/config.php` y pon tus datos.
5. Crea la carpeta `logs/`.
6. Crea el primer administrador ejecutando esto en la terminal: `php database/crear_admin.php`
7. Arranca el servidor: `php -S localhost:8000 -t public`

## Pruebas
    composer install
    vendor\bin\phpunit

## Estructura
- `public/`: páginas accesibles desde el navegador
- `src/`: lógica compartida (auth, filtros, validaciones, auditoría)
- `config/`: configuración (`config.php` no se sube a Git)
- `database/`: esquema SQL
- `tests/`: pruebas PHPUnit