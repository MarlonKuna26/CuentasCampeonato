-- Script para verificar y arreglar el manejo de decimales en movimientos
-- Ejecutar en phpMyAdmin o consola MySQL

USE campeonato_futbol;

-- 1. Verificar estructura actual
DESCRIBE movimientos;

-- 2. Asegurar que la columna monto esté correctamente configurada para decimales
ALTER TABLE movimientos MODIFY COLUMN monto DECIMAL(10,2) NOT NULL;

-- 3. Probar inserción de decimales (se eliminará después)
INSERT INTO movimientos (semana_id, equipo_id, tipo, concepto, monto) 
VALUES (1, 11, 'DEUDA', 'TEST - Tarjeta amarilla $0.50', 0.50);

-- 4. Verificar que se insertó correctamente
SELECT id, concepto, monto, CONCAT('$', FORMAT(monto, 2)) as monto_formateado
FROM movimientos 
WHERE concepto LIKE 'TEST - %'
ORDER BY id DESC;

-- 5. Eliminar el registro de prueba
DELETE FROM movimientos WHERE concepto LIKE 'TEST - %';

-- 6. Mostrar todos los movimientos actuales con formato correcto
SELECT 
    m.id,
    s.nombre as semana,
    e.nombre as equipo,
    m.tipo,
    m.concepto,
    m.monto as monto_decimal,
    CONCAT('$', FORMAT(m.monto, 2)) as monto_formateado,
    DATE_FORMAT(m.fecha_creacion, '%d/%m/%Y %H:%i') as fecha
FROM movimientos m
JOIN semanas s ON m.semana_id = s.id
JOIN equipos e ON m.equipo_id = e.id
ORDER BY m.fecha_creacion DESC;

-- 7. Verificar totales por tipo para confirmar precisión
SELECT 
    tipo,
    COUNT(*) as cantidad,
    SUM(monto) as total_exacto,
    CONCAT('$', FORMAT(SUM(monto), 2)) as total_formateado
FROM movimientos
GROUP BY tipo;

-- ✅ Si todo funciona correctamente, verás:
-- - La columna monto como DECIMAL(10,2)
-- - Los registros con decimales (0.50, 1.00, etc.) se muestran correctamente
-- - Los totales suman correctamente con precisión decimal