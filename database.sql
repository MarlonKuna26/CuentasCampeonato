-- Base de datos: campeonato_futbol
-- Script SQL completo para crear la base de datos y tablas

CREATE DATABASE IF NOT EXISTS campeonato_futbol;
USE campeonato_futbol;

-- Tabla de equipos
CREATE TABLE equipos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    nota TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de semanas
CREATE TABLE semanas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_semana INT NOT NULL,
    nombre VARCHAR(50) NOT NULL,
    fecha_inicio DATE,
    fecha_fin DATE,
    activa BOOLEAN DEFAULT FALSE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de movimientos
CREATE TABLE movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    semana_id INT NOT NULL,
    equipo_id INT NOT NULL,
    tipo ENUM('INGRESO', 'DEUDA') NOT NULL,
    concepto VARCHAR(255) NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    imagen VARCHAR(255),
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (semana_id) REFERENCES semanas(id) ON DELETE CASCADE,
    FOREIGN KEY (equipo_id) REFERENCES equipos(id) ON DELETE CASCADE
);

-- Índices para mejorar rendimiento
CREATE INDEX idx_movimientos_semana ON movimientos(semana_id);
CREATE INDEX idx_movimientos_equipo ON movimientos(equipo_id);
CREATE INDEX idx_semanas_activa ON semanas(activa);

-- Insertar datos de ejemplo
INSERT INTO equipos (nombre, nota) VALUES 
('Águilas FC', 'Equipo fundado en 2020'),
('Tigres Unidos', 'Campeón temporada anterior'),
('Halcones', ''),
('Leones del Sur', 'Equipo juvenil'),
('Pumas Dorados', 'Nuevo en el campeonato');

INSERT INTO semanas (numero_semana, nombre, fecha_inicio, fecha_fin, activa) VALUES 
(1, 'Semana 1', '2024-01-08', '2024-01-14', FALSE),
(2, 'Semana 2', '2024-01-15', '2024-01-21', FALSE),
(3, 'Semana 3', '2024-01-22', '2024-01-28', TRUE),
(4, 'Semana 4', '2024-01-29', '2024-02-04', FALSE);

-- Insertar datos de ejemplo más realistas
-- Semana 1: Inscripciones
INSERT INTO movimientos (semana_id, equipo_id, tipo, concepto, monto) VALUES 
(1, 1, 'INGRESO', 'Pago inscripción Semana 1', 50000.00),
(1, 2, 'INGRESO', 'Pago inscripción Semana 1', 50000.00),
(1, 3, 'INGRESO', 'Pago inscripción Semana 1', 50000.00),
(1, 4, 'DEUDA', 'Debe inscripción Semana 1', 50000.00),
(1, 5, 'DEUDA', 'Debe inscripción Semana 1', 50000.00),

-- Semana 1: Multas y extras
(1, 1, 'DEUDA', 'Tarjeta amarilla - Jornada 1', 5000.00),
(1, 2, 'DEUDA', 'Tarjeta roja - Jornada 1', 15000.00),

-- Semana 2: Pagos y deudas
(2, 1, 'INGRESO', 'Pago tarjeta amarilla Semana 1', 5000.00),
(2, 1, 'INGRESO', 'Pago cuota Semana 2', 30000.00),
(2, 2, 'INGRESO', 'Pago cuota Semana 2', 30000.00),
(2, 3, 'INGRESO', 'Pago cuota Semana 2', 30000.00),
(2, 4, 'INGRESO', 'Pago inscripción pendiente', 50000.00),
(2, 5, 'DEUDA', 'Debe cuota Semana 2', 30000.00),
(2, 2, 'DEUDA', 'Tarjeta amarilla - Jornada 2', 5000.00),
(2, 3, 'DEUDA', 'Balón perdido - Jornada 2', 10000.00),

-- Semana 3: Más movimientos
(3, 1, 'INGRESO', 'Pago cuota Semana 3', 35000.00),
(3, 2, 'INGRESO', 'Pago multa Semana 2', 5000.00),
(3, 2, 'INGRESO', 'Pago cuota Semana 3', 35000.00),
(3, 3, 'INGRESO', 'Pago cuota Semana 3', 35000.00),
(3, 4, 'INGRESO', 'Pago cuota Semana 3', 35000.00),
(3, 5, 'DEUDA', 'Debe cuota Semana 3', 35000.00),
(3, 1, 'DEUDA', 'Tarjeta roja - Jornada 3', 15000.00),
(3, 4, 'DEUDA', 'Tarjeta amarilla - Jornada 3', 5000.00);