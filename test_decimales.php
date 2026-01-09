<?php
// Archivo de prueba para verificar que los decimales funcionen
require_once 'db.php';

echo "<h2>🧪 Prueba de Decimales en el Sistema</h2>";

// Probar insertar directamente 0.50
try {
    // Usar datos reales de tu base de datos
    $semana_id = 1; // Semana 1
    $equipo_id = 11; // Solo Panas
    $tipo = 'DEUDA';
    $concepto = 'PRUEBA - Tarjeta amarilla';
    $monto = 0.50;
    
    echo "<p>🔄 Intentando insertar: $concepto - $" . number_format($monto, 2) . "</p>";
    
    $stmt = $pdo->prepare("INSERT INTO movimientos (semana_id, equipo_id, tipo, concepto, monto) VALUES (?, ?, ?, ?, ?)");
    $resultado = $stmt->execute([$semana_id, $equipo_id, $tipo, $concepto, $monto]);
    
    if ($resultado) {
        $id_insertado = $pdo->lastInsertId();
        echo "<p style='color: green;'>✅ ¡ÉXITO! Se insertó correctamente con ID: $id_insertado</p>";
        
        // Verificar que se guardó bien
        $stmt = $pdo->prepare("SELECT * FROM movimientos WHERE id = ?");
        $stmt->execute([$id_insertado]);
        $movimiento = $stmt->fetch();
        
        echo "<p>📊 <strong>Verificación:</strong></p>";
        echo "<ul>";
        echo "<li>Concepto: " . $movimiento['concepto'] . "</li>";
        echo "<li>Monto guardado: $" . number_format($movimiento['monto'], 2) . "</li>";
        echo "<li>Tipo: " . $movimiento['tipo'] . "</li>";
        echo "</ul>";
        
        // Limpiar la prueba
        $stmt = $pdo->prepare("DELETE FROM movimientos WHERE id = ?");
        $stmt->execute([$id_insertado]);
        echo "<p style='color: orange;'>🧹 Registro de prueba eliminado.</p>";
        
    } else {
        echo "<p style='color: red;'>❌ ERROR: No se pudo insertar</p>";
    }
    
} catch(Exception $e) {
    echo "<p style='color: red;'>❌ ERROR: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>🔧 Diagnóstico del Formulario</h3>";

// Simular el procesamiento del formulario
$_POST['monto'] = '0.50';
$monto_limpio = str_replace(['$', ' '], '', $_POST['monto']);
$monto = (float)$monto_limpio;

echo "<p>Valor recibido del formulario: '" . $_POST['monto'] . "'</p>";
echo "<p>Después de limpiar: '" . $monto_limpio . "'</p>";
echo "<p>Convertido a float: " . $monto . "</p>";
echo "<p>¿Es menor a 0.01? " . ($monto < 0.01 ? 'SÍ ❌' : 'NO ✅') . "</p>";

if ($monto >= 0.01) {
    echo "<p style='color: green;'>✅ El procesamiento del monto está CORRECTO</p>";
} else {
    echo "<p style='color: red;'>❌ Hay un problema en el procesamiento del monto</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2, h3 { color: #333; }
p { margin: 10px 0; }
ul { margin: 10px 0; }
</style>

<p><a href="movimientos.php">← Volver a Movimientos</a></p>