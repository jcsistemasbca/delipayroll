<?php
/**
 * Delipayroll Backend - Manuals API
 * 
 * API REST para gestión de manuales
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
require_once '../classes/Manual.php';

// Inicializar base de datos
$database = new Database();
$db = $database->getConnection();

// Inicializar objeto Manual
$manual = new Manual($db);

// Obtener método de request
$request_method = $_SERVER["REQUEST_METHOD"];

// Obtener parámetros de la URL
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', $path);

// Buscar ID o acción en la URL
$manual_id = null;
$action = null;

$manuals_index = array_search('manuals', $path_parts);
if ($manuals_index !== false && isset($path_parts[$manuals_index + 1])) {
    $next_part = $path_parts[$manuals_index + 1];
    if ($next_part === 'stats') {
        $action = 'stats';
    } elseif ($next_part === 'active') {
        $action = 'active';
    } elseif ($next_part === 'upload') {
        $action = 'upload';
    } elseif ($next_part === 'download') {
        $action = 'download';
    } else {
        $manual_id = $next_part;
        // Verificar si hay una sub-acción
        if (isset($path_parts[$manuals_index + 2])) {
            $sub_action = $path_parts[$manuals_index + 2];
            if ($sub_action === 'activate') {
                $action = 'activate';
            } elseif ($sub_action === 'download') {
                $action = 'download';
            }
        }
    }
}

try {
    switch($request_method) {
        case 'GET':
            header("Content-Type: application/json; charset=UTF-8");
            
            if($action === 'stats') {
                // Obtener estadísticas
                $stats = $manual->getStats();
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Estadísticas obtenidas exitosamente",
                    "data" => $stats
                ]);
            } elseif($action === 'active') {
                // Obtener manual activo
                if($manual->getActive()) {
                    echo json_encode([
                        "status" => Config::API_SUCCESS,
                        "message" => "Manual activo encontrado",
                        "data" => [
                            'id' => $manual->manual_id,
                            'title' => $manual->title,
                            'description' => $manual->description,
                            'fileName' => $manual->file_name,
                            'fileSize' => $manual->file_size,
                            'isActive' => (bool)$manual->is_active,
                            'uploadedAt' => $manual->created_at
                        ]
                    ]);
                } else {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "No hay manual activo"
                    ]);
                }
            } elseif($action === 'download' && $manual_id) {
                // Descargar manual
                $manual->manual_id = $manual_id;
                if($manual->readOne()) {
                    $result = $manual->download();
                    if(!$result['success']) {
                        header("Content-Type: application/json; charset=UTF-8");
                        echo json_encode([
                            "status" => Config::API_ERROR,
                            "message" => $result['message']
                        ]);
                    }
                    // Si es exitoso, el archivo se envía directamente
                } else {
                    header("Content-Type: application/json; charset=UTF-8");
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Manual no encontrado"
                    ]);
                }
            } elseif($manual_id) {
                // Obtener un manual específico
                $manual->manual_id = $manual_id;
                if($manual->readOne()) {
                    echo json_encode([
                        "status" => Config::API_SUCCESS,
                        "message" => "Manual encontrado",
                        "data" => [
                            'id' => $manual->manual_id,
                            'title' => $manual->title,
                            'description' => $manual->description,
                            'fileName' => $manual->file_name,
                            'fileSize' => $manual->file_size,
                            'isActive' => (bool)$manual->is_active,
                            'uploadedAt' => $manual->created_at,
                            'updatedAt' => $manual->updated_at
                        ]
                    ]);
                } else {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Manual no encontrado"
                    ]);
                }
            } else {
                // Obtener todos los manuales
                $stmt = $manual->read();
                $manuals = [];
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $manuals[] = [
                        'id' => $row['manual_id'],
                        'title' => $row['title'],
                        'description' => $row['description'],
                        'fileName' => $row['file_name'],
                        'fileSize' => $row['file_size'],
                        'isActive' => (bool)$row['is_active'],
                        'uploadedAt' => $row['created_at'],
                        'updatedAt' => $row['updated_at']
                    ];
                }
                
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Manuales obtenidos exitosamente",
                    "data" => $manuals
                ]);
            }
            break;

        case 'POST':
            header("Content-Type: application/json; charset=UTF-8");
            
            if($action === 'upload') {
                // Cargar manual con archivo
                if(!isset($_POST['title'])) {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Título requerido"
                    ]);
                    break;
                }

                if(!isset($_FILES['file'])) {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Archivo PDF requerido"
                    ]);
                    break;
                }

                $manual->manual_id = Config::generateId('M');
                $manual->title = $_POST['title'];
                $manual->description = $_POST['description'] ?? '';
                $manual->is_active = isset($_POST['is_active']) ? (bool)$_POST['is_active'] : true;

                // Validar datos
                $errors = $manual->validate();
                if(!empty($errors)) {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Errores de validación",
                        "errors" => $errors
                    ]);
                    break;
                }

                $file = $_FILES['file'];
                $result = $manual->upload($file);
                
                if($result['success']) {
                    echo json_encode([
                        "status" => Config::API_SUCCESS,
                        "message" => $result['message'],
                        "data" => [
                            'id' => $result['manual_id'],
                            'title' => $manual->title,
                            'fileName' => $result['filename']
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
                    "message" => "Acción no válida. Use /upload para cargar manuales"
                ]);
            }
            break;

        case 'PUT':
            header("Content-Type: application/json; charset=UTF-8");
            
            if($action === 'activate' && $manual_id) {
                // Activar manual
                $manual->manual_id = $manual_id;
                
                // Verificar que el manual existe
                if(!$manual->readOne()) {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Manual no encontrado"
                    ]);
                    break;
                }

                if($manual->activate()) {
                    echo json_encode([
                        "status" => Config::API_SUCCESS,
                        "message" => "Manual activado exitosamente",
                        "data" => [
                            'id' => $manual->manual_id,
                            'title' => $manual->title,
                            'isActive' => true
                        ]
                    ]);
                } else {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Error al activar el manual"
                    ]);
                }
            } else {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Acción no válida"
                ]);
            }
            break;

        case 'DELETE':
            header("Content-Type: application/json; charset=UTF-8");
            
            // Eliminar manual
            if(!$manual_id) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "ID de manual requerido"
                ]);
                break;
            }

            $manual->manual_id = $manual_id;
            
            // Verificar que el manual existe
            if(!$manual->readOne()) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Manual no encontrado"
                ]);
                break;
            }

            if($manual->delete()) {
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Manual eliminado exitosamente"
                ]);
            } else {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Error al eliminar el manual"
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
