<?php
require_once '../config/database.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => ''];

// Obtenemos los datos enviados como JSON
$data = json_decode(file_get_contents('php://input'), true);
$file_id = $data['id'] ?? null;

if (empty($file_id)) {
    $response['message'] = 'ID de archivo no proporcionado.';
    echo json_encode($response);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // 1. Obtener la ruta del archivo ANTES de borrar el registro
    $query_select = "SELECT file_path FROM worker_files WHERE id = :id";
    $stmt_select = $db->prepare($query_select);
    $stmt_select->bindParam(':id', $file_id);
    $stmt_select->execute();
    $row = $stmt_select->fetch(PDO::FETCH_ASSOC);
    
    if (!$row) {
        throw new Exception('Archivo no encontrado en la base de datos.');
    }
    
    $relative_path = $row['file_path'];
    // Construimos la ruta física real desde la ubicación de este script
    $physical_path = __DIR__ . '/../../' . $relative_path;

    // 2. Eliminar el registro de la base de datos
    $query_delete = "DELETE FROM worker_files WHERE id = :id";
    $stmt_delete = $db->prepare($query_delete);
    $stmt_delete->bindParam(':id', $file_id);
    
    if ($stmt_delete->execute()) {
        // 3. Si la BD fue exitosa, eliminar el archivo físico
        if (file_exists($physical_path)) {
            unlink($physical_path);
        }
        $response['success'] = true;
        $response['status'] = 'success';
        $response['message'] = 'Documento eliminado exitosamente.';
    } else {
        throw new Exception('Error al eliminar el registro de la base de datos.');
    }

} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>