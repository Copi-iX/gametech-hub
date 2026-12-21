USE gametech;

CREATE TABLE IF NOT EXISTS clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  telefono VARCHAR(30),
  empresa VARCHAR(120),
  estado ENUM('prospecto','cliente','inactivo') NOT NULL DEFAULT 'prospecto',
  origen ENUM('web','referido','redes','tienda','otro') NOT NULL DEFAULT 'otro',
  notas TEXT,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS interacciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT NOT NULL,
  tipo ENUM('llamada','correo','whatsapp','reunion','nota') NOT NULL,
  detalle TEXT NOT NULL,
  fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS oportunidades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT NOT NULL,
  producto_id INT NULL,
  titulo VARCHAR(150) NOT NULL,
  valor DECIMAL(12,2) NOT NULL DEFAULT 0,
  etapa ENUM('nuevo','contactado','propuesta','negociacion','ganado','perdido') NOT NULL DEFAULT 'nuevo',
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
);

INSERT INTO clientes (nombre, email, telefono, empresa, estado, origen) VALUES
('Laura Gómez', 'laura@example.com', '3001234567', 'CyberCafé Barranquilla', 'cliente', 'referido'),
('Andrés Pérez', 'andres@example.com', '3109876543', NULL, 'prospecto', 'redes');