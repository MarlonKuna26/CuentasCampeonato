-- Agregar tabla de gastos por semana
CREATE TABLE IF NOT EXISTS gastos_semana (
    id INT AUTO_INCREMENT PRIMARY KEY,
    semana_id INT NOT NULL,
    concepto VARCHAR(255) NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (semana_id) REFERENCES semanas(id) ON DELETE CASCADE
);