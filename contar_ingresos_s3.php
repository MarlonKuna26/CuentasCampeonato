<?php
require_once 'db.php';

echo "<h1>Conteo exacto de ingresos - Semana 3</h1>";

// Contar movimientos tipo INGRESO de semana 3
$stmt = $pdo->prepare("
    SELECT 
        m.id,
        m.equipo_id, 
        e.nombre, 
        m.monto, 
        m.concepto, 
        DATE_FORMAT(m.fecha_creacion, '%d/%m/%Y %H:%i') as fecha
    FROM movimientos m 
    JOIN equipos e ON m.equipo_id = e.id 
    WHERE m.semana_id = 3 AND m.tipo = 'INGRESO' 
    ORDER BY m.id ASC
");
$stmt->execute();
$ingresos = $stmt->fetchAll();

echo "<h2>Total de registros encontrados: " . count($ingresos) . "</h2>";

echo "<table border='1' style='border-collapse: collapse; width: 100%; font-size: 12px;'>";
echo "<tr style='background: #f0f0f0;'>";
echo "<th>#</th><th>ID</th><th>Equipo</th><th>Monto</th><th>Concepto</th><th>Fecha</th>";
echo "</tr>";

$suma_total = 0;
$contador = 1;

foreach ($ingresos as $ing) {
    echo "<tr>";
    echo "<td>" . $contador . "</td>";
    echo "<td>" . $ing['id'] . "</td>";
    echo "<td>" . $ing['nombre'] . "</td>";
    echo "<td>$" . number_format($ing['monto'], 2) . "</td>";
    echo "<td>" . htmlspecialchars($ing['concepto']) . "</td>";
    echo "<td>" . $ing['fecha'] . "</td>";
    echo "</tr>";
    
    $suma_total += $ing['monto'];
    $contador++;
}

echo "</table>";
echo "<br><h3>SUMA TOTAL: $" . number_format($suma_total, 2) . "</h3>";

// Verificar duplicados por equipo
echo "<h2>Equipos con múltiples ingresos:</h2>";
$stmt = $pdo->prepare("
    SELECT 
        e.nombre,
        COUNT(*) as cantidad_ingresos,
        SUM(m.monto) as total_equipo
    FROM movimientos m 
    JOIN equipos e ON m.equipo_id = e.id 
    WHERE m.semana_id = 3 AND m.tipo = 'INGRESO' 
    GROUP BY m.equipo_id, e.nombre
    HAVING COUNT(*) > 1
    ORDER BY COUNT(*) DESC
");
$stmt->execute();
$multi_ingresos = $stmt->fetchAll();

if (count($multi_ingresos) > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr style='background: #ffe0e0;'>";
    echo "<th>Equipo</th><th>Cantidad de Ingresos</th><th>Total del Equipo</th>";
    echo "</tr>";
    foreach ($multi_ingresos as $multi) {
        echo "<tr>";
        echo "<td>" . $multi['nombre'] . "</td>";
        echo "<td>" . $multi['cantidad_ingresos'] . "</td>";
        echo "<td>$" . number_format($multi['total_equipo'], 2) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Todos los equipos tienen un solo ingreso registrado.</p>";
}
?>