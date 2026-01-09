<?php
require_once 'db.php';

$message = '';
$error = '';
$equipoSeleccionado = '';
$semanaSeleccionada = '';
$editandoMovimiento = null;

// Función para obtener equipos disponibles según la semana y tipo de movimiento seleccionados
// Ya no necesitamos función de equipos dinámicos

// Obtener semanas y equipos
$semanas = $pdo->query("SELECT * FROM semanas ORDER BY numero_semana ASC")->fetchAll();
$equipos = $pdo->query("SELECT * FROM equipos ORDER BY categoria, nombre ASC")->fetchAll();
$semanaActiva = getActiveSemana($pdo);

// Manejar eliminación de movimiento
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM movimientos WHERE id = ?");
        $result = $stmt->execute([$_GET['eliminar']]);
        
        if ($result) {
            $message = "✅ Movimiento eliminado correctamente";
        } else {
            $error = "❌ Error al eliminar el movimiento";
        }
    } catch(Exception $e) {
        $error = "❌ Error: " . $e->getMessage();
    }
    
    // Redireccionar para limpiar la URL
    $currentUrl = $_SERVER['PHP_SELF'];
    if (isset($_GET['semana_filtro'])) {
        $currentUrl .= '?semana_filtro=' . $_GET['semana_filtro'];
    }
    header("Location: $currentUrl");
    exit;
}

// Manejar edición de movimiento
if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
    try {
        $stmt = $pdo->prepare("
            SELECT m.*, s.nombre as semana_nombre, e.nombre as equipo_nombre 
            FROM movimientos m 
            JOIN semanas s ON m.semana_id = s.id 
            JOIN equipos e ON m.equipo_id = e.id 
            WHERE m.id = ?
        ");
        $stmt->execute([$_GET['editar']]);
        $editandoMovimiento = $stmt->fetch();
        
        if ($editandoMovimiento) {
            // Precargar datos en el formulario
            $equipoSeleccionado = $editandoMovimiento['equipo_id'];
            $semanaSeleccionada = $editandoMovimiento['semana_id'];
        }
    } catch(Exception $e) {
        $error = "❌ Error al cargar movimiento: " . $e->getMessage();
    }
}

// Procesar formulario
if ($_POST && isset($_POST['submit'])) {
    $semana_id = $_POST['semana_id'];
    $equipo_id = $_POST['equipo_id'];
    $tipo = $_POST['tipo'];
    $concepto = trim($_POST['concepto']);
    $movimiento_id = $_POST['movimiento_id'] ?? null; // Para edición
    
    // Limpiar y validar monto
    $monto_original = $_POST['monto'];
    $monto_limpio = str_replace(['$', ' ', ','], '', $monto_original); // Remover $ y espacios
    $monto = (float)$monto_limpio;
    
    // Guardar selecciones para mantener el formulario
    $equipoSeleccionado = $equipo_id;
    $semanaSeleccionada = $semana_id;
    
    // Validaciones
    if (empty($semana_id) || empty($equipo_id) || empty($tipo) || empty($concepto)) {
        $error = "❌ Todos los campos son obligatorios";
    } elseif ($monto < 0.01) {
        $error = "❌ El monto debe ser al menos $0.01. Valor ingresado: '$monto_original' → $" . number_format($monto, 2);
    } elseif (strlen($concepto) < 3) {
        $error = "❌ El concepto debe tener al menos 3 caracteres";
    } else {
        try {
            // Manejar imagen si se sube
            $imagen = null;
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == UPLOAD_ERR_OK) {
                $imagen = uploadImage($_FILES['imagen']);
            }
            
            if ($movimiento_id) {
                // Actualizar movimiento existente
                if ($imagen) {
                    $stmt = $pdo->prepare("UPDATE movimientos SET semana_id=?, equipo_id=?, tipo=?, concepto=?, monto=?, imagen=? WHERE id=?");
                    $result = $stmt->execute([$semana_id, $equipo_id, $tipo, $concepto, $monto, $imagen, $movimiento_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE movimientos SET semana_id=?, equipo_id=?, tipo=?, concepto=?, monto=? WHERE id=?");
                    $result = $stmt->execute([$semana_id, $equipo_id, $tipo, $concepto, $monto, $movimiento_id]);
                }
                
                if ($result) {
                    $equipo_nombre = getEquipoNombre($pdo, $equipo_id);
                    $semana_nombre = getSemanaNumero($pdo, $semana_id);
                    $message = "✅ Movimiento actualizado: {$equipo_nombre} - {$tipo} de $" . number_format($monto, 2) . " en {$semana_nombre}";
                    
                    // Limpiar formulario después del éxito
                    $equipoSeleccionado = '';
                    $semanaSeleccionada = '';
                    $editandoMovimiento = null;
                } else {
                    $error = "❌ Error al actualizar en la base de datos";
                }
            } else {
                // Insertar nuevo movimiento
                $stmt = $pdo->prepare("INSERT INTO movimientos (semana_id, equipo_id, tipo, concepto, monto, imagen) VALUES (?, ?, ?, ?, ?, ?)");
                $result = $stmt->execute([$semana_id, $equipo_id, $tipo, $concepto, $monto, $imagen]);
                
                if ($result) {
                    $equipo_nombre = getEquipoNombre($pdo, $equipo_id);
                    $semana_nombre = getSemanaNumero($pdo, $semana_id);
                    $message = "✅ Movimiento registrado: {$equipo_nombre} - {$tipo} de $" . number_format($monto, 2) . " en {$semana_nombre}";
                    
                    // Limpiar formulario después del éxito
                    $equipoSeleccionado = '';
                    $semanaSeleccionada = '';
                } else {
                    $error = "❌ Error al guardar en la base de datos";
                }
            }
            
        } catch(Exception $e) {
            $error = "❌ Error: " . $e->getMessage();
        }
    }
}

// Obtener semana para filtrar basada en el formulario o URL
$semanaFiltro = '';
if ($semanaSeleccionada) {
    // Si hay una semana seleccionada en el formulario (POST), usar esa
    $semanaFiltro = $semanaSeleccionada;
} elseif (isset($_GET['semana_filtro'])) {
    // Si viene por URL (GET), usar esa y sincronizar con formulario
    $semanaFiltro = $_GET['semana_filtro'];
    $semanaSeleccionada = $semanaFiltro; // Sincronizar para que aparezca seleccionada en el formulario
} elseif ($semanaActiva) {
    // Por defecto mostrar semana activa
    $semanaFiltro = $semanaActiva['id'];
    $semanaSeleccionada = $semanaFiltro;
}

// Obtener movimientos filtrados por semana
if ($semanaFiltro) {
    $movimientosRecientes = $pdo->prepare("
        SELECT m.*, e.nombre as equipo_nombre, s.nombre as semana_nombre, s.numero_semana
        FROM movimientos m 
        JOIN equipos e ON m.equipo_id = e.id 
        JOIN semanas s ON m.semana_id = s.id 
        WHERE m.semana_id = ?
        ORDER BY m.tipo DESC, m.fecha_creacion DESC
    ");
    $movimientosRecientes->execute([$semanaFiltro]);
    $movimientosRecientes = $movimientosRecientes->fetchAll();
    
    // Obtener totales de la semana seleccionada
    $totalesSemana = $pdo->prepare("
        SELECT 
            s.nombre as semana_nombre,
            SUM(CASE WHEN m.tipo = 'INGRESO' THEN m.monto ELSE 0 END) as total_ingresos,
            SUM(CASE WHEN m.tipo = 'DEUDA' THEN m.monto ELSE 0 END) as total_deudas,
            COUNT(*) as total_movimientos
        FROM movimientos m 
        JOIN semanas s ON m.semana_id = s.id 
        WHERE m.semana_id = ?
        GROUP BY m.semana_id
    ");
    $totalesSemana->execute([$semanaFiltro]);
    $totalesSemana = $totalesSemana->fetch();
} else {
    // Sin filtro - mostrar los 20 más recientes
    $movimientosRecientes = $pdo->query("
        SELECT m.*, e.nombre as equipo_nombre, s.nombre as semana_nombre, s.numero_semana
        FROM movimientos m 
        JOIN equipos e ON m.equipo_id = e.id 
        JOIN semanas s ON m.semana_id = s.id 
        ORDER BY m.fecha_creacion DESC 
        LIMIT 20
    ")->fetchAll();
    
    $totalesSemana = null;
}

// Funciones auxiliares
function getEquipoNombre($pdo, $id) {
    $stmt = $pdo->prepare("SELECT nombre FROM equipos WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch()['nombre'] ?? 'Desconocido';
}

function getSemanaNumero($pdo, $id) {
    $stmt = $pdo->prepare("SELECT nombre FROM semanas WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch()['nombre'] ?? 'Desconocida';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Movimientos Financieros - Campeonato</title>
    <!-- Evitar caché -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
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
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .header h1 {
            color: #2c3e50;
            font-size: 2.2rem;
            margin-bottom: 10px;
        }

        .nav-links {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .back-btn {
            display: inline-block;
            background: linear-gradient(45deg, #3498db, #2980b9);
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
        }

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        /* Estilos simplificados */

        .tipo-buttons {
            display: flex;
            gap: 10px;
        }

        .tipo-btn {
            flex: 1;
            padding: 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            background: white;
            cursor: pointer;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .tipo-btn.active {
            border-color: #3498db;
            background: #3498db;
            color: white;
        }

        .tipo-btn:hover {
            border-color: #3498db;
        }

        .btn-primary {
            background: linear-gradient(45deg, #27ae60, #2ecc71);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 204, 113, 0.3);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .movements-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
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

        .money-positive {
            color: #27ae60;
            font-weight: 600;
        }

        .money-negative {
            color: #e74c3c;
            font-weight: 600;
        }

        .quick-amounts {
            display: flex;
            gap: 10px;
            margin-top: 8px;
            flex-wrap: wrap;
        }

        .quick-amount {
            background: #007cba;
            color: white;
            padding: 8px 15px;
            margin: 3px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }

        .quick-amount:hover {
            background: #005a8b;
        }

        .action-btn {
            display: inline-block;
            padding: 6px 10px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            margin: 1px;
        }

        .action-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .btn-edit {
            background: #28a745;
            color: white;
        }

        .btn-edit:hover {
            background: #218838;
            color: white;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
            color: white;
        }

        .input-status {
            margin-top: 8px;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s ease;
            min-height: 20px;
        }

        .input-status.valid {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .input-status.invalid {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .input-status.neutral {
            background: #e2e3e5;
            color: #6c757d;
            border: 1px solid #d6d8db;
        }

        .form-tips {
            background: #e8f5e8;
            border: 1px solid #4CAF50;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
        }

        .form-tips h4 {
            color: #2e7d32;
            margin-bottom: 10px;
        }

        .form-tips ul {
            margin-left: 20px;
            color: #388e3c;
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .tipo-buttons {
                flex-direction: column;
            }
            
            .quick-amounts {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav-links">
            <a href="index.php" class="back-btn">← Volver al Dashboard</a>
            <a href="detalle_semanal.php" class="back-btn" style="background: linear-gradient(45deg, #9C27B0, #7B1FA2);">📊 Ver Detalle Semanal</a>
        </div>
        
        <div class="header">
            <h1>💰 Registro de Movimientos</h1>
            <p>Ingresa pagos recibidos o deudas generadas</p>
        </div>

        <!-- Alertas -->
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (!$semanaActiva): ?>
            <div class="alert alert-warning">
                <strong>⚠️ Atención:</strong> No hay semana activa. Ve a <a href="semanas.php">Semanas</a> para activar una.
            </div>
        <?php endif; ?>

        <!-- Formulario -->
        <div class="form-container">
            <h2 style="color: #2c3e50; margin-bottom: 25px;">
                <?php if ($editandoMovimiento): ?>
                    ✏️ Editar Movimiento
                    <small style="display: block; font-size: 14px; color: #6c757d; font-weight: normal; margin-top: 5px;">
                        ID: #<?php echo $editandoMovimiento['id']; ?> - <?php echo htmlspecialchars($editandoMovimiento['equipo_nombre']); ?>
                    </small>
                <?php else: ?>
                    📝 Nuevo Movimiento
                <?php endif; ?>
            </h2>
            
            <form method="POST" enctype="multipart/form-data">
                <?php if ($editandoMovimiento): ?>
                    <input type="hidden" name="movimiento_id" value="<?php echo $editandoMovimiento['id']; ?>">
                <?php endif; ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="semana_id">Semana *</label>
                        <select name="semana_id" id="semana_id" class="form-control" required>
                            <option value="">Seleccionar semana...</option>
                            <?php foreach ($semanas as $semana): ?>
                                <option value="<?php echo $semana['id']; ?>" 
                                        <?php echo ($semanaSeleccionada == $semana['id']) ? 'selected' : 
                                                  ((!$semanaSeleccionada && $semanaActiva && $semanaActiva['id'] == $semana['id']) ? 'selected' : ''); ?>>
                                    <?php echo htmlspecialchars($semana['nombre']); ?>
                                    <?php echo ($semanaActiva && $semanaActiva['id'] == $semana['id']) ? ' (ACTIVA)' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="equipo_id">Equipo *</label>
                        <select name="equipo_id" id="equipo_id" class="form-control" required>
                            <option value="">Seleccionar equipo...</option>
                            <?php 
                            $categoriaActual = '';
                            foreach ($equipos as $equipo): 
                                if ($categoriaActual !== $equipo['categoria']) {
                                    if ($categoriaActual !== '') echo '</optgroup>';
                                    $categoriaActual = $equipo['categoria'];
                                    $categoriaNombre = str_replace('_', ' ', ucwords($categoriaActual));
                                    echo '<optgroup label="' . htmlspecialchars($categoriaNombre) . '">';
                                }
                            ?>
                                <option value="<?php echo $equipo['id']; ?>" 
                                        <?php echo ($equipoSeleccionado == $equipo['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($equipo['nombre']); ?>
                                </option>
                            <?php 
                            endforeach; 
                            if ($categoriaActual !== '') echo '</optgroup>';
                            ?>
                        </select>
                        <small id="equipos-info" style="color: #6c757d; font-size: 12px; margin-top: 5px; display: block;"></small>
                    </div>
                </div>

                <div class="form-group">
                    <label>Tipo de Movimiento *</label>
                    <div class="tipo-buttons">
                        <label class="tipo-btn <?php echo ($editandoMovimiento && $editandoMovimiento['tipo'] == 'INGRESO') ? 'active' : ''; ?>" onclick="selectTipo('INGRESO')">
                            <input type="radio" name="tipo" value="INGRESO" id="tipo_ingreso" style="display: none;" 
                                   <?php echo ($editandoMovimiento && $editandoMovimiento['tipo'] == 'INGRESO') ? 'checked' : ''; ?> required>
                            💰 INGRESO<br><small>Dinero recibido</small>
                        </label>
                        <label class="tipo-btn <?php echo ($editandoMovimiento && $editandoMovimiento['tipo'] == 'DEUDA') ? 'active' : ''; ?>" onclick="selectTipo('DEUDA')">
                            <input type="radio" name="tipo" value="DEUDA" id="tipo_deuda" style="display: none;" 
                                   <?php echo ($editandoMovimiento && $editandoMovimiento['tipo'] == 'DEUDA') ? 'checked' : ''; ?> required>
                            📋 DEUDA<br><small>Dinero que se debe</small>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="concepto">Concepto *</label>
                    <input type="text" 
                           name="concepto" 
                           id="concepto" 
                           class="form-control" 
                           placeholder="Ej: Arbitraje jornada 5, Tarjeta amarilla, Pago semanal..."
                           value="<?php echo $editandoMovimiento ? htmlspecialchars($editandoMovimiento['concepto']) : ''; ?>"
                           required 
                           maxlength="255">
                </div>

                <div class="form-group">
                    <label for="monto">Monto (USD) *</label>
                    <input type="text" 
                           name="monto" 
                           id="monto" 
                           class="form-control" 
                           placeholder="Escribe aquí: 0.50"
                           value="<?php echo $editandoMovimiento ? number_format($editandoMovimiento['monto'], 2, '.', '') : ''; ?>"
                           style="font-size: 18px; padding: 15px; border: 2px solid #ccc;"
                           required>
                    <div class="quick-amounts">
                        <button type="button" onclick="document.getElementById('monto').value='0.25'">$0.25</button>
                        <button type="button" onclick="document.getElementById('monto').value='0.50'">$0.50</button>
                        <button type="button" onclick="document.getElementById('monto').value='1.00'">$1.00</button>
                        <button type="button" onclick="document.getElementById('monto').value='2.50'">$2.50</button>
                        <button type="button" onclick="document.getElementById('monto').value='10.00'">$10.00</button>
                    </div>
                    <small style="color: #666; font-size: 14px;">
                        💡 <strong>Escribe libremente:</strong> 0.50, 1.25, 7.75, 10.00 (usa los botones si no puedes escribir)
                    </small>
                </div>

                <div class="form-group">
                    <label for="imagen">Comprobante (opcional)</label>
                    <input type="file" 
                           name="imagen" 
                           id="imagen" 
                           class="form-control"
                           accept="image/jpeg,image/png,image/jpg">
                    <small style="color: #7f8c8d;">Formatos: JPG, PNG. Máximo 5MB</small>
                </div>

                <div style="display: flex; gap: 15px;">
                    <button type="submit" name="submit" class="btn-primary" style="flex: 1;">
                        <?php if ($editandoMovimiento): ?>
                            ✅ Actualizar Movimiento
                        <?php else: ?>
                            💾 Registrar Movimiento
                        <?php endif; ?>
                    </button>
                    
                    <?php if ($editandoMovimiento): ?>
                        <a href="movimientos.php<?php echo isset($_GET['semana_filtro']) ? '?semana_filtro=' . $_GET['semana_filtro'] : ''; ?>" 
                           style="background: #6c757d; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: 600; text-align: center; flex: 0 0 auto;">
                            ❌ Cancelar
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="form-tips">
                <h4>💡 Consejos</h4>
                <ul>
                    <li><strong>Decimales:</strong> Puedes usar centavos: $0.50, $1.25, etc.</li>
                    <li><strong>Montos comunes:</strong> Tarjeta amarilla $0.50, Roja $1.00, Arbitraje $10.00</li>
                    <li><strong>Concepto:</strong> Sé específico para facilitar el seguimiento</li>
                    <li><strong>Comprobante:</strong> Sube fotos de transferencias o recibos</li>
                </ul>
            </div>
        </div>

        <!-- Sección de Gastos -->
        <div class="form-container" style="margin-top: 30px; background: #fff3cd; border: 2px solid #ffc107;">
            <h3 style="color: #856404; margin-top: 0;">🧾 Gestión de Gastos</h3>
            
            <?php
            // Obtener gastos existentes - SOLO DE LA SEMANA SELECCIONADA PARA MEJOR RENDIMIENTO
            if ($semanaFiltro) {
                $gastos_query = $pdo->prepare("
                    SELECT g.*, s.nombre as semana_nombre 
                    FROM gastos_semana g 
                    JOIN semanas s ON g.semana_id = s.id 
                    WHERE g.semana_id = ?
                    ORDER BY g.fecha_registro DESC
                ");
                $gastos_query->execute([$semanaFiltro]);
            } else {
                // Si no hay semana seleccionada, mostrar últimos 50 gastos
                $gastos_query = $pdo->prepare("
                    SELECT g.*, s.nombre as semana_nombre 
                    FROM gastos_semana g 
                    JOIN semanas s ON g.semana_id = s.id 
                    ORDER BY g.fecha_registro DESC
                    LIMIT 50
                ");
                $gastos_query->execute();
            }
            $gastos = $gastos_query->fetchAll();
            ?>
            
            <!-- Formulario para agregar gasto -->
            <form id="formAgregarGasto" style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; align-items: end;">
                <input type="hidden" name="accion" value="agregar_gasto">
                
                <div style="flex: 1; min-width: 150px;">
                    <label style="font-weight: bold; color: #856404;">Semana:</label>
                    <select name="semana_id" id="semanaGasto" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="">Seleccionar...</option>
                        <?php foreach ($semanas as $semana): ?>
                            <option value="<?php echo $semana['id']; ?>">
                                <?php echo htmlspecialchars($semana['nombre']); ?>
                                <?php echo ($semanaActiva && $semanaActiva['id'] == $semana['id']) ? ' (ACTIVA)' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="flex: 2; min-width: 200px;">
                    <label style="font-weight: bold; color: #856404;">Concepto:</label>
                    <input type="text" name="concepto" id="conceptoGasto" placeholder="ej: Arbitraje, Balones, Refrigerios" required 
                           style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                </div>
                
                <div style="flex: 1; min-width: 120px;">
                    <label style="font-weight: bold; color: #856404;">Monto:</label>
                    <input type="number" name="monto" id="montoGasto" step="0.01" min="0.01" placeholder="0.00" required
                           style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                </div>
                
                <button type="submit" id="btnAgregarGasto" style="background: #ffc107; color: #212529; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; height: fit-content;">
                    🧾 Agregar Gasto
                </button>
            </form>
            
            <!-- Lista de gastos existentes -->
            <?php if (!empty($gastos)): ?>
                <h4 style="color: #856404;">Gastos Registrados:</h4>
                <div style="max-height: 400px; overflow-y: auto;">
                    <?php foreach ($gastos as $gasto): ?>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; background: white; padding: 10px; margin: 5px 0; border-radius: 4px; border-left: 4px solid #ffc107;">
                            <div>
                                <strong><?php echo htmlspecialchars($gasto['concepto']); ?></strong>
                                <small style="display: block; color: #6c757d;">
                                    <?php echo date('d/m/Y H:i', strtotime($gasto['fecha_registro'])); ?>
                                </small>
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span style="font-weight: bold; color: #dc3545;">$<?php echo number_format($gasto['monto'], 2); ?></span>
                                <button type="button" class="btnEliminarGasto" data-gasto-id="<?php echo $gasto['id']; ?>" 
                                        style="background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; font-size: 12px;">❌</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #856404; font-style: italic;">No hay gastos registrados.</p>
            <?php endif; ?>
        </div>

        <!-- Lista de movimientos recientes -->
        <div class="movements-container">
            <div style="margin-bottom: 20px;">
                <h2 style="color: #2c3e50; margin: 0;">
                    📈 Movimientos
                    <?php if ($totalesSemana): ?>
                        - <?php echo htmlspecialchars($totalesSemana['semana_nombre']); ?>
                    <?php elseif ($semanaFiltro): ?>
                        - <?php 
                        $semanaActual = null;
                        foreach ($semanas as $s) {
                            if ($s['id'] == $semanaFiltro) {
                                $semanaActual = $s;
                                break;
                            }
                        }
                        echo $semanaActual ? htmlspecialchars($semanaActual['nombre']) : 'Semana Seleccionada';
                        ?>
                    <?php else: ?>
                        (Selecciona una semana en el formulario para ver movimientos)
                    <?php endif; ?>
                </h2>
                
                <?php if (!$semanaFiltro): ?>
                <p style="color: #6c757d; margin: 10px 0; font-style: italic;">
                    💡 Tip: Selecciona una semana en el formulario de arriba para ver los movimientos de esa semana
                </p>
                <?php endif; ?>
            </div>

            <!-- Resumen de la semana seleccionada -->
            <?php if ($totalesSemana): ?>
            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #007cba;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <strong style="color: #2c3e50;">📊 Resumen <?php echo htmlspecialchars($totalesSemana['semana_nombre']); ?></strong>
                    </div>
                    <div style="display: flex; gap: 20px;">
                        <span style="color: #28a745; font-weight: 600;">
                            💰 Ingresos: $<?php echo formatMoney($totalesSemana['total_ingresos']); ?>
                        </span>
                        <span style="color: #dc3545; font-weight: 600;">
                            📋 Deudas: $<?php echo formatMoney($totalesSemana['total_deudas']); ?>
                        </span>
                        <span style="color: <?php echo ($totalesSemana['total_ingresos'] >= $totalesSemana['total_deudas']) ? '#28a745' : '#dc3545'; ?>; font-weight: 600;">
                            ⚖️ Balance: $<?php echo formatMoney($totalesSemana['total_ingresos'] - $totalesSemana['total_deudas']); ?>
                        </span>
                        <span style="color: #6c757d;">
                            📈 Movimientos: <?php echo $totalesSemana['total_movimientos']; ?>
                        </span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($semanaFiltro && count($movimientosRecientes) > 0): ?>
            <table class="movements-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Semana</th>
                        <th>Equipo</th>
                        <th>Tipo</th>
                        <th>Concepto</th>
                        <th style="text-align: right;">Monto</th>
                        <th style="text-align: center; width: 120px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimientosRecientes as $mov): ?>
                    <tr>
                        <td><?php echo date('d/m/Y H:i', strtotime($mov['fecha_creacion'])); ?></td>
                        <td><?php echo htmlspecialchars($mov['semana_nombre']); ?></td>
                        <td><?php echo htmlspecialchars($mov['equipo_nombre']); ?></td>
                        <td>
                            <span class="badge badge-<?php echo strtolower($mov['tipo']); ?>">
                                <?php echo $mov['tipo']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($mov['concepto']); ?></td>
                        <td style="text-align: right;" class="<?php echo ($mov['tipo'] === 'INGRESO') ? 'money-positive' : 'money-negative'; ?>">
                            $<?php echo formatMoney($mov['monto']); ?>
                        </td>
                        <td style="text-align: center;">
                            <div style="display: flex; gap: 3px; justify-content: center;">
                                <a href="?editar=<?php echo $mov['id']; ?><?php echo isset($_GET['semana_filtro']) ? '&semana_filtro=' . $_GET['semana_filtro'] : ''; ?>" 
                                   class="action-btn btn-edit"
                                   title="Editar movimiento">
                                    ✏️ Editar
                                </a>
                                <a href="?eliminar=<?php echo $mov['id']; ?><?php echo isset($_GET['semana_filtro']) ? '&semana_filtro=' . $_GET['semana_filtro'] : ''; ?>" 
                                   class="action-btn btn-delete"
                                   onclick="return confirm('¿Estás seguro de eliminar este movimiento?\\n\\nEquipo: <?php echo htmlspecialchars($mov['equipo_nombre']); ?>\\nConcepto: <?php echo htmlspecialchars($mov['concepto']); ?>\\nMonto: $<?php echo formatMoney($mov['monto']); ?>')"
                                   title="Eliminar movimiento">
                                    🗑️ Eliminar
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php elseif ($semanaFiltro): ?>
            <div style="text-align: center; color: #7f8c8d; padding: 40px;">
                📭 No hay movimientos registrados para esta semana aún.
                <br><br>
                <small style="color: #6c757d;">
                    Agrega el primer movimiento de esta semana usando el formulario de arriba.
                </small>
            </div>
            <?php else: ?>
            <div style="text-align: center; color: #6c757d; padding: 40px;">
                <div style="background: #f8f9fa; border-radius: 10px; padding: 30px; border: 2px dashed #dee2e6;">
                    <h3 style="color: #495057; margin-bottom: 15px;">👆 Selecciona una semana</h3>
                    <p>Para ver los movimientos, primero selecciona una semana en el campo <strong>"Semana"</strong> del formulario de arriba.</p>
                    <p style="font-size: 14px; margin-top: 15px;">
                        💡 <em>La tabla se actualizará automáticamente cuando selecciones una semana.</em>
                    </p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function selectTipo(tipo) {
            // Desmarcar todos
            document.querySelectorAll('.tipo-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('input[name="tipo"]').forEach(input => input.checked = false);
            
            // Marcar el seleccionado
            event.target.closest('.tipo-btn').classList.add('active');
            document.getElementById('tipo_' + tipo.toLowerCase()).checked = true;
        }

        function setMonto(valor) {
            document.getElementById('monto').value = valor;
            document.getElementById('monto').focus();
        }

        // AJAX para formulario de gastos
        document.getElementById('formAgregarGasto').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const semanaId = document.getElementById('semanaGasto').value;
            const concepto = document.getElementById('conceptoGasto').value.trim();
            const monto = document.getElementById('montoGasto').value.trim();
            
            if (!semanaId || !concepto || !monto || parseFloat(monto) <= 0) {
                alert('❌ Por favor completa todos los campos correctamente');
                return;
            }
            
            const btn = document.getElementById('btnAgregarGasto');
            btn.disabled = true;
            btn.textContent = '⏳ Guardando...';
            
            const formData = new FormData();
            formData.append('accion', 'agregar_gasto');
            formData.append('semana_id', semanaId);
            formData.append('concepto', concepto);
            formData.append('monto', monto);
            
            fetch('api_gastos.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ ' + data.message);
                    // Limpiar formulario
                    document.getElementById('formAgregarGasto').reset();
                    // Recargar la página para mostrar el nuevo gasto
                    location.reload();
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Error al agregar el gasto');
            })
            .finally(() => {
                btn.disabled = false;
                btn.textContent = '🧾 Agregar Gasto';
            });
        });

        // AJAX para eliminar gastos
        document.querySelectorAll('.btnEliminarGasto').forEach(btn => {
            btn.addEventListener('click', function() {
                const gastoId = this.getAttribute('data-gasto-id');
                
                if (!confirm('¿Eliminar este gasto?')) {
                    return;
                }
                
                this.disabled = true;
                this.textContent = '⏳';
                
                const formData = new FormData();
                formData.append('accion', 'eliminar_gasto');
                formData.append('gasto_id', gastoId);
                
                fetch('api_gastos.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Recargar para actualizar la lista
                        location.reload();
                    } else {
                        alert('❌ ' + data.message);
                        this.disabled = false;
                        this.textContent = '❌';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('❌ Error al eliminar el gasto');
                    this.disabled = false;
                    this.textContent = '❌';
                });
            });
        });

        // Función eliminada - ya no se usa

        // Solo filtrar tabla cuando cambia la semana
        if (document.getElementById('semana_id')) {
            document.getElementById('semana_id').addEventListener('change', function() {
                const semanaId = this.value;
                
                // Solo actualizar tabla, no equipos
                const currentUrl = new URL(window.location);
                if (semanaId) {
                    currentUrl.searchParams.set('semana_filtro', semanaId);
                } else {
                    currentUrl.searchParams.delete('semana_filtro');
                }
                window.location.href = currentUrl.toString();
            });
        }

        // Cargar equipos al inicio si estamos editando
        // Ya no necesitamos JavaScript dinámico

        // JavaScript súper simple - solo validación básica
        const formPrincipal = document.querySelector('form:not(#formAgregarGasto)');
        if (formPrincipal) {
            formPrincipal.addEventListener('submit', function(e) {
                const monto = document.getElementById('monto').value.trim();
                const concepto = document.getElementById('concepto').value.trim();
                
                // Validar que no esté vacío
                if (!monto) {
                    e.preventDefault();
                    alert('❌ Debes ingresar un monto');
                    document.getElementById('monto').focus();
                    return false;
                }
                
                // Validar que sea número
                const numero = parseFloat(monto);
                if (isNaN(numero) || numero <= 0) {
                    e.preventDefault();
                    alert('❌ El monto debe ser un número mayor a 0');
                    document.getElementById('monto').focus();
                    return false;
                }
                
                // Validar concepto
                if (concepto.length < 3) {
                    e.preventDefault();
                    alert('❌ El concepto debe tener al menos 3 caracteres');
                    document.getElementById('concepto').focus();
                    return false;
                }
                
                return true;
            });
        }

        // Auto-focus en el primer campo
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('semana_id') && !document.getElementById('semana_id').value) {
                document.getElementById('semana_id').focus();
            }
        });
    </script>
</body>
</html>
