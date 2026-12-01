USE siget_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detalles_auditoria;
DROP TABLE IF EXISTS auditorias;
DROP TABLE IF EXISTS movimientos;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Roles
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(30) NOT NULL UNIQUE
);

-- 2. Usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol_id INT NOT NULL,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rol_id) REFERENCES roles(id)
);

-- 3. Categorías
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

-- 4. Productos
CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    categoria_id INT NOT NULL,
    medida VARCHAR(50) NOT NULL,
    material VARCHAR(50) NOT NULL,
    unidad_medida ENUM('Unidad', 'Caja', 'Paquete') NOT NULL DEFAULT 'Unidad',
    precio_compra DECIMAL(10,2) NOT NULL CHECK (precio_compra >= 0),
    precio_venta DECIMAL(10,2) NOT NULL CHECK (precio_venta >= 0),
    stock_actual INT NOT NULL DEFAULT 0 CHECK (stock_actual >= 0),
    stock_minimo INT NOT NULL DEFAULT 10 CHECK (stock_minimo >= 0),
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);

-- 5. Movimientos (Trazabilidad inmutable)
CREATE TABLE movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    tipo ENUM('ENTRADA', 'SALIDA', 'AJUSTE') NOT NULL,
    cantidad INT NOT NULL CHECK (cantidad > 0),
    stock_anterior INT NOT NULL,
    stock_resultante INT NOT NULL CHECK (stock_resultante >= 0),
    fecha_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    usuario_id INT NOT NULL,
    justificacion TEXT NOT NULL,
    FOREIGN KEY (producto_id) REFERENCES productos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- 6. Auditorías físicas
CREATE TABLE auditorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    usuario_id INT NOT NULL,
    estado ENUM('PENDIENTE', 'AJUSTADA', 'CERRADA') DEFAULT 'PENDIENTE',
    observaciones TEXT,
    autorizado_por INT NULL,
    fecha_autorizacion DATETIME NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (autorizado_por) REFERENCES usuarios(id)
);

-- 7. Detalles de auditoría
CREATE TABLE detalles_auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    auditoria_id INT NOT NULL,
    producto_id INT NOT NULL,
    stock_sistema INT NOT NULL,
    conteo_fisico INT NOT NULL CHECK (conteo_fisico >= 0),
    diferencia INT NOT NULL,
    ajustado BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (auditoria_id) REFERENCES auditorias(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);

-- Datos iniciales: Roles y Categorías
INSERT INTO roles (nombre) VALUES ('Administrador'), ('Operador');

INSERT INTO categorias (nombre) VALUES 
('Tornillo'), ('Tuerca'), ('Arandela'), ('Perno'), ('Remache'), ('Chazo'), ('Varilla');

-- 20 Productos (Los 5 primeros son los exactos de la Prueba Empresarial)
INSERT INTO productos (codigo, nombre, categoria_id, medida, material, unidad_medida, precio_compra, precio_venta, stock_actual, stock_minimo) VALUES
('TOR-001', 'Tornillo hexagonal M6 × 20', 1, 'M6 x 20mm', 'Acero', 'Unidad', 150, 300, 100, 20),
('TUE-001', 'Tuerca hexagonal M6', 2, 'M6', 'Acero', 'Unidad', 80, 150, 200, 30),
('ARA-001', 'Arandela plana M6', 3, 'M6', 'Galvanizado', 'Unidad', 50, 100, 150, 30),
('PER-001', 'Perno M8 × 40', 4, 'M8 x 40mm', 'Acero grado 8', 'Unidad', 400, 750, 80, 15),
('REM-001', 'Remache de aluminio', 5, '1/8 x 1/2', 'Aluminio', 'Unidad', 60, 120, 250, 50),
('TOR-002', 'Tornillo drywall punta fina', 1, '6 x 1"', 'Acero fosfatado', 'Caja', 8500, 12000, 40, 10),
('TOR-003', 'Tornillo autoperforante hexagonal', 1, '10 x 3/4"', 'Zincado', 'Unidad', 120, 250, 300, 50),
('TOR-004', 'Tornillo cabeza avellanada', 1, 'M4 x 16mm', 'Inoxidable', 'Unidad', 180, 350, 120, 20),
('TOR-005', 'Tornillo para madera', 1, '8 x 2"', 'Acero', 'Paquete', 4500, 7000, 15, 20),
('TUE-002', 'Tuerca de seguridad nylon M8', 2, 'M8', 'Inoxidable', 'Unidad', 200, 400, 90, 20),
('TUE-003', 'Tuerca mariposa 1/4"', 2, '1/4"', 'Galvanizado', 'Unidad', 250, 500, 60, 15),
('TUE-004', 'Tuerca ciega cromada M6', 2, 'M6', 'Cromado', 'Unidad', 300, 550, 0, 10),
('ARA-002', 'Arandela de presión M8', 3, 'M8', 'Acero', 'Unidad', 90, 180, 180, 30),
('ARA-003', 'Arandela plana ancha 3/8"', 3, '3/8"', 'Galvanizado', 'Unidad', 110, 220, 140, 25),
('PER-002', 'Perno carruaje 5/16 x 2"', 4, '5/16 x 2"', 'Galvanizado', 'Unidad', 350, 650, 75, 15),
('PER-003', 'Perno expansivo 3/8 x 3"', 4, '3/8 x 3"', 'Acero', 'Unidad', 1200, 2200, 50, 10),
('REM-002', 'Remache pop ciego 3/16', 5, '3/16 x 5/8"', 'Aluminio', 'Caja', 14000, 21000, 12, 5),
('CHA-001', 'Chazo plástico 1/4"', 6, '1/4"', 'Nylon', 'Paquete', 3000, 5500, 8, 10),
('CHA-002', 'Chazo metálico camisa 3/8"', 6, '3/8"', 'Acero', 'Unidad', 900, 1600, 45, 10),
('VAR-001', 'Varilla roscada 1 metro', 7, '3/8" x 1m', 'Galvanizado', 'Unidad', 5500, 9000, 25, 5);
