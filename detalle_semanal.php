<?php
require_once 'db.php';

// Obtener todas las semanas para el dropdown
$todas_semanas = $pdo->query("SELECT * FROM semanas ORDER BY fecha_inicio DESC")->fetchAll();

// Procesar selección de semana
$semana_seleccionada = null;
$datos_semana = null;

if (isset($_GET['semana_id']) && !empty($_GET['semana_id'])) {
    $semana_id = $_GET['semana_id'];
    
    // Obtener información de la semana
    $stmt = $pdo->prepare("SELECT * FROM semanas WHERE id = ?");
    $stmt->execute([$semana_id]);
    $semana_seleccionada = $stmt->fetch();
    
    if ($semana_seleccionada) {
        // Obtener ingresos de la semana
        $stmt_ingresos = $pdo->prepare("
            SELECT m.*, e.nombre as equipo_nombre 
            FROM movimientos m 
            JOIN equipos e ON m.equipo_id = e.id 
            WHERE m.semana_id = ? AND m.tipo = 'INGRESO' 
            ORDER BY m.fecha_creacion DESC
        ");
        $stmt_ingresos->execute([$semana_id]);
        $ingresos = $stmt_ingresos->fetchAll();
        
        // Obtener deudas de la semana
        $stmt_deudas = $pdo->prepare("
            SELECT m.*, e.nombre as equipo_nombre 
            FROM movimientos m 
            JOIN equipos e ON m.equipo_id = e.id 
            WHERE m.semana_id = ? AND m.tipo = 'DEUDA' 
            ORDER BY m.fecha_creacion DESC
        ");
        $stmt_deudas->execute([$semana_id]);
        $deudas = $stmt_deudas->fetchAll();
        
        // Obtener gastos de la semana
        $stmt_gastos = $pdo->prepare("SELECT * FROM gastos_semana WHERE semana_id = ? ORDER BY fecha_registro DESC");
        $stmt_gastos->execute([$semana_id]);
        $gastos = $stmt_gastos->fetchAll();
        
        // Calcular totales
        $total_ingresos = array_sum(array_column($ingresos, 'monto'));
        $total_deudas = array_sum(array_column($deudas, 'monto'));
        $total_gastos = array_sum(array_column($gastos, 'monto'));
        $saldo_neto = $total_ingresos - $total_gastos;
        
        $datos_semana = [
            'semana' => $semana_seleccionada,
            'ingresos' => $ingresos,
            'deudas' => $deudas,
            'gastos' => $gastos,
            'total_ingresos' => $total_ingresos,
            'total_deudas' => $total_deudas,
            'total_gastos' => $total_gastos,
            'saldo_neto' => $saldo_neto
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle Semanal - Campeonato de Fútbol</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .header h1 {
            color: #2c3e50;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .header p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .navigation {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .nav-btn {
            background: linear-gradient(45deg, #4CAF50, #45a049);
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin: 5px;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76, 175, 80, 0.4);
        }

        .selector-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .selector-title {
            color: #2c3e50;
            font-size: 1.5rem;
            margin-bottom: 20px;
        }

        .semana-selector {
            display: flex;
            flex-direction: column;
            gap: 15px;
            align-items: center;
            max-width: 500px;
            margin: 0 auto;
        }

        .semana-select {
            padding: 15px 20px;
            border: 2px solid #bdc3c7;
            border-radius: 10px;
            font-size: 1.1rem;
            background: white;
            color: #2c3e50;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }

        .semana-select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 10px rgba(52, 152, 219, 0.2);
        }

        .btn-ver {
            background: linear-gradient(45deg, #3498db, #2980b9);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-ver:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
        }

        .detalle-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
        }

        .semana-info {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 5px solid #3498db;
        }

        .semana-info h2 {
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .fecha-info {
            color: #7f8c8d;
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        .resumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .resumen-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 2px solid #ecf0f1;
        }

        .resumen-card.ingresos {
            border-color: #27ae60;
        }

        .resumen-card.deudas {
            border-color: #f39c12;
        }

        .resumen-card.gastos {
            border-color: #e74c3c;
        }

        .resumen-card.saldo {
            border-color: #3498db;
        }

        .resumen-card h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .resumen-card .monto {
            font-size: 1.8rem;
            font-weight: bold;
        }

        .resumen-card.ingresos .monto {
            color: #27ae60;
        }

        .resumen-card.deudas .monto {
            color: #f39c12;
        }

        .resumen-card.gastos .monto {
            color: #e74c3c;
        }

        .resumen-card.saldo .monto.positivo {
            color: #27ae60;
        }

        .resumen-card.saldo .monto.negativo {
            color: #e74c3c;
        }

        .detalles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }

        .detalle-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .detalle-card h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            text-align: center;
            font-size: 1.3rem;
        }

        .detalle-table {
            width: 100%;
            border-collapse: collapse;
        }

        .detalle-table th,
        .detalle-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }

        .detalle-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }

        .detalle-table tr:hover {
            background: #f8f9fa;
        }

        .monto-ingreso {
            color: #27ae60;
            font-weight: bold;
        }

        .monto-deuda {
            color: #f39c12;
            font-weight: bold;
        }

        .monto-gasto {
            color: #e74c3c;
            font-weight: bold;
        }

        .no-data {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 30px;
        }

        .badge-activa {
            background: #ffd700;
            color: #333;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.9rem;
            font-weight: bold;
            margin-left: 10px;
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .detalles-grid {
                grid-template-columns: 1fr;
            }

            .resumen-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .detalle-table {
                font-size: 0.9rem;
            }

            .detalle-table th,
            .detalle-table td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📊 Detalle Financiero por Semana</h1>
            <p>Visualiza ingresos, deudas y gastos detallados de cada semana del campeonato</p>
        </div>

        <!-- Navigation -->
        <div class="navigation">
            <a href="index.php" class="nav-btn">🏠 Inicio</a>
            <a href="equipos.php" class="nav-btn">👥 Equipos</a>
            <a href="semanas.php" class="nav-btn">📅 Semanas</a>
            <a href="movimientos.php" class="nav-btn">💰 Movimientos</a>
            <a href="resumen.php" class="nav-btn">📈 Resumen General</a>
        </div>

        <!-- Selector de Semana -->
        <div class="selector-section">
            <h2 class="selector-title">🔍 Seleccionar Semana para Ver Detalle</h2>
            <form method="GET" class="semana-selector">
                <select name="semana_id" class="semana-select" required>
                    <option value="">-- Selecciona una semana --</option>
                    <?php foreach ($todas_semanas as $semana): ?>
                        <option value="<?php echo $semana['id']; ?>" 
                                <?php echo (isset($_GET['semana_id']) && $_GET['semana_id'] == $semana['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($semana['nombre']); ?> 
                            (<?php echo date('d/m/Y', strtotime($semana['fecha_inicio'])); ?> - 
                             <?php echo date('d/m/Y', strtotime($semana['fecha_fin'])); ?>)
                            <?php if ($semana['activa']): ?> ⭐ Activa<?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-ver">👁️ Ver Detalle</button>
            </form>
        </div>

        <?php if ($datos_semana): ?>
        <!-- Información de la Semana -->
        <div class="semana-info">
            <h2><?php echo htmlspecialchars($datos_semana['semana']['nombre']); ?>
                <?php if ($datos_semana['semana']['activa']): ?>
                    <span class="badge-activa">⭐ Semana Activa</span>
                <?php endif; ?>
            </h2>
            <p class="fecha-info">
                📅 Desde: <?php echo date('d/m/Y', strtotime($datos_semana['semana']['fecha_inicio'])); ?> 
                hasta <?php echo date('d/m/Y', strtotime($datos_semana['semana']['fecha_fin'])); ?>
            </p>

            <!-- Resumen Financiero -->
            <div class="resumen-grid">
                <div class="resumen-card ingresos">
                    <h3>💰 Total Ingresos</h3>
                    <div class="monto">$<?php echo formatMoney($datos_semana['total_ingresos']); ?></div>
                </div>
                <div class="resumen-card deudas">
                    <h3>📋 Total Deudas</h3>
                    <div class="monto">$<?php echo formatMoney($datos_semana['total_deudas']); ?></div>
                </div>
                <div class="resumen-card gastos">
                    <h3>🧾 Total Gastos</h3>
                    <div class="monto">$<?php echo formatMoney($datos_semana['total_gastos']); ?></div>
                </div>
                <div class="resumen-card saldo">
                    <h3>💹 Saldo Neto</h3>
                    <div class="monto <?php echo $datos_semana['saldo_neto'] >= 0 ? 'positivo' : 'negativo'; ?>">
                        $<?php echo formatMoney($datos_semana['saldo_neto']); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detalles por Categoría -->
        <div class="detalles-grid">
            <!-- Ingresos -->
            <div class="detalle-card">
                <h3>💰 Ingresos Registrados (<?php echo count($datos_semana['ingresos']); ?>)</h3>
                <?php if (count($datos_semana['ingresos']) > 0): ?>
                <table class="detalle-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Equipo</th>
                            <th>Concepto</th>
                            <th>Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datos_semana['ingresos'] as $ingreso): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($ingreso['fecha_creacion'])); ?></td>
                            <td><?php echo htmlspecialchars($ingreso['equipo_nombre']); ?></td>
                            <td><?php echo htmlspecialchars($ingreso['concepto']); ?></td>
                            <td class="monto-ingreso">$<?php echo formatMoney($ingreso['monto']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">
                    No hay ingresos registrados para esta semana
                </div>
                <?php endif; ?>
            </div>

            <!-- Deudas -->
            <div class="detalle-card">
                <h3>📋 Deudas Registradas (<?php echo count($datos_semana['deudas']); ?>)</h3>
                <?php if (count($datos_semana['deudas']) > 0): ?>
                <table class="detalle-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Equipo</th>
                            <th>Concepto</th>
                            <th>Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datos_semana['deudas'] as $deuda): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($deuda['fecha_creacion'])); ?></td>
                            <td><?php echo htmlspecialchars($deuda['equipo_nombre']); ?></td>
                            <td><?php echo htmlspecialchars($deuda['concepto']); ?></td>
                            <td class="monto-deuda">$<?php echo formatMoney($deuda['monto']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">
                    No hay deudas registradas para esta semana
                </div>
                <?php endif; ?>
            </div>

            <!-- Gastos -->
            <div class="detalle-card">
                <h3>🧾 Gastos Realizados (<?php echo count($datos_semana['gastos']); ?>)</h3>
                <?php if (count($datos_semana['gastos']) > 0): ?>
                <table class="detalle-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Concepto</th>
                            <th>Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datos_semana['gastos'] as $gasto): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($gasto['fecha_registro'])); ?></td>
                            <td><?php echo htmlspecialchars($gasto['concepto']); ?></td>
                            <td class="monto-gasto">$<?php echo formatMoney($gasto['monto']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">
                    No hay gastos registrados para esta semana
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php elseif (isset($_GET['semana_id'])): ?>
        <!-- Semana no encontrada -->
        <div class="selector-section">
            <div class="no-data" style="color: #e74c3c; font-weight: bold;">
                ❌ No se encontró la semana seleccionada
            </div>
        </div>

        <?php else: ?>
        <!-- Instrucciones iniciales -->
        <div class="selector-section">
            <div class="no-data">
                👆 Selecciona una semana del dropdown para ver su detalle financiero completo
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Animación de entrada para las cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.detalle-card, .resumen-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Mejorar experiencia de selección
        document.querySelector('.semana-select').addEventListener('change', function() {
            if (this.value) {
                document.querySelector('.btn-ver').style.background = 'linear-gradient(45deg, #27ae60, #229954)';
                document.querySelector('.btn-ver').textContent = '👁️ Ver Detalle de ' + this.options[this.selectedIndex].text.split('(')[0].trim();
            } else {
                document.querySelector('.btn-ver').style.background = 'linear-gradient(45deg, #3498db, #2980b9)';
                document.querySelector('.btn-ver').textContent = '👁️ Ver Detalle';
            }
        });
    </script>
</body>
</html>