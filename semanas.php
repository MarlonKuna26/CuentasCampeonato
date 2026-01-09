<?php
require_once 'db.php';

$message = '';
$error = '';

// Procesar acciones
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $numero_semana = (int)$_POST['numero_semana'];
                $nombre = trim($_POST['nombre']);
                $fecha_inicio = $_POST['fecha_inicio'] ?: null;
                $fecha_fin = $_POST['fecha_fin'] ?: null;
                
                if (empty($nombre)) {
                    $error = "El nombre de la semana es obligatorio";
                } elseif ($numero_semana <= 0) {
                    $error = "El número de semana debe ser mayor a 0";
                } else {
                    try {
                        // Verificar si ya existe una semana con ese número
                        $check = $pdo->prepare("SELECT COUNT(*) as total FROM semanas WHERE numero_semana = ?");
                        $check->execute([$numero_semana]);
                        
                        if ($check->fetch()['total'] > 0) {
                            $error = "Ya existe una semana con ese número";
                        } else {
                            $stmt = $pdo->prepare("INSERT INTO semanas (numero_semana, nombre, fecha_inicio, fecha_fin) VALUES (?, ?, ?, ?)");
                            $stmt->execute([$numero_semana, $nombre, $fecha_inicio, $fecha_fin]);
                            $message = "Semana agregada correctamente";
                        }
                    } catch(PDOException $e) {
                        $error = "Error al agregar semana: " . $e->getMessage();
                    }
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $numero_semana = (int)$_POST['numero_semana'];
                $nombre = trim($_POST['nombre']);
                $fecha_inicio = $_POST['fecha_inicio'] ?: null;
                $fecha_fin = $_POST['fecha_fin'] ?: null;
                
                if (empty($nombre)) {
                    $error = "El nombre de la semana es obligatorio";
                } elseif ($numero_semana <= 0) {
                    $error = "El número de semana debe ser mayor a 0";
                } else {
                    try {
                        // Verificar si ya existe otra semana con ese número
                        $check = $pdo->prepare("SELECT COUNT(*) as total FROM semanas WHERE numero_semana = ? AND id != ?");
                        $check->execute([$numero_semana, $id]);
                        
                        if ($check->fetch()['total'] > 0) {
                            $error = "Ya existe otra semana con ese número";
                        } else {
                            $stmt = $pdo->prepare("UPDATE semanas SET numero_semana = ?, nombre = ?, fecha_inicio = ?, fecha_fin = ? WHERE id = ?");
                            $stmt->execute([$numero_semana, $nombre, $fecha_inicio, $fecha_fin, $id]);
                            $message = "Semana actualizada correctamente";
                        }
                    } catch(PDOException $e) {
                        $error = "Error al actualizar semana: " . $e->getMessage();
                    }
                }
                break;
                
            case 'delete':
                $id = $_POST['id'];
                try {
                    // Verificar si la semana tiene movimientos
                    $check = $pdo->prepare("SELECT COUNT(*) as total FROM movimientos WHERE semana_id = ?");
                    $check->execute([$id]);
                    
                    if ($check->fetch()['total'] > 0) {
                        $error = "No se puede eliminar la semana porque tiene movimientos registrados";
                    } else {
                        $stmt = $pdo->prepare("DELETE FROM semanas WHERE id = ?");
                        $stmt->execute([$id]);
                        $message = "Semana eliminada correctamente";
                    }
                } catch(PDOException $e) {
                    $error = "Error al eliminar semana: " . $e->getMessage();
                }
                break;
                
            case 'activate':
                $id = $_POST['id'];
                try {
                    // Desactivar todas las semanas
                    $pdo->exec("UPDATE semanas SET activa = 0");
                    
                    // Activar la semana seleccionada
                    $stmt = $pdo->prepare("UPDATE semanas SET activa = 1 WHERE id = ?");
                    $stmt->execute([$id]);
                    $message = "Semana activada correctamente";
                } catch(PDOException $e) {
                    $error = "Error al activar semana: " . $e->getMessage();
                }
                break;
        }
    }
}

// Obtener todas las semanas
$semanas = getAllSemanas($pdo);

// Obtener semana para editar si se especifica
$semanaEditar = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM semanas WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $semanaEditar = $stmt->fetch();
}

// Obtener próximo número de semana
$stmt = $pdo->query("SELECT MAX(numero_semana) as max_num FROM semanas");
$max_numero = $stmt->fetch()['max_num'];
$proximo_numero = ($max_numero ? $max_numero + 1 : 1);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Semanas - Campeonato de Fútbol</title>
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

        .form-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .form-title {
            color: #2c3e50;
            font-size: 1.5rem;
            margin-bottom: 20px;
            text-align: center;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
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

        .btn-danger {
            background: linear-gradient(45deg, #e74c3c, #c0392b);
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        }

        .btn-danger:hover {
            box-shadow: 0 8px 25px rgba(231, 76, 60, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(45deg, #95a5a6, #7f8c8d);
            box-shadow: 0 4px 15px rgba(149, 165, 166, 0.3);
        }

        .btn-secondary:hover {
            box-shadow: 0 8px 25px rgba(149, 165, 166, 0.4);
        }

        .btn-warning {
            background: linear-gradient(45deg, #f39c12, #e67e22);
            box-shadow: 0 4px 15px rgba(243, 156, 18, 0.3);
        }

        .btn-warning:hover {
            box-shadow: 0 8px 25px rgba(243, 156, 18, 0.4);
        }

        .semanas-table {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow-x: auto;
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

        .actions-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .actions-group .btn {
            padding: 8px 12px;
            font-size: 12px;
        }

        .alert {
            padding: 15px 20px;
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

        .no-semanas {
            text-align: center;
            color: #7f8c8d;
            font-size: 1.1rem;
            padding: 40px;
        }

        .stats-bar {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            color: #3498db;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 20px;
            border-radius: 10px;
            width: 300px;
            text-align: center;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .form-card {
                padding: 20px;
            }
            
            .actions-group {
                flex-direction: column;
            }
            
            .table {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">⬅ Volver al Dashboard</a>

        <div class="header">
            <h1>📅 Gestión de Semanas</h1>
            <p>Administra las semanas del campeonato y establece la semana activa</p>
        </div>

        <!-- Mostrar mensajes -->
        <?php if ($message): ?>
        <div class="alert alert-success" id="successAlert">
            ✅ <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-error" id="errorAlert">
            ❌ <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="stats-bar">
            <div class="stats-number"><?php echo count($semanas); ?></div>
            <div>Semanas Registradas</div>
        </div>

        <!-- Formulario de agregar/editar semana -->
        <div class="form-card">
            <h2 class="form-title">
                <?php echo $semanaEditar ? '✏️ Editar Semana' : '➕ Agregar Nueva Semana'; ?>
            </h2>
            
            <form method="POST" id="semanaForm">
                <input type="hidden" name="action" value="<?php echo $semanaEditar ? 'edit' : 'add'; ?>">
                <?php if ($semanaEditar): ?>
                <input type="hidden" name="id" value="<?php echo $semanaEditar['id']; ?>">
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="numero_semana">Número de Semana *</label>
                        <input type="number" 
                               id="numero_semana" 
                               name="numero_semana" 
                               class="form-control" 
                               value="<?php echo $semanaEditar ? $semanaEditar['numero_semana'] : $proximo_numero; ?>"
                               required
                               min="1"
                               max="100">
                    </div>

                    <div class="form-group">
                        <label for="nombre">Nombre de la Semana *</label>
                        <input type="text" 
                               id="nombre" 
                               name="nombre" 
                               class="form-control" 
                               value="<?php echo $semanaEditar ? htmlspecialchars($semanaEditar['nombre']) : 'Semana ' . $proximo_numero; ?>"
                               required
                               maxlength="50"
                               placeholder="Ej: Semana 1, Fecha FIFA, etc.">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="fecha_inicio">Fecha de Inicio</label>
                        <input type="date" 
                               id="fecha_inicio" 
                               name="fecha_inicio" 
                               class="form-control"
                               value="<?php echo $semanaEditar ? $semanaEditar['fecha_inicio'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="fecha_fin">Fecha de Fin</label>
                        <input type="date" 
                               id="fecha_fin" 
                               name="fecha_fin" 
                               class="form-control"
                               value="<?php echo $semanaEditar ? $semanaEditar['fecha_fin'] : ''; ?>">
                    </div>
                </div>

                <div style="text-align: center;">
                    <button type="submit" class="btn">
                        <?php echo $semanaEditar ? '💾 Actualizar Semana' : '➕ Agregar Semana'; ?>
                    </button>
                    
                    <?php if ($semanaEditar): ?>
                    <a href="semanas.php" class="btn btn-secondary" style="margin-left: 10px;">
                        ❌ Cancelar
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Lista de semanas -->
        <div class="semanas-table">
            <h2 class="form-title">📋 Lista de Semanas</h2>
            
            <?php if (count($semanas) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Número</th>
                        <th>Nombre</th>
                        <th>Fechas</th>
                        <th>Estado</th>
                        <th>Creada</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($semanas as $semana): ?>
                    <tr>
                        <td><strong># <?php echo $semana['numero_semana']; ?></strong></td>
                        <td><?php echo htmlspecialchars($semana['nombre']); ?></td>
                        <td>
                            <?php if ($semana['fecha_inicio'] && $semana['fecha_fin']): ?>
                                <?php echo date('d/m/Y', strtotime($semana['fecha_inicio'])); ?> - 
                                <?php echo date('d/m/Y', strtotime($semana['fecha_fin'])); ?>
                            <?php elseif ($semana['fecha_inicio']): ?>
                                Desde: <?php echo date('d/m/Y', strtotime($semana['fecha_inicio'])); ?>
                            <?php else: ?>
                                <span style="color: #95a5a6;">No definido</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $semana['activa'] ? 'active' : 'inactive'; ?>">
                                <?php echo $semana['activa'] ? '🟢 Activa' : '🔴 Inactiva'; ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($semana['fecha_creacion'])); ?></td>
                        <td>
                            <div class="actions-group">
                                <?php if (!$semana['activa']): ?>
                                <button class="btn btn-warning" 
                                        onclick="activarSemana(<?php echo $semana['id']; ?>, '<?php echo htmlspecialchars($semana['nombre']); ?>')">
                                    ⚡ Activar
                                </button>
                                <?php endif; ?>
                                
                                <a href="semanas.php?edit=<?php echo $semana['id']; ?>" class="btn btn-secondary">
                                    ✏️ Editar
                                </a>
                                
                                <button class="btn btn-danger" 
                                        onclick="confirmarEliminar(<?php echo $semana['id']; ?>, '<?php echo htmlspecialchars($semana['nombre']); ?>')">
                                    🗑️ Eliminar
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-semanas">
                <h3>📭 No hay semanas registradas</h3>
                <p>Utiliza el formulario de arriba para agregar la primera semana del campeonato.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal de confirmación para eliminar -->
    <div id="confirmDeleteModal" class="modal">
        <div class="modal-content">
            <h3>⚠️ Confirmar Eliminación</h3>
            <p id="confirmDeleteMessage"></p>
            <div class="modal-buttons">
                <button class="btn btn-danger" onclick="eliminarSemana()">Sí, Eliminar</button>
                <button class="btn btn-secondary" onclick="cerrarModal('confirmDeleteModal')">Cancelar</button>
            </div>
        </div>
    </div>

    <!-- Modal de confirmación para activar -->
    <div id="confirmActivateModal" class="modal">
        <div class="modal-content">
            <h3>⚡ Confirmar Activación</h3>
            <p id="confirmActivateMessage"></p>
            <div class="modal-buttons">
                <button class="btn btn-warning" onclick="confirmarActivacion()">Sí, Activar</button>
                <button class="btn btn-secondary" onclick="cerrarModal('confirmActivateModal')">Cancelar</button>
            </div>
        </div>
    </div>

    <!-- Formularios ocultos -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteId">
    </form>

    <form id="activateForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="activate">
        <input type="hidden" name="id" id="activateId">
    </form>

    <script>
        let semanaAEliminar = null;
        let semanaAActivar = null;

        // Función para confirmar eliminación
        function confirmarEliminar(id, nombre) {
            semanaAEliminar = id;
            document.getElementById('confirmDeleteMessage').textContent = 
                `¿Estás seguro de que quieres eliminar la semana "${nombre}"?`;
            document.getElementById('confirmDeleteModal').style.display = 'block';
        }

        // Función para activar semana
        function activarSemana(id, nombre) {
            semanaAActivar = id;
            document.getElementById('confirmActivateMessage').textContent = 
                `¿Quieres activar "${nombre}"? Esto desactivará cualquier otra semana activa.`;
            document.getElementById('confirmActivateModal').style.display = 'block';
        }

        // Función para eliminar semana
        function eliminarSemana() {
            if (semanaAEliminar) {
                document.getElementById('deleteId').value = semanaAEliminar;
                document.getElementById('deleteForm').submit();
            }
        }

        // Función para confirmar activación
        function confirmarActivacion() {
            if (semanaAActivar) {
                document.getElementById('activateId').value = semanaAActivar;
                document.getElementById('activateForm').submit();
            }
        }

        // Función para cerrar modal
        function cerrarModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            semanaAEliminar = null;
            semanaAActivar = null;
        }

        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                semanaAEliminar = null;
                semanaAActivar = null;
            }
        }

        // Auto-actualizar el nombre cuando cambie el número
        document.getElementById('numero_semana').addEventListener('input', function() {
            const numero = this.value;
            const nombreField = document.getElementById('nombre');
            if (numero && !nombreField.dataset.modified) {
                nombreField.value = 'Semana ' + numero;
            }
        });

        // Marcar el nombre como modificado manualmente
        document.getElementById('nombre').addEventListener('input', function() {
            this.dataset.modified = 'true';
        });

        // Validar que fecha fin sea posterior a fecha inicio
        document.getElementById('fecha_fin').addEventListener('change', function() {
            const fechaInicio = document.getElementById('fecha_inicio').value;
            const fechaFin = this.value;
            
            if (fechaInicio && fechaFin && fechaFin < fechaInicio) {
                alert('❌ La fecha de fin no puede ser anterior a la fecha de inicio');
                this.value = '';
            }
        });

        // Auto-ocultar alertas
        setTimeout(() => {
            const successAlert = document.getElementById('successAlert');
            const errorAlert = document.getElementById('errorAlert');
            
            if (successAlert) {
                successAlert.style.transition = 'opacity 0.5s';
                successAlert.style.opacity = '0';
                setTimeout(() => successAlert.remove(), 500);
            }
            
            if (errorAlert) {
                errorAlert.style.transition = 'opacity 0.5s';
                errorAlert.style.opacity = '0';
                setTimeout(() => errorAlert.remove(), 500);
            }
        }, 5000);

        // Validación del formulario
        document.getElementById('semanaForm').addEventListener('submit', function(e) {
            const numero = document.getElementById('numero_semana').value;
            const nombre = document.getElementById('nombre').value.trim();
            
            if (numero < 1 || numero > 100) {
                e.preventDefault();
                alert('❌ El número de semana debe estar entre 1 y 100');
                return false;
            }
            
            if (nombre.length < 2) {
                e.preventDefault();
                alert('❌ El nombre de la semana debe tener al menos 2 caracteres');
                return false;
            }
        });
    </script>
</body>
</html>