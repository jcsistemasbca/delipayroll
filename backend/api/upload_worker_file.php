<?php
// ----- INICIO DE ARREGLO 1: FORZAR ERRORES -----
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// --------------------------------------------

require_once '../config/database.php';

header('Content-Type: application/json');

// ⭐ CAMBIO: Estructura de respuesta consistente
$response = ['status' => 'error', 'data' => [], 'message' => 'Solicitud no válida'];

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Verificación de la conexión
    if (!$db) {
        throw new Exception('Falló la conexión a la base de datos. Verifique config/database.php');
    }

    $query = "SELECT 
                id, worker_id, office, worker_name,
                document_type, file_name, file_path, uploaded_at
              FROM 
                worker_files"; 
    
    $params = [];
    $where_clauses = [];
    
    // ⭐ CAMBIO: Detectar el método de solicitud
    $request_method = $_SERVER['REQUEST_METHOD'];

    if ($request_method === 'POST') {
        // --- LÓGICA PARA PORTAL DE EMPLEADO (wzoneapp) ---
        $input = json_decode(file_get_contents('php://input'), true);
        $worker_id = $input['worker_id'] ?? null;
        
        if (empty($worker_id)) {
            throw new Exception('No se proporcionó un ID de trabajador (worker_id) en la solicitud POST.');
        }
        
        $where_clauses[] = "worker_id = :worker_id";
        $params[':worker_id'] = $worker_id;
        $response['message'] = 'Archivos del trabajador obtenidos exitosamente.';

    } elseif ($request_method === 'GET') {
        // --- LÓGICA PARA ADMIN PANEL ---
        $office = $_GET['office'] ?? null;
        
        if (!empty($office)) {
            $where_clauses[] = "LOWER(TRIM(office)) = LOWER(TRIM(:office))";
            $params[':office'] = $office;
            $response['message'] = 'Archivos de la oficina obtenidos exitosamente.';
        } else {
            // Admin panel podría llamar sin filtro para ver todo
            $response['message'] = 'Todos los archivos obtenidos (sin filtro).';
        }
        
    } else {
        // Rechazar otros métodos (PUT, DELETE, etc.)
        http_response_code(405); // Method Not Allowed
        throw new Exception("Método de solicitud no soportado: $request_method");
    }

    // Añadir cláusulas WHERE si existen
    if (!empty($where_clauses)) {
        $query .= " WHERE " . implode(' AND ', $where_clauses);
    }

    $query .= " ORDER BY uploaded_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response['status'] = 'success';
    $response['data'] = $files;
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
    if (empty($error_message)) {
        $error_message = "Error desconocido en el script PHP. Revise los logs del servidor.";
    }
    // No sobrescribir el código de respuesta 405 si ya se estableció
    if (http_response_code() === 200) {
        http_response_code(400); // Bad Request (default error)
    }
    $response['status'] = 'error';
    $response['message'] = 'Error de script: ' . $error_message;
}

echo json_encode($response);
?>