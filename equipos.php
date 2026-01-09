<?php
require_once 'db.php';

$message = '';
$error = '';

// Procesar acciones
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $nombre = trim($_POST['nombre']);
                $categoria = $_POST['categoria'];
                $nota = trim($_POST['nota']);
                
                if (empty($nombre)) {
                    $error = "El nombre del equipo es obligatorio";
                } elseif (empty($categoria)) {
                    $error = "La categoría es obligatoria";
                } else {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO equipos (nombre, categoria, nota) VALUES (?, ?, ?)");
                        $stmt->execute([$nombre, $categoria, $nota]);
                        $message = "Equipo agregado correctamente";
                    } catch(PDOException $e) {
                        $error = "Error al agregar equipo: " . $e->getMessage();
                    }
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $nombre = trim($_POST['nombre']);
                $categoria = $_POST['categoria'];
                $nota = trim($_POST['nota']);
                
                if (empty($nombre)) {
                    $error = "El nombre del equipo es obligatorio";
                } elseif (empty($categoria)) {
                    $error = "La categoría es obligatoria";
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE equipos SET nombre = ?, categoria = ?, nota = ? WHERE id = ?");
                        $stmt->execute([$nombre, $categoria, $nota, $id]);
                        $message = "Equipo actualizado correctamente";
                    } catch(PDOException $e) {
                        $error = "Error al actualizar equipo: " . $e->getMessage();
                    }
                }
                break;
                
            case 'delete':
                $id = $_POST['id'];
                try {
                    // Verificar si el equipo tiene movimientos
                    $check = $pdo->prepare("SELECT COUNT(*) as total FROM movimientos WHERE equipo_id = ?");
                    $check->execute([$id]);
                    
                    if ($check->fetch()['total'] > 0) {
                        $error = "No se puede eliminar el equipo porque tiene movimientos registrados";
                    } else {
                        $stmt = $pdo->prepare("DELETE FROM equipos WHERE id = ?");
                        $stmt->execute([$id]);
                        $message = "Equipo eliminado correctamente";
                    }
                } catch(PDOException $e) {
                    $error = "Error al eliminar equipo: " . $e->getMessage();
                }
                break;
        }
    }
}

// Obtener todos los equipos
$stmt = $pdo->prepare("SELECT * FROM equipos ORDER BY categoria, nombre");
$stmt->execute();
$equipos = $stmt->fetchAll();

// Obtener equipo para editar si se especifica
$equipoEditar = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM equipos WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $equipoEditar = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Equipos - Campeonato de Fútbol</title>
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

        textarea.form-control {
            height: 100px;
            resize: vertical;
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

        .equipos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .equipo-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            position: relative;
        }

        .equipo-card:hover {
            transform: translateY(-5px);
        }

        .equipo-nombre {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .equipo-categoria {
            font-size: 0.95rem;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 20px;
            margin-bottom: 12px;
            display: inline-block;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            box-shadow: 0 2px 4px rgba(52, 152, 219, 0.3);
        }

        .equipo-nota {
            color: #7f8c8d;
            margin-bottom: 15px;
            font-style: italic;
        }

        .equipo-fecha {
            font-size: 0.9rem;
            color: #95a5a6;
            margin-bottom: 20px;
        }

        .equipo-actions {
            display: flex;
            gap: 10px;
        }

        .equipo-actions .btn {
            flex: 1;
            padding: 8px 15px;
            font-size: 14px;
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

        .no-equipos {
            text-align: center;
            color: #7f8c8d;
            font-size: 1.1rem;
            padding: 40px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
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
            .equipos-grid {
                grid-template-columns: 1fr;
            }
            
            .equipo-actions {
                flex-direction: column;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .form-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">⬅ Volver al Dashboard</a>

        <div class="header">
            <h1>👥 Gestión de Equipos</h1>
            <p>Administra todos los equipos del campeonato</p>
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
            <div class="stats-number"><?php echo count($equipos); ?></div>
            <div>Equipos Registrados</div>
        </div>

        <!-- Formulario de agregar/editar equipo -->
        <div class="form-card">
            <h2 class="form-title">
                <?php echo $equipoEditar ? '✏️ Editar Equipo' : '➕ Agregar Nuevo Equipo'; ?>
            </h2>
            
            <form method="POST" id="equipoForm">
                <input type="hidden" name="action" value="<?php echo $equipoEditar ? 'edit' : 'add'; ?>">
                <?php if ($equipoEditar): ?>
                <input type="hidden" name="id" value="<?php echo $equipoEditar['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="nombre">Nombre del Equipo *</label>
                    <input type="text" 
                           id="nombre" 
                           name="nombre" 
                           class="form-control" 
                           value="<?php echo $equipoEditar ? htmlspecialchars($equipoEditar['nombre']) : ''; ?>"
                           required
                           maxlength="100"
                           placeholder="Ej: Águilas FC, Tigres Unidos...">
                </div>

                <div class="form-group">
                    <label for="categoria">Categoría *</label>
                    <select id="categoria" 
                            name="categoria" 
                            class="form-control" 
                            required>
                        <option value="">Seleccionar categoría...</option>
                        <option value="VARONES_GRUPO_1" <?php echo ($equipoEditar && $equipoEditar['categoria'] == 'VARONES_GRUPO_1') ? 'selected' : ''; ?>>
                            🏆 Varones - Grupo 1
                        </option>
                        <option value="VARONES_GRUPO_2" <?php echo ($equipoEditar && $equipoEditar['categoria'] == 'VARONES_GRUPO_2') ? 'selected' : ''; ?>>
                            🏆 Varones - Grupo 2
                        </option>
                        <option value="MUJERES" <?php echo ($equipoEditar && $equipoEditar['categoria'] == 'MUJERES') ? 'selected' : ''; ?>>
                            👩‍⚽ Mujeres
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nota">Notas (Opcional)</label>
                    <textarea id="nota" 
                              name="nota" 
                              class="form-control"
                              placeholder="Información adicional sobre el equipo..."><?php echo $equipoEditar ? htmlspecialchars($equipoEditar['nota']) : ''; ?></textarea>
                </div>

                <div style="text-align: center;">
                    <button type="submit" class="btn">
                        <?php echo $equipoEditar ? '💾 Actualizar Equipo' : '➕ Agregar Equipo'; ?>
                    </button>
                    
                    <?php if ($equipoEditar): ?>
                    <a href="equipos.php" class="btn btn-secondary" style="margin-left: 10px;">
                        ❌ Cancelar
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Lista de equipos -->
        <?php if (count($equipos) > 0): ?>
        <div class="equipos-grid">
            <?php foreach ($equipos as $equipo): ?>
            <div class="equipo-card">
                <div class="equipo-nombre">
                    ⚽ <?php echo htmlspecialchars($equipo['nombre']); ?>
                </div>
                
                <div class="equipo-categoria">
                    <?php 
                    $categoriaIcon = '';
                    $categoriaText = '';
                    switch($equipo['categoria']) {
                        case 'VARONES_GRUPO_1':
                            $categoriaIcon = '🏆';
                            $categoriaText = 'Varones - Grupo 1';
                            break;
                        case 'VARONES_GRUPO_2':
                            $categoriaIcon = '🏆';
                            $categoriaText = 'Varones - Grupo 2';
                            break;
                        case 'MUJERES':
                            $categoriaIcon = '👩‍⚽';
                            $categoriaText = 'Mujeres';
                            break;
                        default:
                            $categoriaIcon = '📋';
                            $categoriaText = 'Sin categoría';
                    }
                    ?>
                    <?php echo $categoriaIcon; ?> <?php echo $categoriaText; ?>
                </div>
                
                <?php if (!empty($equipo['nota'])): ?>
                <div class="equipo-nota">
                    "<?php echo htmlspecialchars($equipo['nota']); ?>"
                </div>
                <?php endif; ?>
                
                <div class="equipo-fecha">
                    📅 Registrado: <?php echo date('d/m/Y', strtotime($equipo['fecha_creacion'])); ?>
                </div>

                <div class="equipo-actions">
                    <a href="equipos.php?edit=<?php echo $equipo['id']; ?>" class="btn btn-secondary">
                        ✏️ Editar
                    </a>
                    <button class="btn btn-danger" onclick="confirmarEliminar(<?php echo $equipo['id']; ?>, '<?php echo htmlspecialchars($equipo['nombre']); ?>')">
                        🗑️ Eliminar
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="no-equipos">
            <h3>📭 No hay equipos registrados</h3>
            <p>Utiliza el formulario de arriba para agregar el primer equipo al campeonato.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal de confirmación -->
    <div id="confirmModal" class="modal">
        <div class="modal-content">
            <h3>⚠️ Confirmar Eliminación</h3>
            <p id="confirmMessage"></p>
            <div class="modal-buttons">
                <button class="btn btn-danger" onclick="eliminarEquipo()">Sí, Eliminar</button>
                <button class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
            </div>
        </div>
    </div>

    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteId">
    </form>

    <script>
        let equipoAEliminar = null;

        // Función para confirmar eliminación
        function confirmarEliminar(id, nombre) {
            equipoAEliminar = id;
            document.getElementById('confirmMessage').textContent = 
                `¿Estás seguro de que quieres eliminar el equipo "${nombre}"?`;
            document.getElementById('confirmModal').style.display = 'block';
        }

        // Función para eliminar equipo
        function eliminarEquipo() {
            if (equipoAEliminar) {
                document.getElementById('deleteId').value = equipoAEliminar;
                document.getElementById('deleteForm').submit();
            }
        }

        // Función para cerrar modal
        function cerrarModal() {
            document.getElementById('confirmModal').style.display = 'none';
            equipoAEliminar = null;
        }

        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            const modal = document.getElementById('confirmModal');
            if (event.target === modal) {
                cerrarModal();
            }
        }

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
        document.getElementById('equipoForm').addEventListener('submit', function(e) {
            const nombre = document.getElementById('nombre').value.trim();
            
            if (nombre.length < 2) {
                e.preventDefault();
                alert('❌ El nombre del equipo debe tener al menos 2 caracteres');
                return false;
            }
            
            if (nombre.length > 100) {
                e.preventDefault();
                alert('❌ El nombre del equipo no puede tener más de 100 caracteres');
                return false;
            }
        });

        // Animación de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.equipo-card');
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