<?php
require_once 'db.php';

$message = '';
$error = '';

if ($_POST && isset($_POST['test_monto'])) {
    $monto_original = $_POST['test_monto'];
    $monto_limpio = str_replace(['$', ' '], '', $monto_original);
    $monto = (float)$monto_limpio;
    
    echo "<div style='background: #f0f0f0; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h4>🔍 Análisis del Monto:</h4>";
    echo "<p><strong>Valor original:</strong> '$monto_original'</p>";
    echo "<p><strong>Después de limpiar:</strong> '$monto_limpio'</p>";
    echo "<p><strong>Como float:</strong> $monto</p>";
    echo "<p><strong>¿Es >= 0.01?</strong> " . ($monto >= 0.01 ? 'SÍ ✅' : 'NO ❌') . "</p>";
    echo "</div>";
    
    if ($monto >= 0.01) {
        // Intentar insertar en la base de datos
        try {
            $stmt = $pdo->prepare("INSERT INTO movimientos (semana_id, equipo_id, tipo, concepto, monto) VALUES (1, 11, 'DEUDA', 'Prueba decimal', ?)");
            $result = $stmt->execute([$monto]);
            
            if ($result) {
                $id = $pdo->lastInsertId();
                $message = "✅ ¡ÉXITO! Se insertó correctamente con monto: $" . number_format($monto, 2);
                
                // Eliminar la prueba
                $stmt = $pdo->prepare("DELETE FROM movimientos WHERE id = ?");
                $stmt->execute([$id]);
            } else {
                $error = "❌ Error al insertar en base de datos";
            }
        } catch(Exception $e) {
            $error = "❌ Error: " . $e->getMessage();
        }
    } else {
        $error = "❌ El monto debe ser al menos $0.01";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Prueba de Decimales</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; max-width: 600px; }
        .form-group { margin: 15px 0; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="number"] { width: 200px; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        button { background: #007cba; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #005a8b; }
        .success { color: green; background: #d4edda; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .error { color: red; background: #f8d7da; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .test-values { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0; }
    </style>
</head>
<body>
    <h2>🧪 Prueba Simple de Decimales</h2>
    
    <?php if ($message): ?>
        <div class="success"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label for="test_monto">Ingresa un monto para probar:</label>
            <input type="number" 
                   id="test_monto" 
                   name="test_monto" 
                   step="0.01" 
                   min="0.01" 
                   placeholder="0.50"
                   required>
        </div>
        <button type="submit">Probar Monto</button>
    </form>
    
    <div class="test-values">
        <h3>🎯 Valores de Prueba Sugeridos:</h3>
        <ul>
            <li><strong>0.50</strong> - Tarjeta amarilla</li>
            <li><strong>1.00</strong> - Tarjeta roja</li>
            <li><strong>0.25</strong> - Cualquier monto pequeño</li>
            <li><strong>10.00</strong> - Pago semanal</li>
        </ul>
    </div>
    
    <p><a href="movimientos.php">← Volver a Movimientos</a> | <a href="test_decimales.php">Ver Prueba Automática</a></p>
</body>
</html>