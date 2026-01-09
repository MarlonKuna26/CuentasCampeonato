<?php
require_once 'db.php';

echo "<h2>🧹 Limpieza de Gastos Duplicados</h2>";

// Obtener semana activa
$semanaActiva = getActiveSemana($pdo);

if (!$semanaActiva) {
    echo "<p style='color: red;'>❌ No hay semana activa definida.</p>";
    exit;
}

echo "<p><strong>Semana Activa:</strong> " . htmlspecialchars($semanaActiva['nombre']) . " (ID: {$semanaActiva['id']})</p>";

// Mostrar todos los gastos antes de la limpieza
echo "<h3>📋 Gastos Actuales por Semana:</h3>";
$todos_gastos = $pdo->query("
    SELECT g.*, s.nombre as semana_nombre 
    FROM gastos_semana g 
    JOIN semanas s ON g.semana_id = s.id 
    ORDER BY s.id, g.fecha_registro DESC
")->fetchAll();

$gastos_por_semana = [];
foreach ($todos_gastos as $gasto) {
    $gastos_por_semana[$gasto['semana_nombre']][] = $gasto;
}

foreach ($gastos_por_semana as $semana_nombre => $gastos) {
    echo "<h4>🗓️ {$semana_nombre}:</h4>";
    echo "<ul>";
    foreach ($gastos as $gasto) {
        echo "<li>" . htmlspecialchars($gasto['concepto']) . " - $" . number_format($gasto['monto'], 2) . 
             " <small>(ID: {$gasto['id']} - " . date('d/m/Y H:i', strtotime($gasto['fecha_registro'])) . ")</small></li>";
    }
    echo "</ul>";
}

// Acción de limpieza
if ($_POST['accion'] == 'limpiar' && $_POST['confirmacion'] == 'SI') {
    echo "<h3>🧹 Iniciando limpieza...</h3>";
    
    // Obtener gastos que NO pertenecen a la semana activa
    $stmt = $pdo->prepare("SELECT * FROM gastos_semana WHERE semana_id != ?");
    $stmt->execute([$semanaActiva['id']]);
    $gastos_a_eliminar = $stmt->fetchAll();
    
    if (empty($gastos_a_eliminar)) {
        echo "<p style='color: green;'>✅ No hay gastos de otras semanas para eliminar.</p>";
    } else {
        echo "<p>🗑️ Eliminando " . count($gastos_a_eliminar) . " gastos de otras semanas...</p>";
        
        foreach ($gastos_a_eliminar as $gasto) {
            echo "<p>❌ Eliminando: " . htmlspecialchars($gasto['concepto']) . " ($" . 
                 number_format($gasto['monto'], 2) . ") - Semana ID: {$gasto['semana_id']}</p>";
        }
        
        // Eliminar gastos de otras semanas
        $stmt = $pdo->prepare("DELETE FROM gastos_semana WHERE semana_id != ?");
        $stmt->execute([$semanaActiva['id']]);
        
        echo "<p style='color: green; font-weight: bold;'>✅ Limpieza completada! Solo quedan gastos de la semana activa.</p>";
    }
    
    echo '<p><a href="index.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">← Volver al Dashboard</a></p>';
} else {
?>

<div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 20px; border-radius: 8px; margin: 20px 0;">
    <h3 style="color: #856404;">⚠️ ¿Quieres limpiar gastos duplicados?</h3>
    <p><strong>Esto eliminará TODOS los gastos que no pertenezcan a la semana activa actual.</strong></p>
    <p>Solo se conservarán los gastos de: <strong><?php echo htmlspecialchars($semanaActiva['nombre']); ?></strong></p>
    
    <form method="POST">
        <input type="hidden" name="accion" value="limpiar">
        <label>
            <input type="checkbox" name="confirmacion" value="SI" required>
            Sí, estoy seguro de eliminar gastos de otras semanas
        </label><br><br>
        <button type="submit" style="background: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">
            🧹 Limpiar Gastos Duplicados
        </button>
    </form>
</div>

<p><a href="index.php" style="background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">← Volver sin Cambios</a></p>

<?php } ?>