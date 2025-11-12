<?php
/**
 * API: Subir Archivos de Trabajadores
 * Path: /backend/api/upload_worker_file.php
 * Método: POST (multipart/form-data)
 * 
 * Parámetros:
 *   - worker_id (int, requerido): ID del trabajador
 *   - office (string, requerido): Oficina del trabajador
 *   - worker_name (string, requerido): Nombre del trabajador
 *   - document_type (string, requerido): Tipo de documento
 *   - file (file, requerido): Archivo a subir (PDF, JPG, PNG, etc.)
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config/database.php';

header('Content-Type: application/json');

$response = [
    'status' => 'error',
    'message' => 'Error al subir el archivo',
    'data' => null
];

try {
    // Validar método POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método de solicitud no válido. Use POST.');
    }

    // Obtener parámetros
    $worker_id = $_POST['worker_id'] ?? null;
    $office = $_POST['office'] ?? null;
    $worker_name = $_POST['worker_name'] ?? null;
    $document_type = $_POST['document_type'] ?? null;

    // Validar parámetros requeridos
    if (empty($worker_id)) {
        throw new Exception('El campo "worker_id" es requerido.');
    }
    if (empty($office)) {
        throw new Exception('El campo "office" es requerido.');
    }
    if (empty($worker_name)) {
        throw new Exception('El campo "worker_name" es requerido.');
    }
    if (empty($document_type)) {
        throw new Exception('El campo "document_type" es requerido.');
    }
    if (empty($_FILES['file'])) {
        throw new Exception('No se proporcionó ningún archivo.');
    }

    // Validar archivo
    $file = $_FILES['file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo permitido por php.ini',
            UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo del formulario',
            UPLOAD_ERR_PARTIAL => 'El archivo se subió parcialmente',
            UPLOAD_ERR_NO_FILE => 'No se subió ningún archivo',
            UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal',
            UPLOAD_ERR_CANT_WRITE => 'No se puede escribir el archivo en disco',
            UPLOAD_ERR_EXTENSION => 'Una extensión de PHP bloqueó la subida del archivo'
        ];
        throw new Exception($error_messages[$file['error']] ?? 'Error desconocido al subir el archivo');
    }

    // Validar tipo MIME
    $allowed_mimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime_type, $allowed_mimes)) {
        throw new Exception("Tipo de archivo no permitido. MIME: $mime_type. Solo se aceptan PDF, JPG y PNG.");
    }

    // Validar tamaño (máximo 10MB)
    $max_size = 10 * 1024 * 1024; // 10MB
    if ($file['size'] > $max_size) {
        throw new Exception('El archivo excede el tamaño máximo permitido de 10MB.');
    }

    // Crear carpeta de uploads si no existe
    $uploads_dir = __DIR__ . '/../uploads/worker_files';
    if (!is_dir($uploads_dir)) {
        if (!mkdir($uploads_dir, 0755, true)) {
            throw new Exception('No se pudo crear el directorio de subidas.');
        }
    }

    // Generar nombre único para el archivo
    $original_filename = basename($file['name']);
    $file_extension = pathinfo($original_filename, PATHINFO_EXTENSION);
    $safe_filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $original_filename);
    $unique_filename = time() . '_' . uniqid() . '_' . $safe_filename;
    $file_path = $uploads_dir . '/' . $unique_filename;
    $file_link = 'uploads/worker_files/' . $unique_filename;

    // Mover archivo subido
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        throw new Exception('No se pudo guardar el archivo en el servidor.');
    }

    // Conectar a base de datos
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        unlink($file_path); // Eliminar archivo si no se puede guardar en BD
        throw new Exception('Falló la conexión a la base de datos.');
    }

    // Guardar en base de datos
    $query = "INSERT INTO worker_files 
              (worker_id, office, worker_name, document_type, file_name, file_path, uploaded_at)
              VALUES
              (:worker_id, :office, :worker_name, :document_type, :file_name, :file_path, NOW())";

    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':worker_id', $worker_id, PDO::PARAM_INT);
    $stmt->bindParam(':office', $office, PDO::PARAM_STR);
    $stmt->bindParam(':worker_name', $worker_name, PDO::PARAM_STR);
    $stmt->bindParam(':document_type', $document_type, PDO::PARAM_STR);
    $stmt->bindParam(':file_name', $safe_filename, PDO::PARAM_STR);
    $stmt->bindParam(':file_path', $file_link, PDO::PARAM_STR);

    if (!$stmt->execute()) {
        unlink($file_path); // Eliminar archivo si no se puede guardar en BD
        throw new Exception('No se pudo guardar el registro en la base de datos.');
    }

    // Respuesta exitosa
    $response['status'] = 'success';
    $response['message'] = 'Archivo subido correctamente.';
    $response['data'] = [
        'file_id' => $db->lastInsertId(),
        'file_name' => $safe_filename,
        'file_path' => $file_link,
        'document_type' => $document_type,
        'worker_id' => $worker_id
    ];

} catch (Exception $e) {
    http_response_code(400);
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>