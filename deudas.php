<?php
require_once 'db.php';

// Obtener deudas pendientes por equipo y semana
$deudas_por_equipo = $pdo->query("
    SELECT 
        e.id as equipo_id,
        e.nombre as equipo_nombre,
        e.categoria,
        s.id as semana_id,
        s.nombre as semana_nombre,
        s.numero_semana,
        SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END) as total_debe,
        SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE 0 END) as total_pagado,
        (SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END) - 
         SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE 0 END)) as saldo_pendiente
    FROM equipos e
    CROSS JOIN semanas s
    LEFT JOIN movimientos m ON e.id = m.equipo_id AND s.id = m.semana_id
    GROUP BY e.id, e.nombre, s.id, s.nombre, s.numero_semana
    HAVING total_debe > 0 OR total_pagado > 0
    ORDER BY e.categoria, e.nombre, s.numero_semana
")->fetchAll();

// Calcular resumen por semana - lo que deberías tener vs lo real
$resumen_semanas = $pdo->query("
    SELECT 
        s.id,
        s.nombre,
        s.numero_semana,
        s.activa,
        -- Total que deberías haber recibido (todas las deudas generadas)
        COALESCE(SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END), 0) as total_esperado,
        -- Total que realmente has recibido (ingresos)
        COALESCE(SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE 0 END), 0) as total_recibido,
        -- Lo que aún te deben (igual al total de deudas)
        COALESCE(SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END), 0) as pendiente_cobrar
    FROM semanas s
    LEFT JOIN movimientos m ON s.id = m.semana_id
    GROUP BY s.id, s.nombre, s.numero_semana, s.activa
    ORDER BY s.numero_semana
")->fetchAll();

// Resumen de deudas por equipo (consolidado)
$deudas_consolidadas = $pdo->query("
    SELECT 
        e.id,
        e.nombre,
        e.categoria,
        COALESCE(SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END), 0) as total_debe,
        COALESCE(SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE 0 END), 0) as total_pagado,
        (COALESCE(SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END), 0) - 
         COALESCE(SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE 0 END), 0)) as saldo_total
    FROM equipos e
    LEFT JOIN movimientos m ON e.id = m.equipo_id
    GROUP BY e.id, e.nombre, e.categoria
    HAVING total_debe > 0 OR total_pagado > 0
    ORDER BY saldo_total DESC, e.categoria, e.nombre
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Control de Deudas - Campeonato de Fútbol</title>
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

        .tabs {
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
            background: linear-gradient(45deg, #e74c3c, #c0392b);
            color: white;
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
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
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #7f8c8d;
            font-weight: 500;
        }

        .stat-card.debt .stat-number {
            color: #e74c3c;
        }

        .stat-card.income .stat-number {
            color: #27ae60;
        }

        .stat-card.pending .stat-number {
            color: #f39c12;
        }

        .content-card {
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
            position: sticky;
            top: 0;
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

        .money-positive {
            color: #27ae60;
            font-weight: 600;
        }

        .money-negative {
            color: #e74c3c;
            font-weight: 600;
        }

        .money-pending {
            color: #f39c12;
            font-weight: 600;
        }

        .money-zero {
            color: #95a5a6;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-debe {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-pagado {
            background: #d4edda;
            color: #155724;
        }

        .badge-pendiente {
            background: #fff3cd;
            color: #856404;
        }

        .badge-activa {
            background: #d1ecf1;
            color: #0c5460;
        }

        .equipo-header {
            background: #e9ecef;
            font-weight: bold;
            color: #495057;
        }

        .highlight-row {
            background: #fff3cd !important;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            text-align: center;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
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
            
            .table {
                font-size: 0.9rem;
            }
            
            .table th,
            .table td {
                padding: 8px;
            }
        }

        /* Estilos para botones de reportes */
        .btn {
            display: inline-block;
            padding: 10px 20px;
            margin: 5px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }

        .btn-primary {
            background: linear-gradient(45deg, #3498db, #2980b9);
            color: white;
        }

        .btn-success {
            background: linear-gradient(45deg, #27ae60, #229954);
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(45deg, #95a5a6, #7f8c8d);
            color: white;
        }

        .btn-info {
            background: linear-gradient(45deg, #17a2b8, #138496);
            color: white;
        }

        .d-flex {
            display: flex;
        }

        .flex-wrap {
            flex-wrap: wrap;
        }

        .gap-2 {
            gap: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">⬅ Volver al Dashboard</a>

        <div class="header">
            <h1>💳 Control de Deudas</h1>
            <p>Monitorea quién debe, cuánto y a qué semana corresponde cada deuda</p>
        </div>

        <!-- Pestañas -->
        <div class="tabs">
            <div class="tab-buttons">
                <button class="tab-btn active" onclick="mostrarTab('consolidado')">
                    💰 Deudas por Equipo
                </button>
                <button class="tab-btn" onclick="mostrarTab('por-semana')">
                    📅 Estado por Semana
                </button>
                <button class="tab-btn" onclick="mostrarTab('detallado')">
                    📋 Detalle Completo
                </button>
            </div>
        </div>

        <!-- Estadísticas generales -->
        <div class="stats-grid">
            <?php 
            $total_esperado = array_sum(array_column($resumen_semanas, 'total_esperado'));
            $total_recibido = array_sum(array_column($resumen_semanas, 'total_recibido'));
            $total_pendiente = $total_esperado - $total_recibido;
            ?>
            <div class="stat-card debt">
                <div class="stat-number">$<?php echo formatMoney($total_esperado); ?></div>
                <div class="stat-label">Total Esperado</div>
            </div>
            <div class="stat-card income">
                <div class="stat-number">$<?php echo formatMoney($total_recibido); ?></div>
                <div class="stat-label">Total Recibido</div>
            </div>
            <div class="stat-card pending">
                <div class="stat-number">$<?php echo formatMoney($total_pendiente); ?></div>
                <div class="stat-label">Pendiente de Cobrar</div>
            </div>
        </div>

        <!-- TAB 1: Deudas Consolidadas por Equipo -->
        <div id="consolidado" class="tab-content active">
            <div class="content-card">
                <h2 class="section-title">💰 Resumen de Deudas por Equipo</h2>
                <div class="alert alert-info">
                    💡 <strong>Explicación:</strong> Esta tabla muestra el balance total de cada equipo. 
                    Si el saldo es positivo (rojo), el equipo te debe dinero. Si es negativo (verde), está al día o tiene crédito.
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Equipo</th>
                            <th class="text-right">Total que Debe</th>
                            <th class="text-right">Total que Ha Pagado</th>
                            <th class="text-right">Saldo Final</th>
                            <th class="text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($deudas_consolidadas as $equipo): ?>
                        <tr <?php echo ($equipo['saldo_total'] > 0) ? 'class="highlight-row"' : ''; ?>>
                            <td>
                                <strong>⚽ <?php echo htmlspecialchars($equipo['nombre']); ?></strong>
                                <br><small style="color: #6c757d;">
                                    <?php 
                                    switch($equipo['categoria']) {
                                        case 'VARONES_GRUPO_1': echo '🏆 Varones - Grupo 1'; break;
                                        case 'VARONES_GRUPO_2': echo '🏆 Varones - Grupo 2'; break;
                                        case 'MUJERES': echo '👩‍⚽ Mujeres'; break;
                                        default: echo '📋 Sin categoría';
                                    }
                                    ?>
                                </small>
                            </td>
                            <td class="text-right money-negative">
                                $<?php echo formatMoney($equipo['total_debe']); ?>
                            </td>
                            <td class="text-right money-positive">
                                $<?php echo formatMoney($equipo['total_pagado']); ?>
                            </td>
                            <td class="text-right <?php echo ($equipo['saldo_total'] > 0) ? 'money-pending' : (($equipo['saldo_total'] < 0) ? 'money-positive' : 'money-zero'); ?>">
                                $<?php echo formatMoney(abs($equipo['saldo_total'])); ?>
                            </td>
                            <td class="text-center">
                                <?php 
                                $ha_pagado_suficiente = $equipo['total_pagado'] >= 10; // Si ha pagado $10 o más
                                if ($ha_pagado_suficiente): ?>
                                    <span class="badge badge-pagado">AL DÍA</span>
                                <?php elseif ($equipo['saldo_total'] > 0): ?>
                                    <span class="badge badge-debe">EN DEUDA</span>
                                <?php else: ?>
                                    <span class="badge badge-pagado">AL DÍA</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: Estado por Semana -->
        <div id="por-semana" class="tab-content">
            <div class="content-card">
                <h2 class="section-title">📅 Lo que Deberías Tener vs Lo Real por Semana</h2>
                <div class="alert alert-info">
                    💡 <strong>Explicación:</strong> Compara cuánto dinero deberías haber recibido (total esperado) 
                    vs cuánto realmente has recibido (total recibido). La diferencia es lo que aún te deben.
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Semana</th>
                            <th class="text-center">Estado</th>
                            <th class="text-right">Total Esperado</th>
                            <th class="text-right">Total Recibido</th>
                            <th class="text-right">Pendiente de Cobrar</th>
                            <th class="text-center">% Cobrado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resumen_semanas as $semana): ?>
                        <?php 
                        // Cada semana debe pagar $10, el porcentaje se calcula basado en eso
                        $monto_esperado_por_semana = 10;
                        $porcentaje = $monto_esperado_por_semana > 0 ? 
                                     ($semana['total_recibido'] / $monto_esperado_por_semana) * 100 : 0;
                        // Limitar el porcentaje a máximo 100%
                        $porcentaje = min($porcentaje, 100);
                        ?>
                        <tr <?php echo ($semana['pendiente_cobrar'] > 0) ? 'class="highlight-row"' : ''; ?>>
                            <td><strong><?php echo htmlspecialchars($semana['nombre']); ?></strong></td>
                            <td class="text-center">
                                <?php if ($semana['activa']): ?>
                                    <span class="badge badge-activa">ACTIVA</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right money-negative">
                                $<?php echo formatMoney($semana['total_esperado']); ?>
                            </td>
                            <td class="text-right money-positive">
                                $<?php echo formatMoney($semana['total_recibido']); ?>
                            </td>
                            <td class="text-right <?php echo ($semana['pendiente_cobrar'] > 0) ? 'money-pending' : 'money-zero'; ?>">
                                $<?php echo formatMoney($semana['pendiente_cobrar']); ?>
                            </td>
                            <td class="text-center">
                                <strong style="color: <?php echo ($porcentaje >= 80) ? '#27ae60' : (($porcentaje >= 50) ? '#f39c12' : '#e74c3c'); ?>">
                                    <?php echo number_format($porcentaje, 1); ?>%
                                </strong>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 3: Detalle Completo -->
        <div id="detallado" class="tab-content">
            <div class="content-card">
                <h2 class="section-title">📋 Detalle de Deudas por Equipo y Semana</h2>
                <div class="alert alert-info">
                    💡 <strong>Explicación:</strong> Muestra el detalle de cada equipo en cada semana: 
                    cuánto debe, cuánto ha pagado y cuál es el saldo pendiente para esa semana específica.
                </div>
                
                <!-- Botones para generar reportes -->
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-12">
                        <div class="d-flex flex-wrap gap-2">
                            <button onclick="generarReportePDF()" class="btn btn-primary">
                                📄 Generar Reporte PDF
                            </button>
                            <button onclick="generarReporteExcel()" class="btn btn-success">
                                📊 Exportar a Excel
                            </button>
                            <button onclick="imprimirReporte()" class="btn btn-secondary">
                                🖨️ Imprimir Reporte
                            </button>
                            <button onclick="enviarReportePorEmail()" class="btn btn-info">
                                📧 Enviar por Email
                            </button>
                        </div>
                    </div>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Equipo</th>
                            <th>Semana</th>
                            <th class="text-right">Debe en esta Semana</th>
                            <th class="text-right">Ha Pagado</th>
                            <th class="text-right">Saldo Semana</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $current_equipo = '';
                        foreach ($deudas_por_equipo as $item): 
                            $is_new_equipo = ($current_equipo !== $item['equipo_nombre']);
                            $current_equipo = $item['equipo_nombre'];
                        ?>
                        <tr <?php echo $is_new_equipo ? 'class="equipo-header"' : ''; ?> 
                            <?php echo ($item['saldo_pendiente'] > 0) ? 'style="background: #fff3cd;"' : ''; ?>>
                            
                            <?php if ($is_new_equipo): ?>
                            <td>
                                <strong>⚽ <?php echo htmlspecialchars($item['equipo_nombre']); ?></strong>
                                <br><small style="color: #6c757d;">
                                    <?php 
                                    switch($item['categoria']) {
                                        case 'VARONES_GRUPO_1': echo '🏆 Varones - Grupo 1'; break;
                                        case 'VARONES_GRUPO_2': echo '🏆 Varones - Grupo 2'; break;
                                        case 'MUJERES': echo '👩‍⚽ Mujeres'; break;
                                        default: echo '📋 Sin categoría';
                                    }
                                    ?>
                                </small>
                            </td>
                            <?php else: ?>
                            <td style="padding-left: 30px; color: #6c757d;">└─ <?php echo htmlspecialchars($item['equipo_nombre']); ?></td>
                            <?php endif; ?>
                            
                            <td><?php echo htmlspecialchars($item['semana_nombre']); ?></td>
                            <td class="text-right money-negative">
                                $<?php echo formatMoney($item['total_debe']); ?>
                            </td>
                            <td class="text-right money-positive">
                                $<?php echo formatMoney($item['total_pagado']); ?>
                            </td>
                            <td class="text-right <?php echo ($item['saldo_pendiente'] > 0) ? 'money-pending' : (($item['saldo_pendiente'] < 0) ? 'money-positive' : 'money-zero'); ?>">
                                <?php if ($item['saldo_pendiente'] > 0): ?>
                                    <strong>DEBE: $<?php echo formatMoney($item['saldo_pendiente']); ?></strong>
                                <?php elseif ($item['saldo_pendiente'] < 0): ?>
                                    <strong>CRÉDITO: $<?php echo formatMoney(abs($item['saldo_pendiente'])); ?></strong>
                                <?php else: ?>
                                    <span class="money-zero">AL DÍA</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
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

        // Funciones para generar reportes
        function generarReportePDF() {
            const contenido = document.getElementById('detallado');
            const ventana = window.open('', '_blank');
            
            ventana.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Reporte de Deudas - Campeonato de Fútbol</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 10px; }
                        .fecha { text-align: right; color: #666; margin-bottom: 20px; }
                        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #f2f2f2; font-weight: bold; }
                        .text-right { text-align: right; }
                        .money-negative { color: #dc3545; font-weight: bold; }
                        .money-positive { color: #28a745; font-weight: bold; }
                        .money-pending { color: #fd7e14; font-weight: bold; }
                        .equipo-header { background-color: #f8f9fa; }
                        @media print { body { margin: 0; } }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h1>📋 DETALLE DE DEUDAS POR EQUIPO Y SEMANA</h1>
                        <h2>Campeonato de Fútbol</h2>
                    </div>
                    <div class="fecha">
                        📅 Generado el: ${new Date().toLocaleDateString('es-ES', { 
                            year: 'numeric', 
                            month: 'long', 
                            day: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        })}
                    </div>
                    ${contenido.querySelector('table').outerHTML}
                    <div style="margin-top: 30px; text-align: center; color: #666;">
                        <small>Sistema de Gestión de Campeonato de Fútbol</small>
                    </div>
                </body>
                </html>
            `);
            
            ventana.document.close();
            setTimeout(() => {
                ventana.print();
            }, 500);
        }

        function generarReporteExcel() {
            const tabla = document.querySelector('#detallado table');
            let csv = 'Equipo,Semana,Debe en esta Semana,Ha Pagado,Saldo Semana\\n';
            
            const filas = tabla.querySelectorAll('tbody tr');
            filas.forEach(fila => {
                const celdas = fila.querySelectorAll('td');
                if (celdas.length > 0) {
                    let linea = '';
                    celdas.forEach((celda, index) => {
                        let texto = celda.textContent.trim().replace(/[",]/g, '');
                        if (index > 0) linea += ',';
                        linea += '"' + texto + '"';
                    });
                    csv += linea + '\\n';
                }
            });
            
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'detalle_deudas_por_equipo_y_semana_' + new Date().toISOString().slice(0,10) + '.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        function imprimirReporte() {
            // Usar la misma función que PDF pero auto-imprimir
            generarReportePDF();
        }

        function enviarReportePorEmail() {
            const fecha = new Date().toLocaleDateString('es-ES');
            const subject = `Detalle de Deudas por Equipo y Semana - Campeonato de Fútbol - ${fecha}`;
            const body = `Adjunto encontrarás el detalle de deudas por equipo y semana del campeonato de fútbol generado el ${fecha}.\\n\\nEste reporte muestra el desglose específico de cada equipo en cada semana del campeonato.\\n\\nSaludos cordiales.`;
            
            const mailtoLink = `mailto:?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
            window.location.href = mailtoLink;
            
            // Mostrar instrucciones al usuario
            alert('📧 Se abrirá tu cliente de email. Recuerda:\n\n1. Generar primero el reporte PDF\n2. Adjuntarlo al email\n3. Completar los destinatarios\n\n¡El asunto y mensaje ya están preparados!');
        }

        // Animación de entrada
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