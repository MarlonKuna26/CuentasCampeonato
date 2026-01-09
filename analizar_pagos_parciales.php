<?php
require_once 'db.php';

echo "<h1>Análisis de pagos parciales - Semana 3</h1>";

// Buscar todos los ingresos de exactamente $5.00 en semana 3
$stmt = $pdo->prepare("
    SELECT m.id, m.equipo_id, e.nombre, m.monto, m.concepto, m.tipo
    FROM movimientos m
    JOIN equipos e ON m.equipo_id = e.id
    WHERE m.semana_id = 3 AND m.monto = 5.00
    ORDER BY m.equipo_id, m.tipo
");
$stmt->execute();
$pagos_5_dolares = $stmt->fetchAll();

echo "<h2>Todos los movimientos de $5.00 en semana 3:</h2>";
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr style='background: #f0f0f0;'>";
echo "<th>ID</th><th>Equipo</th><th>Tipo</th><th>Monto</th><th>Concepto</th>";
echo "</tr>";

foreach ($pagos_5_dolares as $pago) {
    $color = $pago['tipo'] == 'INGRESO' ? '#e0ffe0' : '#ffe0e0';
    echo "<tr style='background: $color;'>";
    echo "<td>" . $pago['id'] . "</td>";
    echo "<td>" . $pago['nombre'] . "</td>";
    echo "<td>" . $pago['tipo'] . "</td>";
    echo "<td>$" . number_format($pago['monto'], 2) . "</td>";
    echo "<td>" . htmlspecialchars($pago['concepto']) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Buscar ingresos de $10.00 que podrían ser problemáticos
echo "<h2>Ingresos de $10.00 que podrían tener deudas asociadas:</h2>";
$stmt = $pdo->prepare("
    SELECT 
        i.id as ingreso_id,
        i.equipo_id,
        e.nombre,
        i.monto as ingreso_monto,
        i.concepto as ingreso_concepto,
        d.id as deuda_id,
        d.monto as deuda_monto,
        d.concepto as deuda_concepto
    FROM movimientos i
    JOIN equipos e ON i.equipo_id = e.id
    LEFT JOIN movimientos d ON i.equipo_id = d.equipo_id 
        AND d.semana_id = 3 
        AND d.tipo = 'DEUDA'
        AND d.monto > 0
    WHERE i.semana_id = 3 
        AND i.tipo = 'INGRESO' 
        AND i.monto = 10.00
        AND d.id IS NOT NULL
    ORDER BY i.equipo_id
");
$stmt->execute();
$ingresos_con_deudas = $stmt->fetchAll();

if (count($ingresos_con_deudas) > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>Equipo</th><th>Ingreso $10</th><th>Deuda</th><th>¿Problemático?</th>";
    echo "</tr>";
    
    foreach ($ingresos_con_deudas as $mov) {
        $problematico = ($mov['ingreso_monto'] == 10.00 && $mov['deuda_monto'] >= 5.00) ? "⚠️ SÍ" : "✅ NO";
        echo "<tr>";
        echo "<td>" . $mov['nombre'] . "</td>";
        echo "<td>$10.00 - " . htmlspecialchars($mov['ingreso_concepto']) . "</td>";
        echo "<td>$" . number_format($mov['deuda_monto'], 2) . " - " . htmlspecialchars($mov['deuda_concepto']) . "</td>";
        echo "<td>" . $problematico . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Calcular el total que DEBERÍA ser
echo "<h2>Cálculo correcto esperado:</h2>";
$stmt = $pdo->prepare("SELECT COUNT(*) as total_ingresos FROM movimientos WHERE semana_id = 3 AND tipo = 'INGRESO'");
$stmt->execute();
$total_mov = $stmt->fetch()['total_ingresos'];

echo "<p><strong>Total movimientos de ingreso:</strong> $total_mov</p>";
echo "<p><strong>Si todos fueran de $10:</strong> $" . number_format($total_mov * 10, 2) . "</p>";
echo "<p><strong>Pero algunos son de $5 (pagos parciales)</strong></p>";
echo "<p><strong>Total actual en sistema:</strong> $296.00</p>";
echo "<p><strong>Tu cálculo esperado:</strong> $276.00</p>";
echo "<p><strong>Diferencia:</strong> $20.00</p>";
?>