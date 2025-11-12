<?php
/**
 * Worker Data API
 * Handles worker information, documents, and activity data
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

// Validate required fields - except for get_manuals which doesn't need worker_id
if (empty($action) || (empty($workerId) && $action !== 'get_manuals')) {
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
        case 'get_worker_info':
            getWorkerInfo($pdo, $workerId);
            break;
            
        case 'get_worker_documents':
            getWorkerDocuments($pdo, $workerId);
            break;

        case 'get_worker_personal_files':
            getWorkerPersonalFiles($pdo, $workerId);
            break;
            
        case 'get_manuals':
            getManuals($pdo);
            break;

        case 'accept_terms':
            acceptTerms($pdo, $workerId);
            break;
            
        case 'get_worker_activity':
            getWorkerActivity($pdo, $workerId);
            break;
            
        case 'log_activity':
            logActivity($pdo, $data);
            break;
            
        case 'update_last_access':
            updateLastAccess($pdo, $workerId);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
}

/**
 * Get worker information
 */
function getWorkerInfo($pdo, $workerId) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM workers WHERE worker_id = ?");
        $stmt->execute([$workerId]);
        $worker = $stmt->fetch(PDO::FETCH_ASSOC);

       
        
        if ($worker) {

            // Verificar si el trabajador ha aceptado los términos
            $terms_query = "SELECT id FROM worker_terms_acceptance WHERE worker_id = :worker_id LIMIT 1";
            $terms_stmt = $pdo->prepare($terms_query);
            $terms_stmt->bindParam(':worker_id', $workerId, PDO::PARAM_STR);
            $terms_stmt->execute();

            if($terms_stmt->rowCount() > 0) {
                $terminos = true;
            } else {
                $terminos = false;
            }

            // Verificar si el trabajador ha firmado el contrato
            $contract_query = "SELECT id FROM contracts WHERE worker_id = :worker_id LIMIT 1";
            $contract_stmt = $pdo->prepare($contract_query);
            $contract_stmt->bindParam(':worker_id', $workerId, PDO::PARAM_STR);
            $contract_stmt->execute();

            if($contract_stmt->rowCount() > 0) {
                $contrato = true;
                $file = $contract_stmt->fetch(PDO::FETCH_ASSOC);
                $contratoFile = $file['file_name'] ?? 'Contrato no disponible';
            } else {
                $contrato = false;
                $contratoFile = 'Contrato no firmado';
            }

            // Verificar si el trabajador ha firmado el programa de seguridad
            $progsegbd_query = "SELECT id FROM progseg WHERE worker_id = :worker_id LIMIT 1";
            $progsegbd_stmt = $pdo->prepare($progsegbd_query);
            $progsegbd_stmt->bindParam(':worker_id', $workerId, PDO::PARAM_STR);
            $progsegbd_stmt->execute();

            if($progsegbd_stmt->rowCount() > 0) {
                $progseg = true;
                $file = $progsegbd_stmt->fetch(PDO::FETCH_ASSOC);
                $progsegFile = $file['file_name'] ?? 'Contrato no disponible';
            } else {
                $progseg = false;
                $progsegFile = 'Contrato no firmado';
            }

            echo json_encode([
                'success' => true,
                'worker' => [
                    'id' => $worker['worker_id'],
                    'nombre' => $worker['name'],
                    'documento' => $worker['document'],
                    'type_contract' => $worker['type_contract'],
                    'telefono' => $worker['phone'],
                    'email' => $worker['email'],
                    'cargo' => $worker['position'],
                    'fecha_ingreso' => $worker['start_date'],
                    'estado' => $worker['status'] === 'active' ? 'Activo' : 'Inactivo',
                    'direccion' => $worker['address'],
                    'fecha_nacimiento' => $worker['birthdate'],
                    'contacto_emergencia' => $worker['emergency_contact'],
                    'info_adicional' => $worker['additional_info'],
                    'ultimo_acceso' => $worker['updated_at'] ?? null,
                    'terms_accepted' => $terminos,
                    'contract_signed' => $contrato,
                    'contract_file' => $contratoFile,
                    'progseg_signed' => $progseg,
                    'progseg_file' => $progsegFile
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Trabajador no encontrado']);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener información: ' . $e->getMessage()]);
    }
}

/**
 * Get worker documents
 */
function getWorkerDocuments($pdo, $workerId) {
    try {
        // Get documents from the same table as admin - documents table
        $stmt = $pdo->prepare("
            SELECT 
                d.document_id,
                d.worker_id,
                d.week_year,
                d.timecard_file,
                d.timecard_size,
                d.timecard_uploaded_at,
                d.summary_file,
                d.summary_size,
                d.summary_uploaded_at,
                d.payment_file,
                d.payment_size,
                d.payment_uploaded_at,
                d.created_at,
                d.updated_at
            FROM documents d 
            WHERE d.worker_id = ? 
            ORDER BY d.week_year DESC, d.created_at DESC
        ");
        $stmt->execute([$workerId]);
        $documentRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Create a flattened array of documents similar to admin view
        $flatDocuments = [];
        $docCounter = 1;
        foreach ($documentRows as $row) {
            // Add timecard if exists
            if ($row['timecard_file']) {
                $flatDocuments[] = [
                    'id' => $row['document_id'] . '_timecard',
                    'nombre_documento' => $row['timecard_file'],
                    'nombre_archivo' => $row['timecard_file'],
                    'tamano_archivo' => $row['timecard_size'],
                    'fecha_subida' => $row['timecard_uploaded_at'],
                    'tipo_documento' => 'Tarjeta de Tiempo',
                    'week_year' => $row['week_year'],
                    'document_id' => $row['document_id'],
                    'archivo_existe' => true // Always true since documents are stored remotely
                ];
            }
            
            // Add summary if exists
            if ($row['summary_file']) {
                $flatDocuments[] = [
                    'id' => $row['document_id'] . '_summary',
                    'nombre_documento' => $row['summary_file'],
                    'nombre_archivo' => $row['summary_file'],
                    'tamano_archivo' => $row['summary_size'],
                    'fecha_subida' => $row['summary_uploaded_at'],
                    'tipo_documento' => 'Resumen',
                    'week_year' => $row['week_year'],
                    'document_id' => $row['document_id'],
                    'archivo_existe' => true // Always true since documents are stored remotely
                ];
            }
            
            // Add payment if exists
            if ($row['payment_file']) {
                $flatDocuments[] = [
                    'id' => $row['document_id'] . '_payment',
                    'nombre_documento' => $row['payment_file'],
                    'nombre_archivo' => $row['payment_file'],
                    'tamano_archivo' => $row['payment_size'],
                    'fecha_subida' => $row['payment_uploaded_at'],
                    'tipo_documento' => 'Pago',
                    'week_year' => $row['week_year'],
                    'document_id' => $row['document_id'],
                    'archivo_existe' => true // Always true since documents are stored remotely
                ];
            }
        }

        // ------

        $query = "SELECT 
            rh.week_year,
            MIN(rh.fecha) as fecha,
            GROUP_CONCAT(DISTINCT rh.tipo_registro) as tipo_registro,
            MIN(rh.hora_entrada) as hora_entrada,
            MAX(rh.hora_salida) as hora_salida,
            SUM(rh.horas_regulares) as horas_regulares,
            SUM(rh.horas_total) as horas_total,
            GROUP_CONCAT(DISTINCT rh.departamento) as departamento,
            wps.id as payment_id,
            wps.worker_id as payment_worker_id
        FROM registros_horas rh
        INNER JOIN weekly_payment_summary wps 
            ON rh.worker_id = wps.worker_id 
            AND rh.week_year = wps.week_year
        WHERE rh.worker_id = :worker_id AND wps.estado IS NOT NULL
            AND rh.fecha >= DATE_SUB(CURRENT_DATE, INTERVAL 3 MONTH)
        GROUP BY rh.week_year, wps.id, wps.worker_id
        ORDER BY rh.week_year ASC";

        $stmt = $pdo->prepare($query);
        $stmt->execute([':worker_id' => $workerId]);
        $all_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'documents' => $flatDocuments,
            'total_sem_horas' => $all_records,
            'total_weeks' => count($documentRows)
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener documentos: ' . $e->getMessage()]);
    }
}

/**
 * Get worker personal files from worker_files table
 */
function getWorkerPersonalFiles($pdo, $workerId) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                id,
                worker_id,
                office,
                worker_name,
                document_type,
                file_name,
                file_path,
                uploaded_at
            FROM worker_files 
            WHERE worker_id = ? 
            ORDER BY uploaded_at DESC
        ");
        $stmt->execute([$workerId]);
        $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format files for display
        $formattedFiles = [];
        foreach ($files as $file) {
            $formattedFiles[] = [
                'id' => $file['id'],
                'worker_id' => $file['worker_id'],
                'office' => $file['office'] ?? 'N/A',
                'worker_name' => $file['worker_name'] ?? 'N/A',
                'document_type' => $file['document_type'],
                'file_name' => $file['file_name'],
                'file_path' => $file['file_path'],
                'uploaded_at' => $file['uploaded_at'],
                'fecha_formateada' => date('d/m/Y H:i', strtotime($file['uploaded_at'] ?? 'now'))
            ];
        }
        
        echo json_encode([
            'success' => true,
            'files' => $formattedFiles,
            'total' => count($formattedFiles),
            'message' => 'Archivos personales obtenidos correctamente'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener archivos personales: ' . $e->getMessage()]);
    }
}

/**
 * Get worker activity log
 */
function getWorkerActivity($pdo, $workerId) {
    try {
        // First, ensure the activity table exists
        createActivityTableIfNotExists($pdo);
        
        $stmt = $pdo->prepare("
            SELECT * FROM activity_log 
            WHERE entity_id = ? 
            ORDER BY created_at DESC 
            LIMIT 50
        ");
        $stmt->execute([$workerId]);
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format activities for display
        $formattedActivities = [];
        foreach ($activities as $activity) {
            $formattedActivities[] = [
                'fecha' => $activity['created_at'],
                'tipo' => $activity['action'],
                'descripcion' => $activity['description']
            ];
        }
        
        echo json_encode([
            'success' => true,
            'activities' => $formattedActivities
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener actividad: ' . $e->getMessage()]);
    }
}

/**
 * Log worker activity
 */
function logActivity($pdo, $data) {
    try {
        // Ensure the activity table exists
        createActivityTableIfNotExists($pdo);
        
        $workerId = $data['worker_id'];
        $activityType = $data['activity_type'] ?? 'general';
        $description = $data['description'] ?? 'Actividad del trabajador';
        
        $stmt = $pdo->prepare("
            INSERT INTO activity_log (activity_type, action, entity_id, description, created_at) 
            VALUES ('worker', ?, ?, ?, NOW())
        ");
        $stmt->execute([$activityType, $workerId, $description]);
        
        echo json_encode(['success' => true, 'message' => 'Actividad registrada']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al registrar actividad: ' . $e->getMessage()]);
    }
}

function getClientIp() {
    $ipaddress = '';
    
    if (isset($_SERVER['HTTP_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_X_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_X_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    else if(isset($_SERVER['HTTP_X_CLUSTER_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_X_CLUSTER_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    else if(isset($_SERVER['REMOTE_ADDR']))
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    else
        $ipaddress = 'UNKNOWN';
        
    return $ipaddress;
}

function acceptTerms($pdo, $workerId) {
    try {
        // Check if the worker has already accepted the terms
        $checkStmt = $pdo->prepare("SELECT id FROM worker_terms_acceptance WHERE worker_id = ?");
        $checkStmt->execute([$workerId]);
        
        if ($checkStmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Términos ya aceptados']);
            return;
        }

        //obtener la ip del cliente
        $clientIp = getClientIp();
        
        // Insert acceptance record
        $stmt = $pdo->prepare("
            INSERT INTO worker_terms_acceptance (worker_id, ip_address, accepted_at) 
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$workerId, $clientIp]);
        
        echo json_encode(['success' => true, 'message' => 'Términos aceptados']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al aceptar términos: ' . $e->getMessage()]);
    }
}


/**
 * Update worker last access time
 */
function updateLastAccess($pdo, $workerId) {
    try {
        $stmt = $pdo->prepare("
            UPDATE workers 
            SET updated_at = NOW() 
            WHERE worker_id = ?
        ");
        $stmt->execute([$workerId]);
        
        echo json_encode(['success' => true, 'message' => 'Último acceso actualizado']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar acceso: ' . $e->getMessage()]);
    }
}

/**
 * Create worker activity table if it doesn't exist
 */
function createActivityTableIfNotExists($pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS activity_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                activity_type ENUM('worker', 'document', 'manual') NOT NULL,
                action VARCHAR(50) NOT NULL,
                entity_id VARCHAR(50) NOT NULL,
                description TEXT NOT NULL,
                metadata JSON,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_activity_type (activity_type),
                INDEX idx_action (action),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
    } catch (PDOException $e) {
        error_log("Failed to create activity table: " . $e->getMessage());
    }
}

/**
 * Get all available manuals
 */
function getManuals($pdo) {
    try {
        // First query all columns to see what exists
        $stmt = $pdo->prepare("SELECT * FROM manuals ORDER BY created_at DESC");
        $stmt->execute();
        $manuals = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format manuals for display
        $formattedManuals = [];
        foreach ($manuals as $manual) {
            // Handle different possible column names
            $manualId = $manual['manual_id'] ?? $manual['id'] ?? 0;
            $title = $manual['title'] ?? $manual['name'] ?? 'Manual';
            $description = $manual['description'] ?? '';
            $filename = $manual['filename'] ?? $manual['file_name'] ?? $manual['name'] ?? 'manual.pdf';
            $fileSize = $manual['file_size'] ?? $manual['size'] ?? 0;
            $uploadDate = $manual['upload_date'] ?? $manual['uploaded_at'] ?? $manual['created_at'];
            
            $formattedManuals[] = [
                'id' => $manualId,
                'titulo' => $title,
                'descripcion' => $description,
                'nombre_archivo' => $filename,
                'tamano_archivo' => $fileSize,
                'fecha_subida' => $uploadDate,
                'archivo_existe' => true // Always true since manuals are stored remotely
            ];
        }
        
        echo json_encode([
            'success' => true,
            'manuals' => $formattedManuals,
            'total' => count($formattedManuals),
            'debug' => [
                'raw_count' => count($manuals),
                'available_columns' => count($manuals) > 0 ? array_keys($manuals[0]) : [],
                'sample_data' => count($manuals) > 0 ? $manuals[0] : null
            ]
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al obtener manuales: ' . $e->getMessage()]);
    }
}

/**
 * Ensure ultimo_acceso column exists in workers table (not needed for MySQL)
 */
function ensureLastAccessColumn($pdo) {
    try {
        // For MySQL, the updated_at column already handles this
        // No additional column needed
        return true;
        
    } catch (PDOException $e) {
        error_log("Failed to ensure ultimo_acceso column: " . $e->getMessage());
    }
}

// Ensure the database schema is up to date
ensureLastAccessColumn($pdo);
?>
