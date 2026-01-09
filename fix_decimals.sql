-- Script para arreglar el manejo de decimales (0.50) en la base de datos existente
-- Mantiene todos los datos actuales

USE campeonato_futbol;

-- Verificar la estructura actual de la tabla movimientos
DESCRIBE movimientos;

-- La columna monto ya está como DECIMAL(10,2) que es correcto
-- Pero vamos a asegurar que esté bien configurada
ALTER TABLE movimientos MODIFY COLUMN monto DECIMAL(10,2) NOT NULL;

-- Probar que funciona insertando una tarjeta amarilla de 0.50
-- (se puede eliminar después de probar)
INSERT INTO movimientos (semana_id, equipo_id, tipo, concepto, monto) 
VALUES (1, 11, 'DEUDA', 'PRUEBA - Tarjeta amarilla', 0.50);

-- Verificar que se insertó correctamente
SELECT id, concepto, monto 
FROM movimientos 
WHERE concepto = 'PRUEBA - Tarjeta amarilla';

-- Eliminar la prueba
DELETE FROM movimientos WHERE concepto = 'PRUEBA - Tarjeta amarilla';

-- Verificar todos los movimientos actuales con formato correcto
SELECT 
    m.id,
    s.nombre as semana,
    e.nombre as equipo,
    m.tipo,
    m.concepto,
    CONCAT('$', FORMAT(m.monto, 2)) as monto_formateado,
    m.fecha_creacion
FROM movimientos m
JOIN semanas s ON m.semana_id = s.id
JOIN equipos e ON m.equipo_id = e.id
ORDER BY m.fecha_creacion DESC;