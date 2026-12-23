# GameTech CRM

CRM en PHP y MySQL para una tienda de hardware y videojuegos:
clientes, oportunidades, seguimientos, usuarios con roles y dashboard.

## Instalación local
1. Instala XAMPP y arranca MySQL.
2. En phpMyAdmin crea la base `gametech` (cotejamiento utf8mb4_unicode_ci) e importa `schema_completo.sql`.
3. Crea el usuario de la app (ver `config/config.example.git.php`):
   CREATE USER 'gametech_app'@'localhost' IDENTIFIED BY 'tu_clave';
   GRANT SELECT, INSERT, UPDATE, DELETE ON gametech.* TO 'gametech_app'@'localhost';
4. Crea la carpeta `logs/`.
5. Ejecuta `php -S localhost:8000 -t public`.
6. Crea el primer administrador: `php database/crear_admin.php`
