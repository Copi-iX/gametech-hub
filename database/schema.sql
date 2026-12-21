CREATE DATABASE IF NOT EXISTS gametech
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE gametech;

CREATE TABLE IF NOT EXISTS productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  categoria VARCHAR(60) NOT NULL,
  precio DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  descripcion TEXT,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO productos (nombre, categoria, precio, stock, descripcion) VALUES
('Teclado mecánico RGB', 'Periféricos', 129000, 15, 'Switches rojos, retroiluminado'),
('Mouse gamer 16000 DPI', 'Periféricos', 89000, 25, 'Ergonómico, 6 botones'),
('RTX 4060 8GB', 'Tarjetas gráficas', 1450000, 5, 'Ideal para 1080p en ultra');