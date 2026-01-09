<?php
require_once 'db.php';

echo "<h1>Debug Semana 3 - Análisis de Ingresos</h1>";

// Contar todos los ingresos de semana 3
$stmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(monto) as suma FROM movimientos WHERE semana_id = 3 AND tipo = 'INGRESO'");
$stmt->execute();
$resumen = $stmt->fetch();

echo "<h2>Resumen:</h2>";
echo "Total de ingresos: " . $resumen['total'] . "<br>";
echo "Suma de ingresos: $" . number_format($resumen['suma'], 2) . "<br>";

// Mostrar todos los ingresos de semana 3
$stmt = $pdo->prepare("
    SELECT m.id, m.equipo_id, e.nombre, m.monto, m.concepto, m.fecha_creacion 
    FROM movimientos m 
    JOIN equipos e ON m.equipo_id = e.id 
    WHERE m.semana_id = 3 AND m.tipo = 'INGRESO' 
    ORDER BY m.fecha_creacion DESC
");
$stmt->execute();
$ingresos = $stmt->fetchAll();

echo "<h2>Todos los ingresos de Semana 3:</h2>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>Equipo ID</th><th>Nombre</th><th>Monto</th><th>Concepto</th><th>Fecha</th></tr>";

$suma_manual = 0;
foreach ($ingresos as $ingreso) {
    echo "<tr>";
    echo "<td>" . $ingreso['id'] . "</td>";
    echo "<td>" . $ingreso['equipo_id'] . "</td>";
    echo "<td>" . $ingreso['nombre'] . "</td>";
    echo "<td>$" . number_format($ingreso['monto'], 2) . "</td>";
    echo "<td>" . $ingreso['concepto'] . "</td>";
    echo "<td>" . $ingreso['fecha_creacion'] . "</td>";
    echo "</tr>";
    $suma_manual += $ingreso['monto'];
}

echo "</table>";
echo "<br><strong>Suma manual: $" . number_format($suma_manual, 2) . "</strong>";

// Verificar si hay registros duplicados
echo "<h2>Verificar duplicados:</h2>";
$stmt = $pdo->prepare("
    SELECT equipo_id, COUNT(*) as veces, SUM(monto) as total_equipo
    FROM movimientos 
    WHERE semana_id = 3 AND tipo = 'INGRESO' 
    GROUP BY equipo_id 
    HAVING COUNT(*) > 1
    ORDER BY COUNT(*) DESC
");
$stmt->execute();
$duplicados = $stmt->fetchAll();

if (count($duplicados) > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Equipo ID</th><th>Veces registrado</th><th>Total del equipo</th></tr>";
    foreach ($duplicados as $dup) {
        echo "<tr>";
        echo "<td>" . $dup['equipo_id'] . "</td>";
        echo "<td>" . $dup['veces'] . "</td>";
        echo "<td>$" . number_format($dup['total_equipo'], 2) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No hay equipos con múltiples registros de ingreso.";
}
?>