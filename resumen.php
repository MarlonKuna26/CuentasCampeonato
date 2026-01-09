
<?php
require_once 'db.php';

// Obtener todas las semanas
$semanas = getAllSemanas($pdo);

// Obtener semana seleccionada (por defecto la activa)
$semanaSeleccionada = null;
if (isset($_GET['semana'])) {
    $stmt = $pdo->prepare("SELECT * FROM semanas WHERE id = ?");
    $stmt->execute([$_GET['semana']]);
    $semanaSeleccionada = $stmt->fetch();
} else {
    $semanaSeleccionada = getActiveSemana($pdo);
}

// Datos del resumen
$resumenData = [];
$totales = ['ingresos' => 0, 'deudas' => 0, 'neto' => 0];

if ($semanaSeleccionada) {
    // Obtener resumen por equipo
    $stmt = $pdo->prepare("
        SELECT 
            e.id,
            e.nombre,
            e.categoria,
            COALESCE(SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE 0 END), 0) as total_ingresos,
            COALESCE(SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END), 0) as total_deudas,
            COUNT(CASE WHEN m.tipo = 'INGRESO' THEN 1 END) as num_ingresos,
            COUNT(CASE WHEN m.tipo = 'DEUDA' THEN 1 END) as num_deudas
        FROM equipos e
        LEFT JOIN movimientos m ON e.id = m.equipo_id AND m.semana_id = ?
        GROUP BY e.id, e.nombre
        ORDER BY e.nombre
    ");
    $stmt->execute([$semanaSeleccionada['id']]);
    $resumenData = $stmt->fetchAll();
    
    // Calcular totales generales
    foreach ($resumenData as $item) {
        $totales['ingresos'] += $item['total_ingresos'];
        $totales['deudas'] += $item['total_deudas'];
    }
    $totales['neto'] = $totales['ingresos'] - $totales['deudas'];
    
    // Obtener detalle de movimientos de la semana
    $stmt = $pdo->prepare("
        SELECT m.*, e.nombre as equipo_nombre 
        FROM movimientos m 
        JOIN equipos e ON m.equipo_id = e.id 
        WHERE m.semana_id = ? 
        ORDER BY m.fecha_creacion DESC
    ");
    $stmt->execute([$semanaSeleccionada['id']]);
    $movimientos_detalle = $stmt->fetchAll();
}

// Resumen general de todas las semanas
$stmt = $pdo->query("
    SELECT 
        s.id,
        s.nombre,
        s.numero_semana,
        s.activa,
        COALESCE(SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE 0 END), 0) as total_ingresos,
        COALESCE(SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END), 0) as total_deudas,
        COUNT(m.id) as total_movimientos
    FROM semanas s
    LEFT JOIN movimientos m ON s.id = m.semana_id
    GROUP BY s.id, s.nombre, s.numero_semana, s.activa
    ORDER BY s.numero_semana
");
$resumen_general = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resumen Financiero - Campeonato de Fútbol</title>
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

        .back-btn {
            background: linear-gradient(45deg, #95a5a6, #7f8c8d);
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            margin-bottom: 20px;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(149, 165, 166, 0.4);
        }

        .navigation-tabs {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .tab-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .tab-btn {
            background: #ecf0f1;
            color: #2c3e50;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .tab-btn.active {
            background: linear-gradient(45deg, #3498db, #2980b9);
            color: white;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .tab-btn:hover:not(.active) {
            background: #bdc3c7;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .semana-selector {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .form-control {
            width: 100%;
            max-width: 300px;
            padding: 12px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 16px;
            margin: 15px auto;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 1.1rem;
            color: #7f8c8d;
            font-weight: 500;
        }

        .stat-card.income .stat-number {
            color: #27ae60;
        }

        .stat-card.debt .stat-number {
            color: #e74c3c;
        }

        .stat-card.balance .stat-number {
            color: #3498db;
        }

        .stat-card.positive .stat-number {
            color: #27ae60;
        }

        .stat-card.negative .stat-number {
            color: #e74c3c;
        }

        .resumen-table-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .section-title {
            color: #2c3e50;
            font-size: 1.5rem;
            margin-bottom: 20px;
            text-align: center;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .table th,
        .table td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }

        .table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .table .text-right {
            text-align: right;
        }

        .table .text-center {
            text-align: center;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-active {
            background: #d4edda;
            color: #155724;
        }

        .badge-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-ingreso {
            background: #d4edda;
            color: #155724;
        }

        .badge-deuda {
            background: #f8d7da;
            color: #721c24;
        }

        .money-positive {
            color: #27ae60;
            font-weight: 600;
        }

        .money-negative {
            color: #e74c3c;
            font-weight: 600;
        }

        .money-zero {
            color: #95a5a6;
        }

        .no-data {
            text-align: center;
            color: #7f8c8d;
            font-size: 1.1rem;
            padding: 40px;
        }

        .export-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .btn {
            background: linear-gradient(45deg, #4CAF50, #45a049);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(45deg, #95a5a6, #7f8c8d);
            box-shadow: 0 4px 15px rgba(149, 165, 166, 0.3);
        }

        .btn-secondary:hover {
            box-shadow: 0 8px 25px rgba(149, 165, 166, 0.4);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            text-align: center;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .tab-buttons {
                flex-direction: column;
            }
            
            .export-buttons {
                flex-direction: column;
            }
            
            .table {
                font-size: 0.9rem;
            }
            
            .table th,
            .table td {
                padding: 8px;
            }
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .back-btn,
            .navigation-tabs,
            .export-buttons {
                display: none;
            }
            
            .resumen-table-container {
                box-shadow: none;
                border: 1px solid #ccc;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">⬅ Volver al Dashboard</a>

        <div class="header">
            <h1>📊 Resumen Financiero</h1>
            <p>Visualiza y analiza los ingresos y deudas del campeonato</p>
        </div>

        <!-- Pestañas de navegación -->
        <div class="navigation-tabs">
            <div class="tab-buttons">
                <button class="tab-btn active" onclick="mostrarTab('por-semana')">
                    📅 Por Semana
                </button>
                <button class="tab-btn" onclick="mostrarTab('general')">
                    📈 Resumen General
                </button>
                <button class="tab-btn" onclick="mostrarTab('detalle')">
                    📋 Detalle de Movimientos
                </button>
            </div>
        </div>

        <!-- Contenido: Resumen por Semana -->
        <div id="por-semana" class="tab-content active">
            <!-- Selector de semana -->
            <div class="semana-selector">
                <h3>📅 Seleccionar Semana para Resumen</h3>
                <select onchange="cambiarSemana(this.value)" class="form-control">
                    <option value="">Selecciona una semana...</option>
                    <?php foreach ($semanas as $semana): ?>
                    <option value="<?php echo $semana['id']; ?>" 
                            <?php echo ($semanaSeleccionada && $semanaSeleccionada['id'] == $semana['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($semana['nombre']); ?>
                        <?php echo $semana['activa'] ? ' (Activa)' : ''; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (!$semanaSeleccionada): ?>
            <div class="alert alert-warning">
                ⚠️ Selecciona una semana para ver el resumen financiero.
            </div>
            <?php else: ?>

            <!-- Estadísticas principales -->
            <div class="stats-grid">
                <div class="stat-card income">
                    <div class="stat-number">$<?php echo formatMoney($totales['ingresos']); ?></div>
                    <div class="stat-label">Total Ingresos</div>
                </div>
                <div class="stat-card debt">
                    <div class="stat-number">$<?php echo formatMoney($totales['deudas']); ?></div>
                    <div class="stat-label">Total Deudas</div>
                </div>
                <div class="stat-card balance <?php echo ($totales['neto'] >= 0) ? 'positive' : 'negative'; ?>">
                    <div class="stat-number">$<?php echo formatMoney($totales['neto']); ?></div>
                    <div class="stat-label">Saldo Neto</div>
                </div>
            </div>

            <!-- Botones de exportación -->
            <div class="export-buttons">
                <button class="btn" onclick="imprimirResumen()">🖨️ Imprimir Resumen</button>
                <button class="btn btn-secondary" onclick="exportarCSV()">📄 Exportar CSV</button>
            </div>

                <!-- Explicación de conceptos -->
                <div class="alert alert-warning" style="margin-bottom: 20px;">
                    💡 <strong>Explicación de la tabla:</strong><br>
                    • <strong>Lo Recibido:</strong> Dinero que realmente has cobrado de cada equipo<br>
                    • <strong>Lo que Deben:</strong> Deudas generadas (tarjetas, multas, cuotas, etc.)<br>
                    • <strong>Saldo:</strong> Si es positivo (verde) = ese equipo te debe dinero | Si es negativo (rojo) = ese equipo está al día o tiene crédito
                </div>

                <!-- Resumen por equipo -->
                <div class="resumen-table-container">
                    <h2 class="section-title">📊 Estado de Cada Equipo - <?php echo htmlspecialchars($semanaSeleccionada['nombre']); ?></h2>
                    
                    <?php if (count($resumenData) > 0): ?>
                    <table class="table" id="tablaResumen">
                        <thead>
                            <tr>
                                <th>Equipo</th>
                                <th class="text-right">💰 Lo que has Recibido</th>
                                <th class="text-right">📋 Lo que te Deben</th>
                                <th class="text-right">⚖️ Balance Final</th>
                                <th class="text-center">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resumenData as $item): ?>
                            <?php 
                            $saldo = $item['total_deudas'] - $item['total_ingresos']; // Deudas - Ingresos = lo que te deben
                            $ha_pagado_suficiente = $item['total_ingresos'] >= 10; // Si ha pagado $10 o más
                            ?>
                            <tr <?php echo ($saldo > 0 && !$ha_pagado_suficiente) ? 'style="background: #fff3cd;"' : ''; ?>>
                                <td><strong>⚽ <?php echo htmlspecialchars($item['nombre']); ?></strong></td>
                                <td class="text-right money-positive">
                                    $<?php echo formatMoney($item['total_ingresos']); ?>
                                </td>
                                <td class="text-right money-negative">
                                    $<?php echo formatMoney($item['total_deudas']); ?>
                                </td>
                                <td class="text-right <?php echo ($saldo > 0 && !$ha_pagado_suficiente) ? 'money-negative' : 'money-positive'; ?>">
                                    <?php if ($ha_pagado_suficiente): ?>
                                        <strong>AL DÍA</strong>
                                    <?php elseif ($saldo > 0): ?>
                                        <strong>ME DEBE: $<?php echo formatMoney($saldo); ?></strong>
                                    <?php else: ?>
                                        <strong>AL DÍA</strong>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($ha_pagado_suficiente): ?>
                                        <span class="badge" style="background: #28a745; color: white;">AL DÍA</span>
                                    <?php elseif ($saldo > 0): ?>
                                        <span class="badge badge-deuda">EN DEUDA</span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #28a745; color: white;">AL DÍA</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="background: #f8f9fa; font-weight: bold;">
                                <td><strong>TOTALES SEMANA</strong></td>
                                <td class="text-right money-positive">
                                    <strong>$<?php echo formatMoney($totales['ingresos']); ?></strong>
                                </td>
                                <td class="text-right money-negative">
                                    <strong>$<?php echo formatMoney($totales['deudas']); ?></strong>
                                </td>
                                <td class="text-right <?php echo (($totales['deudas'] - $totales['ingresos']) > 0) ? 'money-negative' : 'money-positive'; ?>">
                                    <strong>PENDIENTE: $<?php echo formatMoney($totales['deudas'] - $totales['ingresos']); ?></strong>
                                </td>
                                <td class="text-center">
                                    <strong><?php echo count($resumenData); ?> EQUIPOS</strong>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                    <?php else: ?>
                    <div class="no-data">
                        <h3>📭 No hay datos para esta semana</h3>
                        <p>Aún no se han registrado movimientos para esta semana.</p>
                    </div>
                    <?php endif; ?>
                </div>            <?php endif; ?>
        </div>

        <!-- Contenido: Resumen General -->
        <div id="general" class="tab-content">
            <div class="resumen-table-container">
                <h2 class="section-title">📈 Resumen General por Semanas</h2>
                
                <?php if (count($resumen_general) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Semana</th>
                            <th class="text-center">Estado</th>
                            <th class="text-right">Ingresos</th>
                            <th class="text-right">Deudas</th>
                            <th class="text-right">Saldo Neto</th>
                            <th class="text-center">Movimientos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_general_ingresos = 0;
                        $total_general_deudas = 0;
                        $total_movimientos = 0;
                        ?>
                        <?php foreach ($resumen_general as $semana): ?>
                        <?php 
                        $saldo_semana = $semana['total_ingresos'] - $semana['total_deudas'];
                        $total_general_ingresos += $semana['total_ingresos'];
                        $total_general_deudas += $semana['total_deudas'];
                        $total_movimientos += $semana['total_movimientos'];
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($semana['nombre']); ?></strong>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-<?php echo $semana['activa'] ? 'active' : 'inactive'; ?>">
                                    <?php echo $semana['activa'] ? '🟢 Activa' : '🔴 Inactiva'; ?>
                                </span>
                            </td>
                            <td class="text-right money-positive">
                                $<?php echo formatMoney($semana['total_ingresos']); ?>
                            </td>
                            <td class="text-right money-negative">
                                $<?php echo formatMoney($semana['total_deudas']); ?>
                            </td>
                            <td class="text-right <?php echo ($saldo_semana > 0) ? 'money-positive' : (($saldo_semana < 0) ? 'money-negative' : 'money-zero'); ?>">
                                $<?php echo formatMoney($saldo_semana); ?>
                            </td>
                            <td class="text-center"><?php echo $semana['total_movimientos']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #f8f9fa; font-weight: bold;">
                            <td colspan="2"><strong>TOTALES CAMPEONATO</strong></td>
                            <td class="text-right money-positive">
                                <strong>$<?php echo formatMoney($total_general_ingresos); ?></strong>
                            </td>
                            <td class="text-right money-negative">
                                <strong>$<?php echo formatMoney($total_general_deudas); ?></strong>
                            </td>
                            <td class="text-right <?php echo (($total_general_ingresos - $total_general_deudas) > 0) ? 'money-positive' : 'money-negative'; ?>">
                                <strong>$<?php echo formatMoney($total_general_ingresos - $total_general_deudas); ?></strong>
                            </td>
                            <td class="text-center">
                                <strong><?php echo $total_movimientos; ?></strong>
                            </td>
                        </tr>
                    </tfoot>
                </table>
                <?php else: ?>
                <div class="no-data">
                    <h3>📭 No hay semanas registradas</h3>
                    <p>Ve a la sección de Semanas para crear las primeras semanas del campeonato.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Contenido: Detalle de Movimientos -->
        <div id="detalle" class="tab-content">
            <?php if ($semanaSeleccionada && isset($movimientos_detalle)): ?>
            <div class="resumen-table-container">
                <h2 class="section-title">📋 Detalle de Movimientos - <?php echo htmlspecialchars($semanaSeleccionada['nombre']); ?></h2>
                
                <?php if (count($movimientos_detalle) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Equipo</th>
                            <th>Tipo</th>
                            <th>Concepto</th>
                            <th class="text-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movimientos_detalle as $mov): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($mov['fecha_creacion'])); ?></td>
                            <td><?php echo htmlspecialchars($mov['equipo_nombre']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo strtolower($mov['tipo']); ?>">
                                    <?php echo $mov['tipo']; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($mov['concepto']); ?></td>
                            <td class="text-right <?php echo ($mov['tipo'] === 'INGRESO') ? 'money-positive' : 'money-negative'; ?>">
                                $<?php echo formatMoney($mov['monto']); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">
                    <h3>📭 No hay movimientos en esta semana</h3>
                    <p>Ve a la sección de Movimientos para registrar el primer movimiento.</p>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                ⚠️ Selecciona una semana en la pestaña "Por Semana" para ver el detalle de movimientos.
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Función para cambiar semana
        function cambiarSemana(semanaId) {
            if (semanaId) {
                window.location.href = 'resumen.php?semana=' + semanaId;
            }
        }

        // Función para mostrar pestañas
        function mostrarTab(tabId) {
            // Ocultar todas las pestañas
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remover clase active de todos los botones
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Mostrar pestaña seleccionada
            document.getElementById(tabId).classList.add('active');
            
            // Agregar clase active al botón correspondiente
            event.target.classList.add('active');
        }

        // Función para imprimir resumen
        function imprimirResumen() {
            window.print();
        }

        // Función para exportar CSV
        function exportarCSV() {
            const tabla = document.getElementById('tablaResumen');
            if (!tabla) {
                alert('No hay datos para exportar');
                return;
            }

            let csv = 'Equipo,Ingresos,Deudas,Saldo,Mov. Ingresos,Mov. Deudas\n';
            
            const filas = tabla.querySelectorAll('tbody tr');
            filas.forEach(fila => {
                const celdas = fila.querySelectorAll('td');
                const datos = Array.from(celdas).map(celda => {
                    return '"' + celda.textContent.trim().replace(/"/g, '""') + '"';
                });
                csv += datos.join(',') + '\n';
            });

            // Crear y descargar archivo
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'resumen_campeonato.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Animación de entrada para las estadísticas
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.stat-card');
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
    </script>
</body>
</html>