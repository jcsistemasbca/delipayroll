<?php
/**
 * Delipayroll Backend - Dashboard API
 * 
 * API REST para obtener estadísticas del dashboard
 */

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// Manejar OPTIONS request para CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
require_once '../classes/Worker.php';
require_once '../classes/Document.php';
require_once '../classes/Manual.php';

// Inicializar base de datos
$database = new Database();
$db = $database->getConnection();

// Inicializar objetos
$worker = new Worker($db);
$document = new Document($db);
$manual = new Manual($db);

// Obtener método de request
$request_method = $_SERVER["REQUEST_METHOD"];

// Obtener parámetros de la URL
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', $path);

$action = null;
$dashboard_index = array_search('dashboard', $path_parts);
if ($dashboard_index !== false && isset($path_parts[$dashboard_index + 1])) {
    $action = $path_parts[$dashboard_index + 1];
}

try {
    if($request_method === 'GET') {
        if($action === 'stats') {
            // Obtener todas las estadísticas
            $worker_stats = $worker->getStats();
            $document_stats = $document->getStats();
            $manual_stats = $manual->getStats();
            
            $stats = [
                'workers' => $worker_stats,
                'documents' => $document_stats,
                'manuals' => $manual_stats,
                'summary' => [
                    'totalWorkers' => $worker_stats['total'],
                    'activeWorkers' => $worker_stats['active'],
                    'pendingDocuments' => $document_stats['pending'],
                    'thisWeekUploads' => $document_stats['this_week'],
                    'lastUpdated' => date('Y-m-d H:i:s')
                ]
            ];
            
            echo json_encode([
                "status" => Config::API_SUCCESS,
                "message" => "Estadísticas obtenidas exitosamente",
                "data" => $stats
            ]);
            
        } elseif($action === 'activity') {
            // Obtener actividad reciente
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            
            $query = "SELECT * FROM activity_log 
                     ORDER BY created_at DESC 
                     LIMIT :limit";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $activities = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $activities[] = [
                    'id' => $row['id'],
                    'type' => $row['activity_type'],
                    'action' => $row['action'],
                    'entityId' => $row['entity_id'],
                    'description' => $row['description'],
                    'metadata' => json_decode($row['metadata'], true),
                    'createdAt' => $row['created_at']
                ];
            }
            
            echo json_encode([
                "status" => Config::API_SUCCESS,
                "message" => "Actividad obtenida exitosamente",
                "data" => $activities
            ]);
            
        } elseif($action === 'summary') {
            // Resumen general del dashboard
            $worker_stats = $worker->getStats();
            $document_stats = $document->getStats();
            
            // Obtener actividad reciente (últimas 5)
            $query = "SELECT * FROM activity_log 
                     ORDER BY created_at DESC 
                     LIMIT 5";
            $stmt = $db->prepare($query);
            $stmt->execute();
            
            $recent_activity = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $recent_activity[] = [
                    'type' => $row['activity_type'],
                    'action' => $row['action'],
                    'description' => $row['description'],
                    'createdAt' => $row['created_at']
                ];
            }
            
            // Obtener manual activo
            $active_manual = null;
            if($manual->getActive()) {
                $active_manual = [
                    'id' => $manual->manual_id,
                    'title' => $manual->title,
                    'fileName' => $manual->file_name,
                    'uploadedAt' => $manual->created_at
                ];
            }
            
            $summary = [
                'stats' => [
                    'totalWorkers' => $worker_stats['total'],
                    'activeWorkers' => $worker_stats['active'],
                    'inactiveWorkers' => $worker_stats['inactive'],
                    'newWorkersThisMonth' => $worker_stats['new_this_month'],
                    'totalDocuments' => $document_stats['total'],
                    'documentsThisWeek' => $document_stats['this_week'],
                    'documentsThisMonth' => $document_stats['this_month'],
                    'pendingDocuments' => $document_stats['pending']
                ],
                'recentActivity' => $recent_activity,
                'activeManual' => $active_manual,
                'systemInfo' => [
                    'currentWeek' => date('Y') . '-W' . str_pad(date('W'), 2, '0', STR_PAD_LEFT),
                    'currentDate' => date('Y-m-d'),
                    'lastUpdated' => date('Y-m-d H:i:s')
                ]
            ];
            
            echo json_encode([
                "status" => Config::API_SUCCESS,
                "message" => "Resumen obtenido exitosamente",
                "data" => $summary
            ]);
            
        } else {
            // Endpoint por defecto - resumen básico
            $worker_stats = $worker->getStats();
            $document_stats = $document->getStats();
            
            $dashboard_data = [
                'totalWorkers' => $worker_stats['total'],
                'activeWorkers' => $worker_stats['active'],
                'pendingDocuments' => $document_stats['pending'],
                'thisWeekUploads' => $document_stats['this_week'],
                'currentWeek' => date('Y') . '-W' . str_pad(date('W'), 2, '0', STR_PAD_LEFT),
                'currentDate' => date('Y-m-d H:i:s')
            ];
            
            echo json_encode([
                "status" => Config::API_SUCCESS,
                "message" => "Datos del dashboard obtenidos exitosamente",
                "data" => $dashboard_data
            ]);
        }
    } else {
        echo json_encode([
            "status" => Config::API_ERROR,
            "message" => "Método no permitido"
        ]);
    }
} catch(Exception $e) {
    echo json_encode([
        "status" => Config::API_ERROR,
        "message" => "Error interno del servidor",
        "error" => $e->getMessage()
    ]);
}
?>
