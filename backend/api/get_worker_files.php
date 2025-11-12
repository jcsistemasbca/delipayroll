<?php
// ----- INICIO DE ARREGLO 1: FORZAR ERRORES -----
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// --------------------------------------------

require_once '../config/database.php';

header('Content-Type: application/json');

// ⭐ CAMBIO: Usar estructura consistente con api_v5.js
$response = ['status' => 'error', 'data' => [], 'message' => ''];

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

    // ⭐ MEJORA: Reactivar filtro por oficina (comentado en tu código)
    $office = $_GET['office'] ?? null;
    if (!empty($office)) {
        $query .= " WHERE LOWER(TRIM(office)) = LOWER(TRIM(:office))";
        $params[':office'] = $office;
    }

    $query .= " ORDER BY uploaded_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ⭐ CAMBIO: Usar 'status' en lugar de 'success'
    $response['status'] = 'success';
    $response['data'] = $files;
    $response['message'] = 'Archivos obtenidos exitosamente.';
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
    if (empty($error_message)) {
        $error_message = "Error desconocido en el script PHP. Revise los logs del servidor.";
    }
    $response['status'] = 'error';
    $response['message'] = 'Error de script: ' . $error_message;
}

echo json_encode($response);
?>