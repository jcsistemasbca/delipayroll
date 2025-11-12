<?php
/**
 * Test Authentication API - Simple debug version
 */

// Configurar respuesta JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle OPTIONS request for CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

try {
    // Log para debug
    error_log("Test Auth API called - Method: " . $_SERVER['REQUEST_METHOD']);
    
    // Only allow POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Método no permitido', 'debug' => 'method_not_post']);
        exit;
    }

    // Get input data
    $input = file_get_contents('php://input');
    error_log("Input received: " . $input);
    
    $data = json_decode($input, true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'Datos inválidos', 'debug' => 'json_decode_failed', 'raw_input' => $input]);
        exit;
    }

    $action = $data['action'] ?? '';
    $workerId = $data['worker_id'] ?? '';
    $password = $data['password'] ?? null;

    error_log("Parsed data - Action: $action, Worker ID: $workerId");

    // Validate required fields
    if (empty($action) || empty($workerId)) {
        echo json_encode(['success' => false, 'message' => 'Acción e ID de trabajador requeridos', 'debug' => 'missing_fields']);
        exit;
    }

    // Test database connection
    require_once '../config/database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        echo json_encode(['success' => false, 'message' => 'No se pudo conectar a la base de datos', 'debug' => 'db_connection_failed']);
        exit;
    }
    
    // Test query
    $stmt = $pdo->prepare("SELECT worker_id, name, status FROM workers WHERE worker_id = ? LIMIT 1");
    $stmt->execute([$workerId]);
    $worker = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$worker) {
        echo json_encode([
            'success' => false, 
            'message' => 'ID de empleado no encontrado', 
            'debug' => 'worker_not_found',
            'searched_id' => $workerId
        ]);
        exit;
    }
    
    // Simular respuesta exitosa para testing
    echo json_encode([
        'success' => true,
        'password_set' => false, // Para testing
        'worker' => [
            'id' => $worker['worker_id'],
            'nombre' => $worker['name'],
            'estado' => $worker['status']
        ],
        'message' => 'Test exitoso - Trabajador encontrado',
        'debug' => 'test_success'
    ]);
    
} catch (Exception $e) {
    error_log("Test Auth Error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error del servidor: ' . $e->getMessage(),
        'debug' => 'exception_caught'
    ]);
}
?>
