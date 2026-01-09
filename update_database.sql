-- Script de actualización para base de datos existente
-- Permite manejar montos en USD con centavos (ej: $0.50, $1.00, $10.00)

USE campeonato_futbol;

-- Verificar y asegurar que la columna monto puede manejar decimales correctamente
ALTER TABLE movimientos MODIFY COLUMN monto DECIMAL(10,2) NOT NULL;

-- Limpiar datos de ejemplo anteriores (opcional - solo si quieres empezar desde cero)
-- DELETE FROM movimientos;

-- Insertar ejemplos actualizados con el nuevo sistema de USD
-- Solo ejecutar si la tabla está vacía o quieres datos de ejemplo

-- Verificar si existen movimientos
SELECT COUNT(*) as total_movimientos FROM movimientos;

-- Si quieres limpiar e insertar datos de ejemplo, descomenta las siguientes líneas:
/*
DELETE FROM movimientos;

-- Insertar datos de ejemplo con sistema real de pagos ($10 USD base + multas por tarjetas)
INSERT INTO movimientos (semana_id, equipo_id, tipo, concepto, monto) VALUES 
-- Semana 1: Pagos semanales y multas por tarjetas
-- Pagos de cuota semanal ($10 USD)
(1, 1, 'INGRESO', 'Pago semanal ($10)', 10.00),
(1, 2, 'INGRESO', 'Pago semanal ($10)', 10.00),
(1, 3, 'INGRESO', 'Pago semanal ($10)', 10.00),

-- Equipos que deben la cuota semanal
(1, 4, 'DEUDA', 'Debe pago semanal ($10)', 10.00),
(1, 5, 'DEUDA', 'Debe pago semanal ($10)', 10.00),

-- Multas por tarjetas Semana 1
(1, 1, 'DEUDA', 'Tarjeta amarilla (+$0.50)', 0.50),
(1, 2, 'DEUDA', 'Tarjeta roja (+$1.00)', 1.00),
(1, 3, 'DEUDA', '2 Tarjetas amarillas (+$1.00)', 1.00),

-- Semana 2: Pagos y nuevas deudas
(2, 1, 'INGRESO', 'Pago tarjeta amarilla Semana 1', 0.50),
(2, 1, 'INGRESO', 'Pago semanal Semana 2', 10.00),
(2, 2, 'INGRESO', 'Pago tarjeta roja Semana 1', 1.00),
(2, 2, 'INGRESO', 'Pago semanal Semana 2', 10.00),
(2, 3, 'INGRESO', 'Pago multas Semana 1', 1.00),
(2, 3, 'INGRESO', 'Pago semanal Semana 2', 10.00),
(2, 4, 'INGRESO', 'Pago semanal Semana 1 pendiente', 10.00),
(2, 4, 'INGRESO', 'Pago semanal Semana 2', 10.00),

-- Equipos que siguen debiendo
(2, 5, 'DEUDA', 'Debe pago semanal Semana 2', 10.00),

-- Nuevas multas por tarjetas Semana 2
(2, 2, 'DEUDA', 'Tarjeta amarilla (+$0.50)', 0.50),
(2, 4, 'DEUDA', 'Tarjeta roja (+$1.00)', 1.00),

-- Semana 3: Más movimientos
(3, 1, 'INGRESO', 'Pago semanal Semana 3', 10.00),
(3, 2, 'INGRESO', 'Pago multa Semana 2', 0.50),
(3, 2, 'INGRESO', 'Pago semanal Semana 3', 10.00),
(3, 3, 'INGRESO', 'Pago semanal Semana 3', 10.00),
(3, 4, 'INGRESO', 'Pago multa Semana 2', 1.00),
(3, 4, 'INGRESO', 'Pago semanal Semana 3', 10.00),

-- Deudas pendientes
(3, 5, 'DEUDA', 'Debe pago semanal Semana 3', 10.00),

-- Nuevas multas por tarjetas Semana 3
(3, 1, 'DEUDA', 'Tarjeta roja (+$1.00)', 1.00),
(3, 3, 'DEUDA', 'Tarjeta amarilla (+$0.50)', 0.50);
*/

-- Verificar que los datos se insertaron correctamente
SELECT 
    m.id,
    s.nombre as semana,
    e.nombre as equipo,
    m.tipo,
    m.concepto,
    CONCAT('$', FORMAT(m.monto, 2)) as monto_usd
FROM movimientos m
JOIN semanas s ON m.semana_id = s.id
JOIN equipos e ON m.equipo_id = e.id
ORDER BY m.semana_id, m.fecha_creacion;

-- Mostrar totales por semana
SELECT 
    s.nombre as semana,
    CONCAT('$', FORMAT(SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE 0 END), 2)) as total_ingresos,
    CONCAT('$', FORMAT(SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END), 2)) as total_deudas,
    CONCAT('$', FORMAT(SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE -m.monto END), 2)) as saldo_neto
FROM movimientos m
JOIN semanas s ON m.semana_id = s.id
GROUP BY s.id, s.nombre
ORDER BY s.numero_semana;