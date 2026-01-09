<?php
require_once 'db.php';

// Obtener todos los equipos
$stmt = $pdo->prepare("SELECT * FROM equipos ORDER BY categoria, nombre");
$stmt->execute();
$equipos = $stmt->fetchAll();

// Obtener equipo seleccionado
$equipoSeleccionado = null;
if (isset($_GET['equipo'])) {
    $stmt = $pdo->prepare("SELECT * FROM equipos WHERE id = ?");
    $stmt->execute([$_GET['equipo']]);
    $equipoSeleccionado = $stmt->fetch();
}

// Datos del historial del equipo
$historialEquipo = [];
$resumenEquipo = [
    'total_pagado' => 0,
    'total_debido' => 0,
    'saldo_final' => 0,
    'movimientos_totales' => 0,
    'semanas_activas' => 0
];

if ($equipoSeleccionado) {
    // Obtener historial completo del equipo
    $stmt = $pdo->prepare("
        SELECT m.*, s.nombre as semana_nombre, s.numero_semana
        FROM movimientos m 
        JOIN semanas s ON m.semana_id = s.id 
        WHERE m.equipo_id = ? 
        ORDER BY s.numero_semana ASC, m.fecha_creacion ASC
    ");
    $stmt->execute([$equipoSeleccionado['id']]);
    $historialEquipo = $stmt->fetchAll();
    
    // Calcular resumen del equipo
    foreach ($historialEquipo as $movimiento) {
        if ($movimiento['tipo'] === 'INGRESO') {
            $resumenEquipo['total_pagado'] += $movimiento['monto'];
        } else {
            $resumenEquipo['total_debido'] += $movimiento['monto'];
        }
        $resumenEquipo['movimientos_totales']++;
    }
    
    $resumenEquipo['saldo_final'] = $resumenEquipo['total_pagado'] - $resumenEquipo['total_debido'];
    
    // Contar semanas en las que ha participado
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT semana_id) as semanas
        FROM movimientos 
        WHERE equipo_id = ?
    ");
    $stmt->execute([$equipoSeleccionado['id']]);
    $resumenEquipo['semanas_activas'] = $stmt->fetch()['semanas'];
    
    // Obtener resumen por semana
    $stmt = $pdo->prepare("
        SELECT 
            s.nombre as semana_nombre,
            s.numero_semana,
            COALESCE(SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE 0 END), 0) as ingresos,
            COALESCE(SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END), 0) as deudas,
            COUNT(m.id) as num_movimientos
        FROM semanas s
        LEFT JOIN movimientos m ON s.id = m.semana_id AND m.equipo_id = ?
        WHERE s.id IN (SELECT DISTINCT semana_id FROM movimientos WHERE equipo_id = ?)
        GROUP BY s.id, s.nombre, s.numero_semana
        ORDER BY s.numero_semana ASC
    ");
    $stmt->execute([$equipoSeleccionado['id'], $equipoSeleccionado['id']]);
    $resumenPorSemana = $stmt->fetchAll();
}

// Obtener resumen general de todos los equipos
$stmt = $pdo->query("
    SELECT 
        e.id,
        e.nombre,
        e.fecha_creacion,
        COALESCE(SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE 0 END), 0) as total_pagado,
        COALESCE(SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END), 0) as total_debido,
        COUNT(m.id) as total_movimientos,
        COUNT(DISTINCT m.semana_id) as semanas_participadas
    FROM equipos e
    LEFT JOIN movimientos m ON e.id = m.equipo_id
    GROUP BY e.id, e.nombre, e.fecha_creacion
    ORDER BY e.nombre ASC
");
$resumenGeneral = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial por Equipo - Campeonato de Fútbol</title>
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

        .equipo-selector {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .form-control {
            width: 100%;
            max-width: 400px;
            padding: 12px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 16px;
            margin: 15px auto;
        }

        .equipo-info {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .equipo-nombre {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .equipo-categoria {
            font-size: 1rem;
            font-weight: 600;
            padding: 6px 15px;
            border-radius: 25px;
            margin-bottom: 15px;
            display: inline-block;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            box-shadow: 0 2px 6px rgba(52, 152, 219, 0.3);
        }

        .equipo-fecha {
            color: #7f8c8d;
            margin-bottom: 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #7f8c8d;
            font-weight: 500;
        }

        .stat-card.paid .stat-number {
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

        .stat-card.neutral .stat-number {
            color: #95a5a6;
        }

        .historial-container {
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
            padding: 12px;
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

        .export-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .equipos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .equipo-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            cursor: pointer;
        }

        .equipo-card:hover {
            transform: translateY(-5px);
        }

        .equipo-card-nombre {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .equipo-card-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
        }

        .equipo-card-stat {
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .equipo-card-stat-number {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .equipo-card-stat-label {
            font-size: 0.8rem;
            color: #7f8c8d;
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
            
            .equipos-grid {
                grid-template-columns: 1fr;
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
            .export-buttons,
            .equipo-selector {
                display: none;
            }
            
            .historial-container {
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
            <h1>📋 Historial por Equipo</h1>
            <p>Consulta el historial financiero completo de cada equipo</p>
        </div>

        <!-- Pestañas de navegación -->
        <div class="navigation-tabs">
            <div class="tab-buttons">
                <button class="tab-btn active" onclick="mostrarTab('individual')">
                    👤 Historial Individual
                </button>
                <button class="tab-btn" onclick="mostrarTab('comparativo')">
                    📊 Comparativo General
                </button>
            </div>
        </div>

        <!-- Contenido: Historial Individual -->
        <div id="individual" class="tab-content active">
            <!-- Selector de equipo -->
            <div class="equipo-selector">
                <h3>👥 Seleccionar Equipo</h3>
                <select onchange="cambiarEquipo(this.value)" class="form-control">
                    <option value="">Selecciona un equipo...</option>
                    <?php 
                    $currentCategory = '';
                    foreach ($equipos as $equipo): 
                        if ($currentCategory != $equipo['categoria']):
                            if ($currentCategory != '') echo '</optgroup>';
                            
                            $categoryName = '';
                            switch($equipo['categoria']) {
                                case 'VARONES_GRUPO_1': $categoryName = '🏆 Varones - Grupo 1'; break;
                                case 'VARONES_GRUPO_2': $categoryName = '🏆 Varones - Grupo 2'; break;
                                case 'MUJERES': $categoryName = '👩‍⚽ Mujeres'; break;
                                default: $categoryName = '📋 Sin categoría';
                            }
                            
                            echo '<optgroup label="' . $categoryName . '">';
                            $currentCategory = $equipo['categoria'];
                        endif;
                    ?>
                    <option value="<?php echo $equipo['id']; ?>" 
                            <?php echo ($equipoSeleccionado && $equipoSeleccionado['id'] == $equipo['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($equipo['nombre']); ?>
                    </option>
                    <?php endforeach; ?>
                    <?php if ($currentCategory != ''): ?>
                    </optgroup>
                    <?php endif; ?>
                </select>
            </div>

            <?php if (!$equipoSeleccionado): ?>
            <div class="alert alert-warning">
                ⚠️ Selecciona un equipo para ver su historial financiero.
            </div>
            <?php else: ?>

            <!-- Información del equipo -->
            <div class="equipo-info">
                <div class="equipo-nombre">⚽ <?php echo htmlspecialchars($equipoSeleccionado['nombre']); ?></div>
                <div class="equipo-categoria">
                    <?php 
                    switch($equipoSeleccionado['categoria']) {
                        case 'VARONES_GRUPO_1': echo '🏆 Varones - Grupo 1'; break;
                        case 'VARONES_GRUPO_2': echo '🏆 Varones - Grupo 2'; break;
                        case 'MUJERES': echo '👩‍⚽ Mujeres'; break;
                        default: echo '📋 Sin categoría';
                    }
                    ?>
                </div>
                <div class="equipo-fecha">
                    📅 Registrado: <?php echo date('d/m/Y', strtotime($equipoSeleccionado['fecha_creacion'])); ?>
                </div>
                
                <?php if (!empty($equipoSeleccionado['nota'])): ?>
                <div style="font-style: italic; color: #7f8c8d; margin-top: 10px;">
                    "<?php echo htmlspecialchars($equipoSeleccionado['nota']); ?>"
                </div>
                <?php endif; ?>
            </div>

            <!-- Estadísticas del equipo -->
            <div class="stats-grid">
                <div class="stat-card paid">
                    <div class="stat-number">$<?php echo formatMoney($resumenEquipo['total_pagado']); ?></div>
                    <div class="stat-label">Total Pagado</div>
                </div>
                <div class="stat-card debt">
                    <div class="stat-number">$<?php echo formatMoney($resumenEquipo['total_debido']); ?></div>
                    <div class="stat-label">Total Debido</div>
                </div>
                <div class="stat-card balance <?php echo ($resumenEquipo['saldo_final'] > 0) ? 'positive' : (($resumenEquipo['saldo_final'] < 0) ? 'negative' : 'neutral'); ?>">
                    <div class="stat-number">$<?php echo formatMoney($resumenEquipo['saldo_final']); ?></div>
                    <div class="stat-label">Saldo Final</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $resumenEquipo['movimientos_totales']; ?></div>
                    <div class="stat-label">Total Movimientos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $resumenEquipo['semanas_activas']; ?></div>
                    <div class="stat-label">Semanas Activas</div>
                </div>
            </div>

            <!-- Botones de exportación -->
            <div class="export-buttons">
                <button class="btn" onclick="imprimirHistorial()">🖨️ Imprimir Historial</button>
                <button class="btn btn-secondary" onclick="exportarHistorialCSV()">📄 Exportar CSV</button>
            </div>

            <!-- Resumen por semana -->
            <?php if (isset($resumenPorSemana) && count($resumenPorSemana) > 0): ?>
            <div class="historial-container">
                <h2 class="section-title">📊 Resumen por Semana</h2>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Semana</th>
                            <th class="text-right">Ingresos</th>
                            <th class="text-right">Deudas</th>
                            <th class="text-right">Saldo</th>
                            <th class="text-center">Movimientos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resumenPorSemana as $semana): ?>
                        <?php $saldo = $semana['ingresos'] - $semana['deudas']; ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($semana['semana_nombre']); ?></strong></td>
                            <td class="text-right money-positive">$<?php echo formatMoney($semana['ingresos']); ?></td>
                            <td class="text-right money-negative">$<?php echo formatMoney($semana['deudas']); ?></td>
                            <td class="text-right <?php echo ($saldo > 0) ? 'money-positive' : (($saldo < 0) ? 'money-negative' : 'money-zero'); ?>">
                                $<?php echo formatMoney($saldo); ?>
                            </td>
                            <td class="text-center"><?php echo $semana['num_movimientos']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- Historial detallado -->
            <div class="historial-container">
                <h2 class="section-title">📋 Historial Detallado de Movimientos</h2>
                
                <?php if (count($historialEquipo) > 0): ?>
                <table class="table" id="tablaHistorial">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Semana</th>
                            <th>Tipo</th>
                            <th>Concepto</th>
                            <th class="text-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historialEquipo as $movimiento): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($movimiento['fecha_creacion'])); ?></td>
                            <td><?php echo htmlspecialchars($movimiento['semana_nombre']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo strtolower($movimiento['tipo']); ?>">
                                    <?php echo $movimiento['tipo']; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($movimiento['concepto']); ?></td>
                            <td class="text-right <?php echo ($movimiento['tipo'] === 'INGRESO') ? 'money-positive' : 'money-negative'; ?>">
                                $<?php echo formatMoney($movimiento['monto']); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">
                    <h3>📭 No hay movimientos registrados</h3>
                    <p>Este equipo aún no tiene movimientos financieros registrados.</p>
                </div>
                <?php endif; ?>
            </div>

            <?php endif; ?>
        </div>

        <!-- Contenido: Comparativo General -->
        <div id="comparativo" class="tab-content">
            <div class="historial-container">
                <h2 class="section-title">📊 Comparativo de Todos los Equipos</h2>
                
                <div class="equipos-grid">
                    <?php foreach ($resumenGeneral as $equipo): ?>
                    <?php $saldo = $equipo['total_pagado'] - $equipo['total_debido']; ?>
                    <div class="equipo-card" onclick="verEquipo(<?php echo $equipo['id']; ?>)">
                        <div class="equipo-card-nombre">
                            ⚽ <?php echo htmlspecialchars($equipo['nombre']); ?>
                        </div>
                        
                        <div class="equipo-card-stats">
                            <div class="equipo-card-stat">
                                <div class="equipo-card-stat-number money-positive">
                                    $<?php echo formatMoney($equipo['total_pagado']); ?>
                                </div>
                                <div class="equipo-card-stat-label">Pagado</div>
                            </div>
                            
                            <div class="equipo-card-stat">
                                <div class="equipo-card-stat-number money-negative">
                                    $<?php echo formatMoney($equipo['total_debido']); ?>
                                </div>
                                <div class="equipo-card-stat-label">Debido</div>
                            </div>
                        </div>
                        
                        <div class="equipo-card-stat" style="margin-bottom: 15px;">
                            <div class="equipo-card-stat-number <?php echo ($saldo > 0) ? 'money-positive' : (($saldo < 0) ? 'money-negative' : 'money-zero'); ?>">
                                $<?php echo formatMoney($saldo); ?>
                            </div>
                            <div class="equipo-card-stat-label">Saldo Final</div>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; font-size: 0.9rem; color: #7f8c8d;">
                            <span><?php echo $equipo['total_movimientos']; ?> movimientos</span>
                            <span><?php echo $equipo['semanas_participadas']; ?> semanas</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Tabla resumen -->
                <div style="margin-top: 30px;">
                    <h3 class="section-title">📋 Tabla Resumen</h3>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Equipo</th>
                                <th class="text-right">Total Pagado</th>
                                <th class="text-right">Total Debido</th>
                                <th class="text-right">Saldo Final</th>
                                <th class="text-center">Movimientos</th>
                                <th class="text-center">Semanas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resumenGeneral as $equipo): ?>
                            <?php $saldo = $equipo['total_pagado'] - $equipo['total_debido']; ?>
                            <tr onclick="verEquipo(<?php echo $equipo['id']; ?>)" style="cursor: pointer;">
                                <td><strong><?php echo htmlspecialchars($equipo['nombre']); ?></strong></td>
                                <td class="text-right money-positive">
                                    $<?php echo formatMoney($equipo['total_pagado']); ?>
                                </td>
                                <td class="text-right money-negative">
                                    $<?php echo formatMoney($equipo['total_debido']); ?>
                                </td>
                                <td class="text-right <?php echo ($saldo > 0) ? 'money-positive' : (($saldo < 0) ? 'money-negative' : 'money-zero'); ?>">
                                    $<?php echo formatMoney($saldo); ?>
                                </td>
                                <td class="text-center"><?php echo $equipo['total_movimientos']; ?></td>
                                <td class="text-center"><?php echo $equipo['semanas_participadas']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Función para cambiar equipo
        function cambiarEquipo(equipoId) {
            if (equipoId) {
                window.location.href = 'historial.php?equipo=' + equipoId;
            }
        }

        // Función para ver equipo específico
        function verEquipo(equipoId) {
            window.location.href = 'historial.php?equipo=' + equipoId;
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

        // Función para imprimir historial
        function imprimirHistorial() {
            window.print();
        }

        // Función para exportar historial CSV
        function exportarHistorialCSV() {
            const tabla = document.getElementById('tablaHistorial');
            if (!tabla) {
                alert('No hay datos para exportar');
                return;
            }

            let csv = 'Fecha,Semana,Tipo,Concepto,Monto\n';
            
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
            
            const equipoNombre = '<?php echo $equipoSeleccionado ? htmlspecialchars($equipoSeleccionado['nombre']) : 'historial'; ?>';
            link.setAttribute('download', 'historial_' + equipoNombre.replace(/\s+/g, '_') + '.csv');
            
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Animación de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.stat-card, .equipo-card');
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