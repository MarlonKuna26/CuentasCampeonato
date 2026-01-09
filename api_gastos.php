<?php
header('Content-Type: application/json');
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $response = ['success' => false, 'message' => ''];
    
    try {
        if ($accion === 'agregar_gasto') {
            $semana_id = $_POST['semana_id'] ?? null;
            $concepto = trim($_POST['concepto'] ?? '');
            $monto = $_POST['monto'] ?? null;
            
            if (empty($semana_id) || empty($concepto) || $monto <= 0) {
                $response['message'] = 'Por favor completa todos los campos correctamente';
                echo json_encode($response);
                exit;
            }
            
            $stmt = $pdo->prepare("INSERT INTO gastos_semana (semana_id, concepto, monto) VALUES (?, ?, ?)");
            $stmt->execute([$semana_id, $concepto, (float)$monto]);
            
            $response['success'] = true;
            $response['message'] = 'Gasto agregado exitosamente';
            
        } elseif ($accion === 'eliminar_gasto') {
            $gasto_id = $_POST['gasto_id'] ?? null;
            
            if (!$gasto_id) {
                $response['message'] = 'ID de gasto inválido';
                echo json_encode($response);
                exit;
            }
            
            $stmt = $pdo->prepare("DELETE FROM gastos_semana WHERE id = ?");
            $stmt->execute([$gasto_id]);
            
            $response['success'] = true;
            $response['message'] = 'Gasto eliminado';
        }
    } catch (Exception $e) {
        $response['message'] = 'Error: ' . $e->getMessage();
    }
    
    echo json_encode($response);
}
?>
