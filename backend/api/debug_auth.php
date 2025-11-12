<?php
/**
 * Debug Authentication - Simple test
 */

// Configurar logging de errores
ini_set('display_errors', 1);
ini_set('error_reporting', E_ALL);
error_log("=== DEBUG AUTH START ===");

// Headers obligatorios
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    error_log("Method: " . $_SERVER['REQUEST_METHOD']);
    
    // Solo POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Método no permitido', 'debug' => 'not_post']);
        exit();
    }

    // Leer input
    $input = file_get_contents('php://input');
    error_log("Raw input: " . $input);
    
    if (empty($input)) {
        echo json_encode(['success' => false, 'message' => 'No hay datos de entrada', 'debug' => 'empty_input']);
        exit();
    }

    $data = json_decode($input, true);
    error_log("Decoded data: " . print_r($data, true));
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'JSON inválido', 'debug' => 'json_invalid', 'raw' => $input]);
        exit();
    }

    $action = $data['action'] ?? '';
    $workerId = $data['worker_id'] ?? '';
    $password = $data['password'] ?? null;
    
    error_log("Action: $action, Worker: $workerId, Password: " . ($password ? 'SET' : 'NULL'));

    if (empty($action) || empty($workerId)) {
        echo json_encode(['success' => false, 'message' => 'Datos faltantes', 'debug' => 'missing_data']);
        exit();
    }

    // Test DB connection
    require_once '../config/database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        echo json_encode(['success' => false, 'message' => 'Error DB', 'debug' => 'db_fail']);
        exit();
    }
    
    error_log("DB Connected successfully");

    // Simple worker check
    $stmt = $pdo->prepare("SELECT worker_id, name, status, password, password_set FROM workers WHERE worker_id = ? LIMIT 1");
    $stmt->execute([$workerId]);
    $worker = $stmt->fetch(PDO::FETCH_ASSOC);
    
    error_log("Worker found: " . print_r($worker, true));
    
    if (!$worker) {
        echo json_encode([
            'success' => false, 
            'message' => 'Worker no encontrado', 
            'debug' => 'worker_not_found',
            'searched' => $workerId
        ]);
        exit();
    }

    // Check password status
    $hasPassword = !empty($worker['password']) && $worker['password_set'] == 1;
    
    if ($action === 'login') {
        if (!$hasPassword) {
            // First time login
            echo json_encode([
                'success' => true,
                'password_set' => false,
                'worker' => [
                    'id' => $worker['worker_id'],
                    'nombre' => $worker['name'],
                    'estado' => $worker['status']
                ],
                'message' => 'Primer ingreso - establecer contraseña',
                'debug' => 'first_login'
            ]);
        } else {
            // Has password, verify it
            if (!$password) {
                echo json_encode(['success' => false, 'message' => 'Contraseña requerida', 'debug' => 'password_required']);
                exit();
            }
            
            if (password_verify($password, $worker['password'])) {
                echo json_encode([
                    'success' => true,
                    'password_set' => true,
                    'worker' => [
                        'id' => $worker['worker_id'],
                        'nombre' => $worker['name'],
                        'estado' => $worker['status']
                    ],
                    'message' => 'Login exitoso',
                    'debug' => 'login_success'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Contraseña incorrecta', 'debug' => 'wrong_password']);
            }
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Acción no válida', 'debug' => 'invalid_action']);
    }
    
} catch (Exception $e) {
    error_log("Exception: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error del servidor', 
        'debug' => 'exception',
        'error' => $e->getMessage()
    ]);
} catch (Error $e) {
    error_log("Fatal Error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error fatal', 
        'debug' => 'fatal_error',
        'error' => $e->getMessage()
    ]);
}

error_log("=== DEBUG AUTH END ===");
?>
