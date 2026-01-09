<?php
// Configuración de conexión a la base de datos MySQL para XAMPP
$host = "localhost";
$username = "root";
$password = "";
$database = "campeonato_futbol";
$port = 3307;

try {
    // Crear conexión PDO
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $username, $password);
    
    // Configurar PDO para que lance excepciones en caso de error
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Configurar para que devuelva arrays asociativos por defecto
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Función para formatear montos en USD
function formatMoney($amount) {
    return number_format($amount, 2, '.', ',');
}

// Función para validar archivo de imagen
function validateImageFile($file) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowedTypes)) {
        return "Solo se permiten archivos JPG, JPEG y PNG";
    }
    
    if ($file['size'] > $maxSize) {
        return "El archivo no puede ser mayor a 5MB";
    }
    
    return true;
}

// Función para subir imagen
function uploadImage($file) {
    $uploadDir = 'uploads/';
    $fileName = time() . '_' . basename($file['name']);
    $targetFile = $uploadDir . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return $fileName;
    } else {
        return false;
    }
}

// Función para obtener semana activa
function getActiveSemana($pdo) {
    $stmt = $pdo->query("SELECT * FROM semanas WHERE activa = 1 LIMIT 1");
    return $stmt->fetch();
}

// Función para obtener todas las semanas
function getAllSemanas($pdo) {
    $stmt = $pdo->query("SELECT * FROM semanas ORDER BY numero_semana ASC");
    return $stmt->fetchAll();
}

// Función para obtener todos los equipos
function getAllEquipos($pdo) {
    $stmt = $pdo->query("SELECT * FROM equipos ORDER BY nombre ASC");
    return $stmt->fetchAll();
}
?>