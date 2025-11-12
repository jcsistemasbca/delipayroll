<?php
// Activar errores para debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config/database.php';
header('Content-Type: application/json');

// ⭐ CAMBIO: Usar estructura consistente (status en lugar de success)
$response = ['status' => 'error', 'message' => 'Error desconocido.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    
    // 1. Obtenemos los campos
    $worker_id = $_POST['worker_id'] ?? null;
    $document_type = $_POST['document_type'] ?? 'Sin categoría';
    $office = $_POST['office'] ?? null;
    $worker_name = $_POST['worker_name'] ?? null;

    // Validación de datos requeridos
    if (empty($worker_id) || empty($office) || empty($worker_name)) {
        $response['message'] = 'Faltan datos del trabajador o la oficina.';
        echo json_encode($response);
        exit;
    }

    $file = $_FILES['file'];
    
    // ⭐ ARREGLO 1: Manejo completo de errores de archivo
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo permitido por PHP.',
            UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo del formulario.',
            UPLOAD_ERR_PARTIAL => 'El archivo fue subido parcialmente.',
            UPLOAD_ERR_NO_FILE => 'No se subió ningún archivo.',
            UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal.',
            UPLOAD_ERR_CANT_WRITE => 'Error al escribir el archivo en disco.',
            UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la subida.',
        ];
        
        $response['message'] = $error_messages[$file['error']] ?? 'Error desconocido al subir archivo.';
        echo json_encode($response);
        exit;
    }

    // ⭐ ARREGLO 2: Validar que el archivo existe y tiene tamaño
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        $response['message'] = 'No se recibió el archivo correctamente.';
        echo json_encode($response);
        exit;
    }

    if ($file['size'] === 0) {
        $response['message'] = 'El archivo está vacío.';
        echo json_encode($response);
        exit;
    }

    // ⭐ ARREGLO 3: Validar extensiones permitidas
    $original_name = basename($file['name']);
    $file_extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
    
    if (!in_array($file_extension, $allowed_extensions)) {
        $response['message'] = 'Extensión no permitida. Solo: ' . implode(', ', $allowed_extensions);
        echo json_encode($response);
        exit;
    }

    // Generar nombre seguro
    $safe_filename = uniqid('cert_', true) . '.' . $file_extension;
    
    // ⭐ ARREGLO 4: Ruta absoluta correcta (usar realpath del directorio padre)
    $base_dir = realpath(__DIR__ . '/../../');
    $upload_dir = $base_dir . '/uploads/worker_files/' . $worker_id . '/';
    
    // Crear directorio si no existe
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            $response['message'] = 'No se pudo crear el directorio de destino.';
            echo json_encode($response);
            exit;
        }
    }
    
    // ⭐ ARREGLO 5: Verificar permisos de escritura
    if (!is_writable($upload_dir)) {
        $response['message'] = 'El directorio no tiene permisos de escritura: ' . $upload_dir;
        echo json_encode($response);
        exit;
    }
    
    $file_path = $upload_dir . $safe_filename;
    $relative_path =  '../uploads/worker_files/' . $worker_id . '/' . $safe_filename;

    // ⭐ ARREGLO 6: Mover archivo con validación detallada
    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        
        // ⭐ ARREGLO 7: Verificar que el archivo realmente se guardó
        if (!file_exists($file_path)) {
            $response['message'] = 'El archivo no se encontró después de moverlo.';
            echo json_encode($response);
            exit;
        }
        
        try {
            $database = new Database();
            $db = $database->getConnection();

            if (!$db) {
                throw new Exception('No se pudo conectar a la base de datos.');
            }

            // Insertar en la base de datos
            $query = "INSERT INTO worker_files 
                      (worker_id, office, worker_name, document_type, file_name, file_path) 
                      VALUES (:worker_id, :office, :worker_name, :doc_type, :file_name, :file_path)";
            
            $stmt = $db->prepare($query);
            
            $stmt->bindParam(':worker_id', $worker_id);
            $stmt->bindParam(':office', $office);
            $stmt->bindParam(':worker_name', $worker_name);
            $stmt->bindParam(':doc_type', $document_type);
            $stmt->bindParam(':file_name', $original_name);
            $stmt->bindParam(':file_path', $relative_path);

            if ($stmt->execute()) {
                // ⭐ CAMBIO: Usar 'status' en lugar de 'success'
                $response['status'] = 'success';
                $response['message'] = 'Archivo subido y registrado exitosamente.';
                $response['data'] = [
                    'file_name' => $original_name,
                    'file_path' => $relative_path,
                    'file_size' => $file['size']
                ];
            } else {
                // Si falla la BD, eliminar el archivo físico
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
                $response['message'] = 'Archivo guardado, pero error al registrar en BD: ' . implode(', ', $stmt->errorInfo());
            }
        } catch (Exception $e) {
            // Si hay error de BD, eliminar el archivo físico
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $response['message'] = 'Error de base de datos: ' . $e->getMessage();
        }
    } else {
        // ⭐ ARREGLO 8: Diagnosticar por qué falló move_uploaded_file
        $error_details = error_get_last();
        $error_message = 'Error al mover el archivo subido. ';
        
        if ($error_details) {
            $error_message .= 'Detalle: ' . $error_details['message'];
        }
        
        $error_message .= ' | Origen: ' . $file['tmp_name'] . ' | Destino: ' . $file_path;
        
        $response['message'] = $error_message;
    }
} else {
    $response['message'] = 'Método no permitido o archivo no enviado. Método: ' . $_SERVER['REQUEST_METHOD'];
    
    // Debug adicional
    if (empty($_FILES)) {
        $response['message'] .= ' | No se recibieron archivos en $_FILES';
    }
}

echo json_encode($response);
?>