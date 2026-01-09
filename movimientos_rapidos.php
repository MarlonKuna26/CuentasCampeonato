<?php
require_once 'db.php';

$message = '';
$error = '';

// Procesar gastos de la semana
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'gastos') {
    $semana_id = $_POST['semana_id'];
    $gastos = $_POST['gastos'] ?? [];
    
    try {
        $pdo->beginTransaction();
        
        foreach ($gastos as $gasto) {
            if (!empty($gasto['concepto']) && !empty($gasto['monto']) && $gasto['monto'] > 0) {
                $stmt = $pdo->prepare("
                    INSERT INTO gastos_semana (semana_id, concepto, monto, fecha_registro)
                    VALUES (?, ?, ?, NOW())
                ");
                $stmt->execute([$semana_id, $gasto['concepto'], $gasto['monto']]);
            }
        }
        
        $pdo->commit();
        $message = "✅ Gastos guardados exitosamente";
        
    } catch (Exception $e) {
        $pdo->rollback();
        $error = "❌ Error al guardar gastos: " . $e->getMessage();
    }
}

// Eliminar gasto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_gasto') {
    $gasto_id = $_POST['gasto_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM gastos_semana WHERE id = ?");
        $stmt->execute([$gasto_id]);
        $message = "✅ Gasto eliminado";
    } catch (Exception $e) {
        $error = "❌ Error al eliminar: " . $e->getMessage();
    }
}

// Procesar formulario múltiple de movimientos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['movimientos'])) {
    $semana_id = $_POST['semana_id'];
    $movimientos = $_POST['movimientos'];
    $conceptos = $_POST['conceptos'] ?? [];
    
    try {
        $pdo->beginTransaction();
        
        foreach ($movimientos as $equipo_id => $datos) {
            // Procesar INGRESO si tiene monto
            if (!empty($datos['ingreso']) && $datos['ingreso'] > 0) {
                $concepto_ingreso = $conceptos[$equipo_id]['ingreso'] ?? 'Ingreso semanal';
                
                $stmt = $pdo->prepare("
                    INSERT INTO movimientos (semana_id, equipo_id, tipo, monto, concepto, fecha_registro)
                    VALUES (?, ?, 'INGRESO', ?, ?, NOW())
                ");
                $stmt->execute([$semana_id, $equipo_id, $datos['ingreso'], $concepto_ingreso]);
            }
            
            // Procesar DEUDA si tiene monto
            if (!empty($datos['deuda']) && $datos['deuda'] > 0) {
                $concepto_deuda = $conceptos[$equipo_id]['deuda'] ?? 'Deuda semanal';
                
                $stmt = $pdo->prepare("
                    INSERT INTO movimientos (semana_id, equipo_id, tipo, monto, concepto, fecha_registro)
                    VALUES (?, ?, 'DEUDA', ?, ?, NOW())
                ");
                $stmt->execute([$semana_id, $equipo_id, $datos['deuda'], $concepto_deuda]);
            }
        }
        
        $pdo->commit();
        $message = "✅ Movimientos guardados exitosamente";
        
    } catch (Exception $e) {
        $pdo->rollback();
        $error = "❌ Error al guardar: " . $e->getMessage();
    }
}

// Obtener semanas y equipos
$semanas = $pdo->query("SELECT * FROM semanas ORDER BY fecha_inicio ASC")->fetchAll();
$equipos = $pdo->query("SELECT * FROM equipos ORDER BY categoria, nombre ASC")->fetchAll();
$semanaActiva = $pdo->query("SELECT * FROM semanas WHERE activa = 1 LIMIT 1")->fetch();

$semanaSeleccionada = $_GET['semana_id'] ?? ($semanaActiva['id'] ?? '');

// Obtener gastos de la semana seleccionada
$gastos_semana = [];
if ($semanaSeleccionada) {
    $stmt = $pdo->prepare("SELECT * FROM gastos_semana WHERE semana_id = ? ORDER BY fecha_registro DESC");
    $stmt->execute([$semanaSeleccionada]);
    $gastos_semana = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Movimientos Rápidos - Campeonato</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #007bff;
            padding-bottom: 10px;
        }
        .form-header {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            align-items: center;
        }
        .form-control {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        .btn:hover {
            background: #0056b3;
        }
        .equipos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .equipo-card {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            background: #f8f9fa;
        }
        .equipo-card.varones {
            border-color: #007bff;
        }
        .equipo-card.mujeres {
            border-color: #e83e8c;
        }
        .equipo-nombre {
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 15px;
            color: #333;
        }
        .varones .equipo-nombre {
            color: #007bff;
        }
        .mujeres .equipo-nombre {
            color: #e83e8c;
        }
        .movimiento-input {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }
        .movimiento-input label {
            width: 80px;
            font-weight: bold;
        }
        .movimiento-input input {
            flex: 1;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .ingreso-label {
            color: #28a745;
        }
        .deuda-label {
            color: #dc3545;
        }
        .concepto-input {
            width: 100%;
            padding: 6px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 12px;
            margin-top: 5px;
        }
        .message {
            padding: 15px;
            margin: 15px 0;
            border-radius: 4px;
            font-weight: bold;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .navigation {
            margin-bottom: 20px;
        }
        .nav-link {
            display: inline-block;
            padding: 8px 15px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-right: 10px;
        }
        .nav-link:hover {
            background: #545b62;
        }
        .totales {
            position: sticky;
            top: 20px;
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .total-item {
            display: flex;
            justify-content: space-between;
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="navigation">
            <a href="index.php" class="nav-link">← Dashboard</a>
            <a href="movimientos.php" class="nav-link">Movimientos Individual</a>
            <a href="resumen.php" class="nav-link">Resumen</a>
        </div>

        <h1>⚡ Movimientos Rápidos + Gastos - Todos los Equipos</h1>
        
        <?php if ($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-header">
                <div>
                    <label for="semana_id">Semana:</label>
                    <select name="semana_id" id="semana_id" class="form-control" required>
                        <?php foreach ($semanas as $semana): ?>
                            <option value="<?php echo $semana['id']; ?>" 
                                    <?php echo ($semanaSeleccionada == $semana['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($semana['nombre']); ?>
                                <?php echo ($semanaActiva && $semanaActiva['id'] == $semana['id']) ? ' (ACTIVA)' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn">💾 Guardar Todos los Movimientos</button>
            </div>

            <div class="totales">
                <h3>📊 Totales en Tiempo Real</h3>
                <div class="total-item">
                    <span>💰 Total Ingresos:</span>
                    <span id="total-ingresos">$0.00</span>
                </div>
                <div class="total-item">
                    <span>💳 Total Deudas:</span>
                    <span id="total-deudas">$0.00</span>
                </div>
                <div class="total-item">
                    <span>📈 Total Gastos:</span>
                    <span id="total-gastos">$<?php echo number_format(array_sum(array_column($gastos_semana, 'monto')), 2); ?></span>
                </div>
                <div class="total-item">
                    <span><strong>💵 Saldo Neto (Ingresos - Gastos):</strong></span>
                    <span id="saldo-neto" style="font-weight: bold;">$0.00</span>
                </div>
                <div class="total-item" style="color: #6c757d; font-size: 14px;">
                    <span>📊 Total Deudas (informativo):</span>
                    <span id="total-deudas-info">$0.00</span>
                </div>
            </div>

            <!-- Sección de Gastos -->
            <div class="gastos-section" style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 20px; margin-bottom: 30px;">
                <h3 style="color: #856404; margin-top: 0;">📈 Gastos de la Semana</h3>
                
                <?php if (!empty($gastos_semana)): ?>
                    <div style="margin-bottom: 20px;">
                        <h4>Gastos Registrados:</h4>
                        <div style="display: grid; gap: 10px;">
                            <?php foreach ($gastos_semana as $gasto): ?>
                                <div style="display: flex; justify-content: space-between; align-items: center; background: white; padding: 10px; border-radius: 4px; border-left: 4px solid #ffc107;">
                                    <div>
                                        <strong><?php echo htmlspecialchars($gasto['concepto']); ?></strong>
                                        <small style="display: block; color: #6c757d;"><?php echo date('d/m/Y H:i', strtotime($gasto['fecha_registro'])); ?></small>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span style="font-weight: bold; color: #dc3545;">$<?php echo number_format($gasto['monto'], 2); ?></span>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('¿Eliminar este gasto?')">
                                            <input type="hidden" name="accion" value="eliminar_gasto">
                                            <input type="hidden" name="gasto_id" value="<?php echo $gasto['id']; ?>">
                                            <button type="submit" style="background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; font-size: 12px;">❌</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="accion" value="gastos">
                    <input type="hidden" name="semana_id" value="<?php echo $semanaSeleccionada; ?>">
                    
                    <h4>Agregar Nuevos Gastos:</h4>
                    <div id="gastos-container">
                        <div class="gasto-input" style="display: flex; gap: 10px; margin-bottom: 10px; align-items: center;">
                            <input type="text" name="gastos[0][concepto]" placeholder="Concepto del gasto" style="flex: 2; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
                            <input type="number" name="gastos[0][monto]" step="0.01" min="0.01" placeholder="Monto" style="width: 120px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
                            <button type="button" onclick="agregarGasto()" style="background: #28a745; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer;">+</button>
                        </div>
                    </div>
                    
                    <button type="submit" style="background: #ffc107; color: #212529; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold;">📈 Guardar Gastos</button>
                </form>
            </div>

            <div class="equipos-grid">
                <?php foreach ($equipos as $equipo): ?>
                    <div class="equipo-card <?php echo strtolower($equipo['categoria']); ?>">
                        <div class="equipo-nombre">
                            <?php echo htmlspecialchars($equipo['nombre']); ?>
                            <small>(<?php echo ucwords(str_replace('_', ' ', $equipo['categoria'])); ?>)</small>
                        </div>
                        
                        <div class="movimiento-input">
                            <label class="ingreso-label">💰 Ingreso:</label>
                            <input type="number" 
                                   step="0.01" 
                                   min="0" 
                                   name="movimientos[<?php echo $equipo['id']; ?>][ingreso]" 
                                   class="ingreso-input"
                                   placeholder="0.00">
                        </div>
                        
                        <input type="text" 
                               name="conceptos[<?php echo $equipo['id']; ?>][ingreso]" 
                               class="concepto-input"
                               placeholder="Concepto del ingreso (opcional)">
                        
                        <div class="movimiento-input">
                            <label class="deuda-label">💳 Deuda:</label>
                            <input type="number" 
                                   step="0.01" 
                                   min="0" 
                                   name="movimientos[<?php echo $equipo['id']; ?>][deuda]" 
                                   class="deuda-input"
                                   placeholder="0.00">
                        </div>
                        
                        <input type="text" 
                               name="conceptos[<?php echo $equipo['id']; ?>][deuda]" 
                               class="concepto-input"
                               placeholder="Concepto de la deuda (opcional)">
                    </div>
                <?php endforeach; ?>
            </div>
        </form>
    </div>

    <script>
        function calcularTotales() {
            let totalIngresos = 0;
            let totalDeudas = 0;
            
            // Sumar todos los ingresos
            document.querySelectorAll('.ingreso-input').forEach(input => {
                const valor = parseFloat(input.value) || 0;
                totalIngresos += valor;
            });
            
            // Sumar todas las deudas
            document.querySelectorAll('.deuda-input').forEach(input => {
                const valor = parseFloat(input.value) || 0;
                totalDeudas += valor;
            });
            
            // Obtener gastos ya registrados
            const gastosRegistrados = parseFloat(document.getElementById('total-gastos').textContent.replace('$', '')) || 0;
            
            // Calcular saldo neto: Ingresos - Gastos (las deudas NO se restan)
            const saldoNeto = totalIngresos - gastosRegistrados;
            
            // Actualizar display
            document.getElementById('total-ingresos').textContent = '$' + totalIngresos.toFixed(2);
            document.getElementById('total-deudas-info').textContent = '$' + totalDeudas.toFixed(2);
            
            const saldoElement = document.getElementById('saldo-neto');
            saldoElement.textContent = '$' + saldoNeto.toFixed(2);
            
            // Colorear saldo neto
            if (saldoNeto > 0) {
                saldoElement.style.color = '#28a745';
            } else if (saldoNeto < 0) {
                saldoElement.style.color = '#dc3545';
            } else {
                saldoElement.style.color = '#333';
            }
        }
        
        let gastoCounter = 1;
        function agregarGasto() {
            const container = document.getElementById('gastos-container');
            const newGasto = document.createElement('div');
            newGasto.className = 'gasto-input';
            newGasto.style.cssText = 'display: flex; gap: 10px; margin-bottom: 10px; align-items: center;';
            newGasto.innerHTML = `
                <input type="text" name="gastos[${gastoCounter}][concepto]" placeholder="Concepto del gasto" style="flex: 2; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
                <input type="number" name="gastos[${gastoCounter}][monto]" step="0.01" min="0.01" placeholder="Monto" style="width: 120px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
                <button type="button" onclick="this.parentElement.remove()" style="background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer;">-</button>
            `;
            container.appendChild(newGasto);
            gastoCounter++;
        }
        
        // Calcular totales en tiempo real
        document.addEventListener('input', function(e) {
            if (e.target.matches('.ingreso-input, .deuda-input')) {
                calcularTotales();
            }
        });
        
        // Calcular totales al cargar
        document.addEventListener('DOMContentLoaded', calcularTotales);
        
        // Auto-rellenar conceptos cuando se ingresa un monto
        document.querySelectorAll('.ingreso-input').forEach(input => {
            input.addEventListener('input', function() {
                if (this.value && this.value > 0) {
                    const conceptoInput = this.closest('.equipo-card').querySelector('input[name*="[ingreso]"]');
                    if (conceptoInput && !conceptoInput.value) {
                        conceptoInput.value = 'Ingreso semanal';
                    }
                }
            });
        });
        
        document.querySelectorAll('.deuda-input').forEach(input => {
            input.addEventListener('input', function() {
                if (this.value && this.value > 0) {
                    const conceptoInput = this.closest('.equipo-card').querySelector('input[name*="[deuda]"]');
                    if (conceptoInput && !conceptoInput.value) {
                        conceptoInput.value = 'Deuda semanal';
                    }
                }
            });
        });
    </script>
</body>
</html>