<?php
/**
 * Delipayroll Backend - Documents API
 * 
 * API REST para gestión de documentos
 */

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// Manejar OPTIONS request para CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
require_once '../classes/Document.php';

// Inicializar base de datos
$database = new Database();
$db = $database->getConnection();

// Inicializar objeto Document
$document = new Document($db);

// Obtener método de request
$request_method = $_SERVER["REQUEST_METHOD"];

// Obtener parámetros de la URL
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', $path);

// Buscar ID o acción en la URL
$document_id = null;
$action = null;

$documents_index = array_search('documents', $path_parts);
if ($documents_index !== false && isset($path_parts[$documents_index + 1])) {
    $next_part = $path_parts[$documents_index + 1];
    if ($next_part === 'stats') {
        $action = 'stats';
    } elseif ($next_part === 'upload') {
        $action = 'upload';
    } elseif ($next_part === 'by-worker') {
        $action = 'by-worker';
    } elseif ($next_part === 'by-week') {
        $action = 'by-week';
    } else {
        $document_id = $next_part;
    }
}

try {
    switch($request_method) {
        case 'GET':
            header("Content-Type: application/json; charset=UTF-8");
            
            if($action === 'stats') {
                // Obtener estadísticas
                $stats = $document->getStats();
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Estadísticas obtenidas exitosamente",
                    "data" => $stats
                ]);
            } elseif($action === 'by-worker') {
                // Obtener documentos por trabajador
                $worker_id = $_GET['worker_id'] ?? '';
                if(empty($worker_id)) {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "ID de trabajador requerido"
                    ]);
                    break;
                }
                
                $stmt = $document->getByWorker($worker_id);
                $documents = [];
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    // --- INICIO DE CÓDIGO AÑADIDO ---
                    $query_check = "SELECT COUNT(*) as count FROM registros_horas WHERE worker_id = :worker_id AND week_year = :week_year";
                    $stmt_check = $db->prepare($query_check);
                    $stmt_check->bindParam(':worker_id', $row['worker_id']);
                    $stmt_check->bindParam(':week_year', $row['week_year']);
                    $stmt_check->execute();
                    $row_check = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    $has_timecard_data = ($row_check && $row_check['count'] > 0);
                    // --- FIN DE CÓDIGO AÑADIDO ---

                    $documents[] = [
                        'id' => $row['document_id'],
                        'workerId' => $row['worker_id'],
                        'week' => $row['week_year'],
                        'timecard' => $row['timecard_file'] ? [ 'fileName' => $row['timecard_file'], 'fileSize' => $row['timecard_size'], 'uploadedAt' => $row['timecard_uploaded_at'] ] : null,
                        'summary' => $row['summary_file'] ? [ 'fileName' => $row['summary_file'], 'fileSize' => $row['summary_size'], 'uploadedAt' => $row['summary_uploaded_at'] ] : null,
                        'payment' => $row['payment_file'] ? [ 'fileName' => $row['payment_file'], 'fileSize' => $row['payment_size'], 'uploadedAt' => $row['payment_uploaded_at'] ] : null,
                        'uploadedAt' => $row['created_at'],
                        'hasTimecardData' => $has_timecard_data // <-- PROPIEDAD AÑADIDA
                    ];
                }
                
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Documentos obtenidos exitosamente",
                    "data" => $documents
                ]);
            } elseif($action === 'by-week') {
                // Obtener documentos por semana
                $week_year = $_GET['week'] ?? '';
                if(empty($week_year)) {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Semana requerida"
                    ]);
                    break;
                }
                
                $stmt = $document->getByWeek($week_year);
                $documents = [];
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    // --- INICIO DE CÓDIGO AÑADIDO ---
                    $query_check = "SELECT COUNT(*) as count FROM registros_horas WHERE worker_id = :worker_id AND week_year = :week_year";
                    $stmt_check = $db->prepare($query_check);
                    $stmt_check->bindParam(':worker_id', $row['worker_id']);
                    $stmt_check->bindParam(':week_year', $row['week_year']);
                    $stmt_check->execute();
                    $row_check = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    $has_timecard_data = ($row_check && $row_check['count'] > 0);
                    // --- FIN DE CÓDIGO AÑADIDO ---

                    $documents[] = [
                        'id' => $row['document_id'],
                        'workerId' => $row['worker_id'],
                        'workerName' => $row['worker_name'],
                        'workerPosition' => $row['worker_position'],
                        'week' => $row['week_year'],
                        'timecard' => $row['timecard_file'] ? [ 'fileName' => $row['timecard_file'], 'fileSize' => $row['timecard_size'], 'uploadedAt' => $row['timecard_uploaded_at'] ] : null,
                        'summary' => $row['summary_file'] ? [ 'fileName' => $row['summary_file'], 'fileSize' => $row['summary_size'], 'uploadedAt' => $row['summary_uploaded_at'] ] : null,
                        'payment' => $row['payment_file'] ? [ 'fileName' => $row['payment_file'], 'fileSize' => $row['payment_size'], 'uploadedAt' => $row['payment_uploaded_at'] ] : null,
                        'uploadedAt' => $row['created_at'],
                        'hasTimecardData' => $has_timecard_data // <-- PROPIEDAD AÑADIDA
                    ];
                }
                
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Documentos obtenidos exitosamente",
                    "data" => $documents
                ]);
            } elseif($document_id) {
                // Obtener un documento específico
                $document->document_id = $document_id;
                if($document->readOne()) {
                    echo json_encode([
                        "status" => Config::API_SUCCESS,
                        "message" => "Documento encontrado",
                        "data" => [
                            'id' => $document->document_id,
                            'workerId' => $document->worker_id,
                            'week' => $document->week_year,
                            'timecard' => $document->timecard_file ? [
                                'fileName' => $document->timecard_file,
                                'fileSize' => $document->timecard_size,
                                'uploadedAt' => $document->timecard_uploaded_at
                            ] : null,
                            'summary' => $document->summary_file ? [
                                'fileName' => $document->summary_file,
                                'fileSize' => $document->summary_size,
                                'uploadedAt' => $document->summary_uploaded_at
                            ] : null,
                            'payment' => $document->payment_file ? [
                                'fileName' => $document->payment_file,
                                'fileSize' => $document->payment_size,
                                'uploadedAt' => $document->payment_uploaded_at
                            ] : null,
                            'uploadedAt' => $document->created_at
                        ]
                    ]);
                } else {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Documento no encontrado"
                    ]);
                }
            } else {
                // Obtener todos los documentos
                $stmt = $document->read();
                $documents = [];

                while($row = $stmt->fetch(PDO::FETCH_ASSOC)){

                    $documents[] = [
                        'workerId' => $row['worker_id'],
                        'workerName' => $row['worker_name'],
                        'workerPosition' => $row['worker_position'],
                        'week' => $row['week_year'],
                    ];
                }
                

                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Documentos obtenidos exitosamente",
                    "data" => $documents
                ]);
            }
            break;

        case 'POST':
            header("Content-Type: application/json; charset=UTF-8");
            
            if($action === 'upload') {
                // Cargar archivo de documento
                if(!isset($_POST['worker_id']) || !isset($_POST['week']) || !isset($_POST['type'])) {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Parámetros requeridos: worker_id, week, type"
                    ]);
                    break;
                }

                if(!isset($_FILES['file'])) {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Archivo requerido"
                    ]);
                    break;
                }

                $worker_id = $_POST['worker_id'];
                $week_year = $_POST['week'];
                $type = $_POST['type'];
                $file = $_FILES['file'];

                // Buscar o crear registro de documento
                if($document->findOrCreate($worker_id, $week_year)) {
                    // Cargar archivo
                    $result = $document->uploadFile($type, $file);
                    
                    if($result['success']) {
                        echo json_encode([
                            "status" => Config::API_SUCCESS,
                            "message" => $result['message'],
                            "data" => [
                                'documentId' => $document->document_id,
                                'type' => $type,
                                'fileName' => $result['filename'],
                                'fileSize' => $result['size']
                            ]
                        ]);
                    } else {
                        echo json_encode([
                            "status" => Config::API_ERROR,
                            "message" => $result['message']
                        ]);
                    }
                } else {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Error al crear registro de documento"
                    ]);
                }
            } else {
                // Crear nuevo registro de documento (sin archivos)
                $data = json_decode(file_get_contents("php://input"), true);
                
                if(!$data || !isset($data['workerId']) || !isset($data['week'])) {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Datos inválidos o incompletos"
                    ]);
                    break;
                }

                $document->document_id = Config::generateId('D');
                $document->worker_id = $data['workerId'];
                $document->week_year = $data['week'];

                if($document->create()) {
                    echo json_encode([
                        "status" => Config::API_SUCCESS,
                        "message" => "Registro de documento creado exitosamente",
                        "data" => [
                            'id' => $document->document_id,
                            'workerId' => $document->worker_id,
                            'week' => $document->week_year
                        ]
                    ]);
                } else {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Error al crear el registro de documento"
                    ]);
                }
            }
            break;

        case 'DELETE':
            header("Content-Type: application/json; charset=UTF-8");
            
            // Eliminar documento
            if(!$document_id) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "ID de documento requerido"
                ]);
                break;
            }

            $document->document_id = $document_id;
            
            // Verificar que el documento existe
            if(!$document->readOne()) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Documento no encontrado"
                ]);
                break;
            }

            if($document->delete()) {
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Documento eliminado exitosamente"
                ]);
            } else {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Error al eliminar el documento"
                ]);
            }
            break;

        default:
            header("Content-Type: application/json; charset=UTF-8");
            echo json_encode([
                "status" => Config::API_ERROR,
                "message" => "Método no permitido"
            ]);
            break;
    }
} catch(Exception $e) {
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode([
        "status" => Config::API_ERROR,
        "message" => "Error interno del servidor",
        "error" => $e->getMessage()
    ]);
}
?>
