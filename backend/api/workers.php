<?php
/**
 * Delipayroll Backend - Workers API
 * 
 * API REST para gestión de trabajadores
 */

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// Manejar OPTIONS request para CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
require_once '../classes/Worker.php';

// Inicializar base de datos y crear tablas si no existen
$database = new Database();
$database->createDatabase();
$db = $database->getConnection();

// Inicializar objeto Worker
$worker = new Worker($db);

// Obtener método de request
$request_method = $_SERVER["REQUEST_METHOD"];

// Obtener parámetros de la URL
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', $path);

// Buscar ID en la URL (último segmento que no sea 'workers')
$worker_id = null;
$action = null;

$workers_index = array_search('workers', $path_parts);
if ($workers_index !== false && isset($path_parts[$workers_index + 1])) {
    $next_part = $path_parts[$workers_index + 1];
    if ($next_part === 'stats') {
        $action = 'stats';
    } elseif ($next_part === 'active') {
        $action = 'active';
    } elseif ($next_part === 'search') {
        $action = 'search';
    } else {
        $worker_id = $next_part;
    }
}

try {
    switch($request_method) {
        case 'GET':
            if($action === 'stats') {
                // Obtener estadísticas
                $stats = $worker->getStats();
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Estadísticas obtenidas exitosamente",
                    "data" => $stats
                ]);
            } elseif($action === 'active') {
                // Obtener trabajadores activos
                $stmt = $worker->getActive();
                $workers = [];
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $workers[] = [
                        'id' => $row['worker_id'],
                        'name' => $row['name'],
                        'document' => $row['document'],
                        'type_contract' => $row['type_contract'],
                        'position' => $row['position'],
                        'phone' => $row['phone'],
                        'status' => $row['status']
                    ];
                }
                
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Trabajadores activos obtenidos exitosamente",
                    "data" => $workers
                ]);
            } elseif($action === 'search') {
                // Buscar trabajadores
                $keywords = $_GET['q'] ?? '';
                if(empty($keywords)) {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Parámetro de búsqueda requerido"
                    ]);
                    break;
                }
                
                $stmt = $worker->search($keywords);
                $workers = [];
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $workers[] = [
                        'id' => $row['worker_id'],
                        'name' => $row['name'],
                        'document' => $row['document'],
                        'address' => $row['address'],
                        'phone' => $row['phone'],
                        'email' => $row['email'],
                        'birthdate' => $row['birthdate'],
                        'type_contract' => $row['type_contract'],
                        'position' => $row['position'],
                        'startDate' => $row['start_date'],
                        'emergencyContact' => $row['emergency_contact'],
                        'additionalInfo' => $row['additional_info'],
                        'status' => $row['status'],
                        'createdAt' => $row['created_at'],
                        'updatedAt' => $row['updated_at'],
                        'contract_status' => $row['contract_status'] ?? 'Sin firmar',
                        'contract_file_name' => $row['contract_file_name']
                    ];
                }
                
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Búsqueda completada",
                    "data" => $workers
                ]);
            } elseif($worker_id) {
                // Obtener un trabajador específico
                $worker->worker_id = $worker_id;
                if($worker->readOne()) {
                    echo json_encode([
                        "status" => Config::API_SUCCESS,
                        "message" => "Trabajador encontrado",
                        "data" => [
                            'id' => $worker->worker_id,
                            'name' => $worker->name,
                            'document' => $worker->document,
                            'address' => $worker->address,
                            'phone' => $worker->phone,
                            'email' => $worker->email,
                            'birthdate' => $worker->birthdate,
                            'type_contract' => $worker->type_contract,
                            'position' => $worker->position,
                            'startDate' => $worker->start_date,
                            'hourly_rate' => $worker->hourly_rate,
                            'overtime_rate' => $worker->overtime_rate,
                            'emergencyContact' => $worker->emergency_contact,
                            'additionalInfo' => $worker->additional_info,
                            'status' => $worker->status,
                            'createdAt' => $worker->created_at,
                            'updatedAt' => $worker->updated_at
                        ]
                    ]);
                } else {
                    echo json_encode([
                        "status" => Config::API_ERROR,
                        "message" => "Trabajador no encontrado"
                    ]);
                }
            } else {
                // Obtener todos los trabajadores
                $stmt = $worker->read();
                $workers = [];

                

                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

                    $id_worker = $row['worker_id'];

                    //verifica si tiene contrato firmado en la tabla contracts
                    $query = "SELECT c.status FROM contracts c WHERE c.worker_id = :worker_id LIMIT 1";
                    $stmt_contract = $db->prepare($query);
                    $stmt_contract->bindParam(':worker_id', $id_worker);
                    $stmt_contract->execute();

                    $contract = $stmt_contract->fetch(PDO::FETCH_ASSOC);
                    if($contract && $contract['status'] === 'Firmado') {
                        $estadocontrato = 'Firmado';
                        $firmaTrabajador = $contract['firma'] ?? '';
                        $fechaFirma = $contract['created_at'] ?? '';
                    } else {
                        $estadocontrato = 'Sin firmar';
                        $firmaTrabajador = '';
                        $fechaFirma = '';
                    }

                    //verifica si tiene contrato firmado en la tabla contracts
                    $queryp = "SELECT c.status FROM contracts c WHERE c.worker_id = :worker_id LIMIT 1";
                    $stmt_progseg = $db->prepare($queryp);
                    $stmt_progseg->bindParam(':worker_id', $id_worker);
                    $stmt_progseg->execute();

                    $progseg = $stmt_progseg->fetch(PDO::FETCH_ASSOC);
                    if($progseg && $progseg['status'] === 'Firmado') {
                        $estadoprogseg = 'Firmado';
                        $firmaTrabajador = $progseg['firma'] ?? '';
                        $fechaFirma = $progseg['created_at'] ?? '';
                    } else {
                        $estadoprogseg = 'Sin firmar';
                        $firmaTrabajador = '';
                        $fechaFirma = '';
                    }

                    $workers[] = [
                        'id' => $row['worker_id'],
                        'name' => $row['name'],
                        'document' => $row['document'],
                        'address' => $row['address'],
                        'phone' => $row['phone'],
                        'email' => $row['email'],
                        'birthdate' => $row['birthdate'],
                        'type_contract' => $row['type_contract'],
                        'position' => $row['position'],
                        'startDate' => $row['start_date'],
                        'hourly_rate' => $row['hourly_rate'],
                        'overtime_rate' => $row['overtime_rate'],
                        'office' => $row['office'],
                        'emergencyContact' => $row['emergency_contact'],
                        'additionalInfo' => $row['additional_info'],
                        'status' => $row['status'],
                        'contract_status' => $estadocontrato,
                        'progseg_status' => $estadoprogseg,
                        'firmaTrabajador' => $firmaTrabajador,
                        'fechaFirma' => $fechaFirma,
                        'createdAt' => $row['created_at'],
                        'updatedAt' => $row['updated_at']
                    ];
                }
                
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Trabajadores obtenidos exitosamente",
                    "data" => $workers
                ]);
            }
            break;

        case 'POST':
            // Crear nuevo trabajador
            $data = json_decode(file_get_contents("php://input"), true);
            
            if(!$data) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Datos inválidos"
                ]);
                break;
            }

            // Generar ID único
            $worker->worker_id = Config::generateId('W');
            $worker->name = $data['name'] ?? '';
            $worker->document = $data['document'] ?? '';
            $worker->address = $data['address'] ?? '';
            $worker->phone = $data['phone'] ?? '';
            $worker->email = $data['email'] ?? '';
            $worker->birthdate = $data['birthdate'] ?? '';
            $worker->type_contract = $data['type_contract'] ?? '';
            $worker->position = $data['position'] ?? '';
            $worker->start_date = $data['start_date'] ?? '';
            $worker->office = $data['office'] ?? 'Dallas';
            $worker->emergency_contact = $data['emergencyContact'] ?? '';
            $worker->additional_info = $data['additionalInfo'] ?? '';
            $worker->status = $data['status'] ?? 'active';
            $worker->hourly_rate = $data['hourly_rate'] ?? 0.00;
            $worker->overtime_rate = $data['overtime_rate'] ?? 0.00;
            

            // Validar datos
            $errors = $worker->validate();
            if(!empty($errors)) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Errores de validación",
                    "errors" => $errors
                ]);
                break;
            }

            if($worker->create()) {
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Trabajador creado exitosamente",
                    "data" => [
                        'id' => $worker->worker_id,
                        'name' => $worker->name,
                        'position' => $worker->position
                    ]
                ]);
            } else {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Error al crear el trabajador"
                ]);
            }
            break;

        case 'PUT':
            // Actualizar trabajador
            if(!$worker_id) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "ID de trabajador requerido"
                ]);
                break;
            }

            $data = json_decode(file_get_contents("php://input"), true);
            
            if(!$data) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Datos inválidos"
                ]);
                break;
            }

            $worker->worker_id = $worker_id;
            
            // Verificar que el trabajador existe
            if(!$worker->readOne()) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Trabajador no encontrado"
                ]);
                break;
            }

            // Actualizar propiedades
            $worker->name = $data['name'] ?? $worker->name;
            $worker->document = $data['document'] ?? $worker->document;
            $worker->address = $data['address'] ?? $worker->address;
            $worker->phone = $data['phone'] ?? $worker->phone;
            $worker->email = $data['email'] ?? $worker->email;
            $worker->birthdate = $data['birthdate'] ?? $worker->birthdate;
            $worker->type_contract = $data['type_contract'] ?? $worker->type_contract; 
            $worker->position = $data['position'] ?? $worker->position;
            $worker->start_date = $data['startDate'] ?? $worker->start_date;
            $worker->office = $data['office'] ?? $worker->office;
            $worker->emergency_contact = $data['emergencyContact'] ?? $worker->emergency_contact;
            $worker->additional_info = $data['additionalInfo'] ?? $worker->additional_info;
            $worker->status = $data['status'] ?? $worker->status;

            $worker->hourly_rate = $data['hourly_rate'];
            $worker->overtime_rate = $data['overtime_rate'];
            

            // Validar datos
            $errors = $worker->validate();
            if(!empty($errors)) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Errores de validación",
                    "errors" => $errors
                ]);
                break;
            }

            if($worker->update()) {
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Trabajador actualizado exitosamente",
                    "data" => [
                        'id' => $worker->worker_id,
                        'name' => $worker->name,
                        'position' => $worker->position
                    ]
                ]);
            } else {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Error al actualizar el trabajador"
                ]);
            }
            break;

        case 'DELETE':
            // Eliminar trabajador
            if(!$worker_id) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "ID de trabajador requerido"
                ]);
                break;
            }

            $worker->worker_id = $worker_id;
            
            // Verificar que el trabajador existe
            if(!$worker->readOne()) {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Trabajador no encontrado"
                ]);
                break;
            }

            if($worker->delete()) {
                echo json_encode([
                    "status" => Config::API_SUCCESS,
                    "message" => "Trabajador eliminado exitosamente"
                ]);
            } else {
                echo json_encode([
                    "status" => Config::API_ERROR,
                    "message" => "Error al eliminar el trabajador"
                ]);
            }
            break;

        default:
            echo json_encode([
                "status" => Config::API_ERROR,
                "message" => "Método no permitido"
            ]);
            break;
    }
} catch(Exception $e) {
    echo json_encode([
        "status" => Config::API_ERROR,
        "message" => "Error interno del servidor",
        "error" => $e->getMessage()
    ]);
}
?>
