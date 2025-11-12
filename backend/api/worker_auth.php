<?php
/**
 * Worker Authentication API
 * Handles worker login verification
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle OPTIONS request for CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Get input data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

$action = $data['action'] ?? '';
$workerId = $data['worker_id'] ?? '';
$password = $data['password'] ?? null;

// Validate required fields
if (empty($action) || empty($workerId)) {
    echo json_encode(['success' => false, 'message' => 'Acción e ID de trabajador requeridos']);
    exit;
}

// Database connection - usando la configuración MySQL del proyecto principal
require_once '../config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        throw new Exception('No se pudo conectar a la base de datos');
    }
    
    switch ($action) {
        case 'login':
        case 'verify':
            verifyWorker($pdo, $workerId, $password);
            break;
            
        case 'set_password':
            setWorkerPassword($pdo, $workerId, $password);
            break;
            
        case 'log_activity':
            logWorkerActivity($pdo, $workerId, $data['activity'] ?? '', $data['timestamp'] ?? '');
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
}

/**
 * Verify worker exists and validate password if provided
 */
function verifyWorker($pdo, $workerId, $password = null) {
    try {
        // Query worker from database
        $stmt = $pdo->prepare("SELECT * FROM workers WHERE worker_id = ? AND status = 'active'");
        $stmt->execute([$workerId]);
        $worker = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$worker) {
            echo json_encode(['success' => false, 'message' => 'ID de empleado no encontrado o inactivo']);
            return;
        }

        // Check if worker has password set
        $passwordSet = !empty($worker['password']) && $worker['password_set'] == 1;
        
        if (!$passwordSet) {
            // First time login - password not set yet, ignore any password provided
            echo json_encode([
                'success' => true,
                'password_set' => false,
                'worker' => formatWorkerData($worker),
                'message' => 'Trabajador verificado. Debe establecer contraseña.'
            ]);
            
            logWorkerAccess($pdo, $workerId, 'first_login_attempt');
            return;
        }
        
        // Password is set, verify it
        if ($password === null) {
            echo json_encode(['success' => false, 'message' => 'Contraseña requerida']);
            return;
        }
        
        if (!password_verify($password, $worker['password'])) {
            echo json_encode(['success' => false, 'message' => 'Contraseña incorrecta']);
            logWorkerAccess($pdo, $workerId, 'login_failed_password');
            return;
        }
        
        // Successful login
        echo json_encode([
            'success' => true,
            'password_set' => true,
            'worker' => formatWorkerData($worker),
            'message' => 'Inicio de sesión exitoso'
        ]);
        
        logWorkerAccess($pdo, $workerId, 'login_success');
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
    }
}

/**
 * Set password for worker (first time setup)
 */
function setWorkerPassword($pdo, $workerId, $password) {
    try {
        if (empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Contraseña requerida']);
            return;
        }
        
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres']);
            return;
        }
        
        // Verify worker exists and doesn't already have password
        $stmt = $pdo->prepare("SELECT * FROM workers WHERE worker_id = ? AND status = 'active'");
        $stmt->execute([$workerId]);
        $worker = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$worker) {
            echo json_encode(['success' => false, 'message' => 'ID de empleado no encontrado']);
            return;
        }
        
        if ($worker['password_set'] == 1) {
            echo json_encode(['success' => false, 'message' => 'El trabajador ya tiene contraseña establecida']);
            return;
        }
        
        // Hash password and update worker
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $updateStmt = $pdo->prepare("UPDATE workers SET password = ?, password_set = 1 WHERE worker_id = ?");
        $success = $updateStmt->execute([$hashedPassword, $workerId]);
        
        if ($success) {
            echo json_encode([
                'success' => true,
                'worker' => formatWorkerData($worker),
                'message' => 'Contraseña establecida correctamente'
            ]);
            
            logWorkerAccess($pdo, $workerId, 'password_set');
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al establecer contraseña']);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
    }
}

/**
 * Format worker data for API response
 */
function formatWorkerData($worker) {
    return [
        'id' => $worker['worker_id'],
        'nombre' => $worker['name'],
        'documento' => $worker['document'],
        'telefono' => $worker['phone'],
        'cargo' => $worker['position'],
        'oficina' => $worker['office'] ?? 'No asignada',
        'fecha_ingreso' => $worker['start_date'],
        'estado' => $worker['status'] === 'active' ? 'Activo' : 'Inactivo',
        'direccion' => $worker['address'],
        'fecha_nacimiento' => $worker['birthdate'],
        'contacto_emergencia' => $worker['emergency_contact'],
        'info_adicional' => $worker['additional_info'],
        'type_contract' => $worker['type_contract'] ?? 'No especificado',
    ];
}

/**
 * Log worker activity for audit trail
 */
function logWorkerActivity($pdo, $workerId, $activity, $timestamp) {
    try {
        if (empty($activity)) {
            echo json_encode(['success' => false, 'message' => 'Actividad requerida']);
            return;
        }
        
        $stmt = $pdo->prepare("INSERT INTO activity_log (worker_id, activity, timestamp, ip_address) VALUES (?, ?, ?, ?)");
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $logTime = $timestamp ?: date('Y-m-d H:i:s');
        
        $success = $stmt->execute([$workerId, $activity, $logTime, $ipAddress]);
        
        echo json_encode(['success' => $success]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al registrar actividad']);
    }
}
        
/**
 * Log worker access attempts
 */
function logWorkerAccess($pdo, $workerId, $type) {
    try {
        // Create activity log table if it doesn't exist
        $createTable = "CREATE TABLE IF NOT EXISTS worker_access_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            worker_id VARCHAR(50) NOT NULL,
            access_type VARCHAR(50) NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_worker_access (worker_id, created_at)
        )";
        $pdo->exec($createTable);
        
        $stmt = $pdo->prepare("
            INSERT INTO worker_access_log (worker_id, access_type, ip_address, user_agent) 
            VALUES (?, ?, ?, ?)
        ");
        
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $stmt->execute([$workerId, $type, $ipAddress, $userAgent]);
        
    } catch (PDOException $e) {
        // Don't fail the main operation if logging fails
        error_log("Failed to log worker access: " . $e->getMessage());
    }
}
?>
