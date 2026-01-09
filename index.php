<?php
require_once 'db.php';

// Procesar gastos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'agregar_gasto') {
    $semana_id = $_POST['semana_id'];
    $concepto = trim($_POST['concepto']);
    $monto = $_POST['monto'];
    
    // Validar que no esté vacío
    if (!empty($concepto) && !empty($monto) && $monto > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO gastos_semana (semana_id, concepto, monto) VALUES (?, ?, ?)");
            $stmt->execute([$semana_id, $concepto, $monto]);
            
            // Redirigir para evitar reenvío del formulario
            header('Location: index.php?success=gasto_agregado');
            exit;
        } catch (Exception $e) {
            $error = "❌ Error al agregar gasto: " . $e->getMessage();
        }
    } else {
        $error = "❌ Por favor completa todos los campos correctamente";
    }
}

// Mensaje de éxito desde redirección
if (isset($_GET['success']) && $_GET['success'] === 'gasto_agregado') {
    $message = "✅ Gasto agregado exitosamente";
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

// Obtener datos para el dashboard
$totalEquipos = $pdo->query("SELECT COUNT(*) as total FROM equipos")->fetch()['total'];
$totalSemanas = $pdo->query("SELECT COUNT(*) as total FROM semanas")->fetch()['total'];
$semanaActiva = getActiveSemana($pdo);

// Determinar qué semana mostrar (filtrada o activa)
$semanaFiltro = $_GET['semana_filtro'] ?? null;
$semanaParaMostrar = null;

if ($semanaFiltro) {
    $stmt = $pdo->prepare("SELECT * FROM semanas WHERE id = ?");
    $stmt->execute([$semanaFiltro]);
    $semanaParaMostrar = $stmt->fetch();
} else {
    $semanaParaMostrar = $semanaActiva;
}

// Estadísticas de la semana mostrada (activa o filtrada)
$ingresosSemana = 0;
$deudasSemana = 0;
$gastosSemana = 0;
$saldoNeto = 0;
if ($semanaParaMostrar) {
    $ingresos = $pdo->prepare("SELECT COALESCE(SUM(monto), 0) as total FROM movimientos WHERE semana_id = ? AND tipo = 'INGRESO'");
    $ingresos->execute([$semanaParaMostrar['id']]);
    $ingresosSemana = $ingresos->fetch()['total'];
    
    $deudas = $pdo->prepare("SELECT COALESCE(SUM(monto), 0) as total FROM movimientos WHERE semana_id = ? AND tipo = 'DEUDA'");
    $deudas->execute([$semanaParaMostrar['id']]);
    $deudasSemana = $deudas->fetch()['total'];
    
    $gastos = $pdo->prepare("SELECT COALESCE(SUM(monto), 0) as total FROM gastos_semana WHERE semana_id = ?");
    $gastos->execute([$semanaParaMostrar['id']]);
    $gastosSemana = $gastos->fetch()['total'];
    
    $saldoNeto = $ingresosSemana - $gastosSemana;
}

// Los gastos ahora se gestionan desde movimientos.php

// Obtener todas las semanas para el dropdown
$todas_semanas = $pdo->query("SELECT * FROM semanas ORDER BY fecha_inicio DESC")->fetchAll();

// Obtener resumen de ingresos y gastos por cada semana
$resumen_semanas = [];
foreach ($todas_semanas as $semana) {
    $ingresos_semana = $pdo->prepare("SELECT COALESCE(SUM(monto), 0) as total FROM movimientos WHERE semana_id = ? AND tipo = 'INGRESO'");
    $ingresos_semana->execute([$semana['id']]);
    $ingresos = $ingresos_semana->fetch()['total'];
    
    $gastos_semana_query = $pdo->prepare("SELECT COALESCE(SUM(monto), 0) as total FROM gastos_semana WHERE semana_id = ?");
    $gastos_semana_query->execute([$semana['id']]);
    $gastos = $gastos_semana_query->fetch()['total'];
    
    $gastos_detalle = $pdo->prepare("SELECT * FROM gastos_semana WHERE semana_id = ? ORDER BY fecha_registro DESC");
    $gastos_detalle->execute([$semana['id']]);
    $detalle_gastos = $gastos_detalle->fetchAll();
    
    $resumen_semanas[] = [
        'semana' => $semana,
        'ingresos' => $ingresos,
        'gastos' => $gastos,
        'saldo' => $ingresos - $gastos,
        'detalle_gastos' => $detalle_gastos
    ];
}

// Estadísticas generales - Saldo Neto Total (Ingresos - Gastos)
$totalIngresos = $pdo->query("SELECT COALESCE(SUM(monto), 0) as total FROM movimientos WHERE tipo = 'INGRESO'")->fetch()['total'];
$totalGastos = $pdo->query("SELECT COALESCE(SUM(monto), 0) as total FROM gastos_semana")->fetch()['total'];
$saldoNetoTotal = $totalIngresos - $totalGastos;

// Obtener últimos movimientos
$ultimos_movimientos = $pdo->query("
    SELECT m.*, e.nombre as equipo_nombre, s.nombre as semana_nombre 
    FROM movimientos m 
    JOIN equipos e ON m.equipo_id = e.id 
    JOIN semanas s ON m.semana_id = s.id 
    ORDER BY m.fecha_creacion DESC 
    LIMIT 10
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión - Campeonato de Fútbol</title>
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
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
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

        .nav-menu {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .nav-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            justify-content: center;
        }

        .nav-btn {
            background: linear-gradient(45deg, #4CAF50, #45a049);
            color: white;
            padding: 15px 25px;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
            border: none;
            cursor: pointer;
        }

        .nav-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.4);
        }

        .nav-btn.secondary {
            background: linear-gradient(45deg, #2196F3, #1976D2);
            box-shadow: 0 4px 15px rgba(33, 150, 243, 0.3);
        }

        .nav-btn.secondary:hover {
            box-shadow: 0 8px 25px rgba(33, 150, 243, 0.4);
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
            font-size: 3rem;
            font-weight: 700;
            color: #2c3e50;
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

        .recent-movements {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 1.5rem;
            color: #2c3e50;
            margin-bottom: 20px;
            text-align: center;
        }

        .gastos-section {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .gasto-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 10px;
            margin: 5px 0;
            border-radius: 4px;
            border-left: 4px solid #ffc107;
        }
        .gasto-form {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        .gasto-form input {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .gasto-form button {
            background: #ffc107;
            color: #212529;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        .delete-gasto {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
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

        .movements-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .movements-table th,
        .movements-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }

        .movements-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }

        .movements-table tr:hover {
            background: #f8f9fa;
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

        .no-data {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 30px;
        }

        .alert {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            color: #856404;
        }

        /* Estilos para el filtro de semanas */
        .filter-section {
            margin-bottom: 30px;
        }

        .filter-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border-left: 5px solid #3498db;
        }

        .filter-title {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.3rem;
            text-align: center;
        }

        .filter-controls {
            display: flex;
            flex-direction: column;
            gap: 15px;
            align-items: center;
        }

        .filter-controls label {
            font-weight: 600;
            color: #2c3e50;
            font-size: 1.1rem;
        }

        .semana-select {
            padding: 12px 20px;
            border: 2px solid #bdc3c7;
            border-radius: 10px;
            font-size: 1rem;
            background: white;
            color: #2c3e50;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 400px;
            max-width: 100%;
        }

        .semana-select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 10px rgba(52, 152, 219, 0.2);
        }

        .semana-select:hover {
            border-color: #3498db;
        }

        .current-filter {
            background: #e3f2fd;
            color: #1976d2;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            border: 2px solid #bbdefb;
        }

        /* Estilos para gastos por semana */
        .gastos-por-semana {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .semanas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .semana-card {
            background: #ffffff;
            border: 2px solid #ecf0f1;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .semana-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .semana-header h3 {
            color: #2c3e50;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .badge-activa {
            background: #ffd700;
            color: #333;
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .fecha-semana {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .resumen-financiero {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            padding: 5px 0;
        }

        .stat-item .label {
            font-weight: 600;
            color: #2c3e50;
        }

        .stat-item .valor {
            font-weight: bold;
            font-size: 1.1rem;
        }

        .stat-item.ingresos .valor {
            color: #27ae60;
        }

        .stat-item.gastos .valor {
            color: #e74c3c;
        }

        .stat-item.saldo.positivo .valor {
            color: #27ae60;
        }

        .stat-item.saldo.negativo .valor {
            color: #e74c3c;
        }

        .gastos-detalle h4 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 1rem;
        }

        .gastos-lista {
            max-height: 200px;
            overflow-y: auto;
        }

        .gasto-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff3cd;
            padding: 8px 12px;
            margin-bottom: 5px;
            border-radius: 6px;
            border-left: 4px solid #ffc107;
        }

        .gasto-item .concepto {
            flex: 1;
            margin-right: 10px;
        }

        .gasto-item .monto {
            font-weight: bold;
            color: #856404;
        }

        .no-gastos {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
        }

        /* Estilos para gastos por semana */
        .gastos-por-semana {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .semanas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .semana-card {
            background: #ffffff;
            border: 2px solid #ecf0f1;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .semana-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .semana-header h3 {
            color: #2c3e50;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .badge-activa {
            background: #ffd700;
            color: #333;
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .fecha-semana {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .resumen-financiero {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            padding: 5px 0;
        }

        .stat-item .label {
            font-weight: 600;
            color: #2c3e50;
        }

        .stat-item .valor {
            font-weight: bold;
            font-size: 1.1rem;
        }

        .stat-item.ingresos .valor {
            color: #27ae60;
        }

        .stat-item.gastos .valor {
            color: #e74c3c;
        }

        .stat-item.saldo.positivo .valor {
            color: #27ae60;
        }

        .stat-item.saldo.negativo .valor {
            color: #e74c3c;
        }

        .gastos-detalle h4 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 1rem;
        }

        .gastos-lista {
            max-height: 200px;
            overflow-y: auto;
        }

        .gasto-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff3cd;
            padding: 8px 12px;
            margin-bottom: 5px;
            border-radius: 6px;
            border-left: 4px solid #ffc107;
        }

        .gasto-item .concepto {
            flex: 1;
            margin-right: 10px;
        }

        .gasto-item .monto {
            font-weight: bold;
            color: #856404;
        }

        .no-gastos {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 15px;
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .nav-buttons {
                flex-direction: column;
            }

            .nav-btn {
                text-align: center;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .movements-table {
                font-size: 0.9rem;
            }

            .movements-table th,
            .movements-table td {
                padding: 8px;
            }

            /* Estilos responsivos para el filtro */
            .semana-select {
                min-width: 100%;
                font-size: 0.9rem;
            }

            .filter-controls {
                text-align: center;
            }

            .current-filter {
                font-size: 0.9rem;
                text-align: center;
            }

            /* Estilos responsivos para gastos por semana */
            .semanas-grid {
                grid-template-columns: 1fr;
            }

            .semana-card {
                padding: 15px;
            }

            .semana-header h3 {
                font-size: 1.1rem;
            }

            .stat-item .valor {
                font-size: 1rem;
            }

            .gasto-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }

            .gasto-item .concepto {
                margin-right: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>⚽ Gestión de Campeonato</h1>
            <p>Sistema completo para administrar equipos, semanas y movimientos financieros</p>
        </div>

        <!-- Navigation Menu -->
        <div class="nav-menu">
            <div class="nav-buttons">
                <a href="equipos.php" class="nav-btn">👥 Equipos</a>
                <a href="semanas.php" class="nav-btn">📅 Semanas</a>
                <a href="movimientos.php" class="nav-btn">💰 Movimientos</a>
                <a href="deudas.php" class="nav-btn secondary">💳 Control Deudas</a>
                <a href="resumen.php" class="nav-btn secondary">📊 Resumen</a>
                <a href="historial.php" class="nav-btn secondary">📋 Historial</a>
                <a href="detalle_semanal.php" class="nav-btn" style="background: linear-gradient(45deg, #9C27B0, #7B1FA2);">📊 Detalle Semanal</a>
                <button onclick="toggleGastosPorSemana()" class="nav-btn" style="background: linear-gradient(45deg, #FF9800, #F57C00); border: none; cursor: pointer;">🧾 Gastos por Semana</button>
            </div>
        </div>

        <!-- Información sobre gestión de gastos -->
        <div style="background: #e7f3ff; border: 1px solid #b3d7ff; border-radius: 8px; padding: 15px; margin: 20px 0; text-align: center;">
            <h4 style="margin-top: 0; color: #0056b3;">📝 Gestión de Gastos</h4>
            <p style="margin-bottom: 10px;">Los gastos se gestionan desde la sección de <strong>Movimientos</strong>.</p>
            <a href="movimientos.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; font-weight: bold;">💰 Ir a Movimientos + Gastos</a>
        </div>

        <!-- Filtro por Semana -->
        <div class="filter-section">
            <div class="filter-card">
                <h3 class="filter-title">📊 Filtrar Dashboard por Semana</h3>
                <div class="filter-controls">
                    <label for="semanaFiltro">Seleccionar Semana:</label>
                    <select id="semanaFiltro" onchange="filtrarPorSemana()" class="semana-select">
                        <option value="">-- Todas las semanas --</option>
                        <?php foreach ($todas_semanas as $semana): ?>
                            <option value="<?php echo $semana['id']; ?>" 
                                    <?php echo ($semanaFiltro && $semanaFiltro == $semana['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($semana['nombre']); ?> 
                                (<?php echo date('d/m/Y', strtotime($semana['fecha_inicio'])); ?> - 
                                 <?php echo date('d/m/Y', strtotime($semana['fecha_fin'])); ?>)
                                <?php if ($semana['activa']): ?> ⭐ Activa<?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="current-filter">
                        <?php if ($semanaFiltro): ?>
                            📅 Mostrando: <strong><?php echo htmlspecialchars($semanaParaMostrar['nombre']); ?></strong>
                        <?php else: ?>
                            📅 Mostrando: <strong>Semana Activa</strong>
                            <?php if ($semanaActiva): ?>
                                (<?php echo htmlspecialchars($semanaActiva['nombre']); ?>)
                            <?php endif; ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Alerta si no hay semana activa -->
        <?php if (!$semanaActiva): ?>
        <div class="alert">
            <strong>⚠️ Atención:</strong> No hay ninguna semana activa. Ve a la sección de Semanas para activar una.
        </div>
        <?php endif; ?>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalEquipos; ?></div>
                <div class="stat-label">Equipos Registrados</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalSemanas; ?></div>
                <div class="stat-label">Semanas del Campeonato</div>
            </div>

            <?php if ($semanaParaMostrar): ?>
            <div class="stat-card income">
                <div class="stat-number">$<?php echo formatMoney($ingresosSemana); ?></div>
                <div class="stat-label">💰 Ingresos - <?php echo htmlspecialchars($semanaParaMostrar['nombre']); ?></div>
            </div>

            <div class="stat-card debt">
                <div class="stat-number">$<?php echo formatMoney($deudasSemana); ?></div>
                <div class="stat-label">📋 Deudas - <?php echo htmlspecialchars($semanaParaMostrar['nombre']); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-number" style="color: #dc3545;">$<?php echo formatMoney($gastosSemana); ?></div>
                <div class="stat-label">🧾 Gastos - <?php echo htmlspecialchars($semanaParaMostrar['nombre']); ?></div>
            </div>

            <div class="stat-card balance">
                <div class="stat-number" style="color: <?php echo $saldoNeto >= 0 ? '#28a745' : '#dc3545'; ?>;">$<?php echo formatMoney($saldoNeto); ?></div>
                <div class="stat-label">💰 Saldo Neto (Ingresos - Gastos)</div>
            </div>
            <?php else: ?>
            <div class="stat-card">
                <div class="stat-number">-</div>
                <div class="stat-label">⚠️ Selecciona una semana para ver datos</div>
            </div>
            <?php endif; ?>
            
            <div class="stat-card <?php echo ($saldoNetoTotal >= 0) ? 'income' : 'debt'; ?>">
                <div class="stat-number" style="color: <?php echo $saldoNetoTotal >= 0 ? '#28a745' : '#dc3545'; ?>;">$<?php echo formatMoney($saldoNetoTotal); ?></div>
                <div class="stat-label">
                    💰 Saldo Neto Total (Ingresos - Gastos)
                </div>
            </div>
        </div>

        <!-- Resumen por Semanas -->
        <div class="gastos-por-semana" id="gastosPorSemana" style="display: none;">
            <h2 class="section-title">🧾 Resumen de Ingresos y Gastos por Semana</h2>
            
            <?php if (count($resumen_semanas) > 0): ?>
            <div class="semanas-grid">
                <?php foreach ($resumen_semanas as $resumen): ?>
                <div class="semana-card">
                    <div class="semana-header">
                        <h3><?php echo htmlspecialchars($resumen['semana']['nombre']); ?>
                            <?php if ($resumen['semana']['activa']): ?> <span class="badge-activa">⭐ Activa</span><?php endif; ?>
                        </h3>
                        <p class="fecha-semana">
                            <?php echo date('d/m/Y', strtotime($resumen['semana']['fecha_inicio'])); ?> - 
                            <?php echo date('d/m/Y', strtotime($resumen['semana']['fecha_fin'])); ?>
                        </p>
                    </div>
                    
                    <div class="resumen-financiero">
                        <div class="stat-item ingresos">
                            <span class="label">💰 Ingresos:</span>
                            <span class="valor">$<?php echo formatMoney($resumen['ingresos']); ?></span>
                        </div>
                        <div class="stat-item gastos">
                            <span class="label">🧾 Gastos:</span>
                            <span class="valor">$<?php echo formatMoney($resumen['gastos']); ?></span>
                        </div>
                        <div class="stat-item saldo <?php echo $resumen['saldo'] >= 0 ? 'positivo' : 'negativo'; ?>">
                            <span class="label">💹 Saldo Neto:</span>
                            <span class="valor">$<?php echo formatMoney($resumen['saldo']); ?></span>
                        </div>
                    </div>
                    
                    <?php if (count($resumen['detalle_gastos']) > 0): ?>
                    <div class="gastos-detalle">
                        <h4>Detalle de Gastos:</h4>
                        <div class="gastos-lista">
                            <?php foreach ($resumen['detalle_gastos'] as $gasto): ?>
                            <div class="gasto-item">
                                <span class="concepto"><?php echo htmlspecialchars($gasto['concepto']); ?></span>
                                <span class="monto">$<?php echo formatMoney($gasto['monto']); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="no-gastos">
                        <p>No hay gastos registrados para esta semana</p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-data">
                No hay semanas registradas aún.
            </div>
            <?php endif; ?>
        </div>

        <!-- Resumen por Semanas -->
        <div class="gastos-por-semana" id="gastosPorSemana" style="display: none;">
            <h2 class="section-title">🧾 Resumen de Ingresos y Gastos por Semana</h2>
            
            <?php if (count($resumen_semanas) > 0): ?>
            <div class="semanas-grid">
                <?php foreach ($resumen_semanas as $resumen): ?>
                <div class="semana-card">
                    <div class="semana-header">
                        <h3><?php echo htmlspecialchars($resumen['semana']['nombre']); ?>
                            <?php if ($resumen['semana']['activa']): ?> <span class="badge-activa">⭐ Activa</span><?php endif; ?>
                        </h3>
                        <p class="fecha-semana">
                            <?php echo date('d/m/Y', strtotime($resumen['semana']['fecha_inicio'])); ?> - 
                            <?php echo date('d/m/Y', strtotime($resumen['semana']['fecha_fin'])); ?>
                        </p>
                    </div>
                    
                    <div class="resumen-financiero">
                        <div class="stat-item ingresos">
                            <span class="label">💰 Ingresos:</span>
                            <span class="valor">$<?php echo formatMoney($resumen['ingresos']); ?></span>
                        </div>
                        <div class="stat-item gastos">
                            <span class="label">🧾 Gastos:</span>
                            <span class="valor">$<?php echo formatMoney($resumen['gastos']); ?></span>
                        </div>
                        <div class="stat-item saldo <?php echo $resumen['saldo'] >= 0 ? 'positivo' : 'negativo'; ?>">
                            <span class="label">💹 Saldo Neto:</span>
                            <span class="valor">$<?php echo formatMoney($resumen['saldo']); ?></span>
                        </div>
                    </div>
                    
                    <?php if (count($resumen['detalle_gastos']) > 0): ?>
                    <div class="gastos-detalle">
                        <h4>Detalle de Gastos:</h4>
                        <div class="gastos-lista">
                            <?php foreach ($resumen['detalle_gastos'] as $gasto): ?>
                            <div class="gasto-item">
                                <span class="concepto"><?php echo htmlspecialchars($gasto['concepto']); ?></span>
                                <span class="monto">$<?php echo formatMoney($gasto['monto']); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="no-gastos">
                        <p>No hay gastos registrados para esta semana</p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-data">
                No hay semanas registradas aún.
            </div>
            <?php endif; ?>
        </div>

        <!-- Recent Movements -->
        <div class="recent-movements">
            <h2 class="section-title">📈 Últimos Movimientos</h2>
            
            <?php if (count($ultimos_movimientos) > 0): ?>
            <table class="movements-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Semana</th>
                        <th>Equipo</th>
                        <th>Tipo</th>
                        <th>Concepto</th>
                        <th>Monto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ultimos_movimientos as $movimiento): ?>
                    <tr>
                        <td><?php echo date('d/m/Y H:i', strtotime($movimiento['fecha_creacion'])); ?></td>
                        <td><?php echo htmlspecialchars($movimiento['semana_nombre']); ?></td>
                        <td><?php echo htmlspecialchars($movimiento['equipo_nombre']); ?></td>
                        <td>
                            <span class="badge badge-<?php echo strtolower($movimiento['tipo']); ?>">
                                <?php echo $movimiento['tipo']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($movimiento['concepto']); ?></td>
                        <td>$<?php echo formatMoney($movimiento['monto']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data">
                No hay movimientos registrados aún.
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Filtrar dashboard por semana
        function filtrarPorSemana() {
            const semanaId = document.getElementById('semanaFiltro').value;
            const url = new URL(window.location);
            
            if (semanaId) {
                url.searchParams.set('semana_filtro', semanaId);
            } else {
                url.searchParams.delete('semana_filtro');
            }
            
            window.location.href = url.toString();
        }
    </script>

    <script>
        // Función para mostrar notificaciones
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${type === 'success' ? '#4CAF50' : '#f44336'};
                color: white;
                padding: 15px 20px;
                border-radius: 5px;
                z-index: 1000;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            `;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Animación de entrada para las cards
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

        // Filtrar dashboard por semana
        function filtrarPorSemana() {
            const semanaId = document.getElementById('semanaFiltro').value;
            const url = new URL(window.location);
            
            if (semanaId) {
                url.searchParams.set('semana_filtro', semanaId);
            } else {
                url.searchParams.delete('semana_filtro');
            }
            
            window.location.href = url.toString();
        }

        // Mostrar/ocultar gastos por semana
        function toggleGastosPorSemana() {
            const gastosPorSemana = document.getElementById('gastosPorSemana');
            const recentMovements = document.querySelector('.recent-movements');
            
            if (gastosPorSemana.style.display === 'none' || gastosPorSemana.style.display === '') {
                gastosPorSemana.style.display = 'block';
                recentMovements.style.display = 'none';
                
                // Animar la entrada
                gastosPorSemana.style.opacity = '0';
                gastosPorSemana.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    gastosPorSemana.style.transition = 'all 0.5s ease';
                    gastosPorSemana.style.opacity = '1';
                    gastosPorSemana.style.transform = 'translateY(0)';
                }, 50);
            } else {
                gastosPorSemana.style.display = 'none';
                recentMovements.style.display = 'block';
            }
        }
    </script>
</body>
</html>