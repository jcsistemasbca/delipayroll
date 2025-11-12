<?php
/**
 * Delipayroll Backend - Manual Class
 * 
 * Clase para manejar operaciones CRUD de manuales
 */

require_once '../config/database.php';

class Manual {
    private $conn;
    private $table_name = "manuals";

    // Propiedades del manual
    public $id;
    public $manual_id;
    public $title;
    public $description;
    public $file_name;
    public $file_size;
    public $file_path;
    public $is_active;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Crear un nuevo manual
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET manual_id=:manual_id, title=:title, description=:description,
                     file_name=:file_name, file_size=:file_size, file_path=:file_path,
                     is_active=:is_active";

        $stmt = $this->conn->prepare($query);

        // Limpiar datos
        $this->manual_id = htmlspecialchars(strip_tags($this->manual_id));
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->file_name = htmlspecialchars(strip_tags($this->file_name));
        $this->file_path = htmlspecialchars(strip_tags($this->file_path));

        // Vincular valores
        $stmt->bindParam(":manual_id", $this->manual_id);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":file_name", $this->file_name);
        $stmt->bindParam(":file_size", $this->file_size);
        $stmt->bindParam(":file_path", $this->file_path);
        $stmt->bindParam(":is_active", $this->is_active);

        if($stmt->execute()) {
            $this->logActivity('create', 'Manual creado: ' . $this->title);
            return true;
        }

        return false;
    }

    /**
     * Leer todos los manuales
     */
    public function read() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Leer un manual específico
     */
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE manual_id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->manual_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->id = $row['id'];
            $this->manual_id = $row['manual_id'];
            $this->title = $row['title'];
            $this->description = $row['description'];
            $this->file_name = $row['file_name'];
            $this->file_size = $row['file_size'];
            $this->file_path = $row['file_path'];
            $this->is_active = $row['is_active'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }

        return false;
    }

    /**
     * Obtener manual activo
     */
    public function getActive() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE is_active = 1 LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->id = $row['id'];
            $this->manual_id = $row['manual_id'];
            $this->title = $row['title'];
            $this->description = $row['description'];
            $this->file_name = $row['file_name'];
            $this->file_size = $row['file_size'];
            $this->file_path = $row['file_path'];
            $this->is_active = $row['is_active'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }

        return false;
    }

    /**
     * Cargar manual con archivo
     */
    public function upload($file) {
        // Validar archivo
        $validation = $this->validateFile($file);
        if(!$validation['success']) {
            return $validation;
        }

        // Generar nombre único para el archivo
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_filename = 'manual_' . time() . '_' . mt_rand(1000, 9999) . '.' . $file_extension;
        $upload_path = Config::MANUALS_PATH . $new_filename;

        // Crear directorio si no existe
        if(!is_dir(Config::MANUALS_PATH)) {
            mkdir(Config::MANUALS_PATH, 0755, true);
        }

        // Mover archivo
        if(move_uploaded_file($file['tmp_name'], $upload_path)) {
            // Desactivar manual anterior si este será activo
            if($this->is_active) {
                $this->deactivateAll();
            }

            // Configurar propiedades del archivo
            $this->file_name = $new_filename;
            $this->file_size = $file['size'];
            $this->file_path = $upload_path;

            // Crear registro en base de datos
            if($this->create()) {
                return [
                    'success' => true,
                    'message' => 'Manual cargado exitosamente',
                    'manual_id' => $this->manual_id,
                    'filename' => $new_filename
                ];
            } else {
                // Si falla la inserción, eliminar archivo
                unlink($upload_path);
                return ['success' => false, 'message' => 'Error al guardar en base de datos'];
            }
        }

        return ['success' => false, 'message' => 'Error al cargar el archivo'];
    }

    /**
     * Activar manual (desactivar los demás)
     */
    public function activate() {
        // Primero desactivar todos
        $this->deactivateAll();

        // Luego activar este
        $query = "UPDATE " . $this->table_name . " SET is_active = 1 WHERE manual_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->manual_id);

        if($stmt->execute()) {
            $this->is_active = 1;
            $this->logActivity('update', 'Manual activado: ' . $this->title);
            return true;
        }

        return false;
    }

    /**
     * Desactivar todos los manuales
     */
    private function deactivateAll() {
        $query = "UPDATE " . $this->table_name . " SET is_active = 0";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
    }

    /**
     * Eliminar manual
     */
    public function delete() {
        // Eliminar archivo físico
        if($this->file_path && file_exists($this->file_path)) {
            unlink($this->file_path);
        }

        $query = "DELETE FROM " . $this->table_name . " WHERE manual_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->manual_id);

        if($stmt->execute()) {
            $this->logActivity('delete', 'Manual eliminado: ' . $this->title);
            return true;
        }

        return false;
    }

    /**
     * Descargar manual
     */
    public function download() {
        if(!$this->file_path || !file_exists($this->file_path)) {
            return ['success' => false, 'message' => 'Archivo no encontrado'];
        }

        // Headers para descarga
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $this->file_name . '"');
        header('Content-Length: ' . filesize($this->file_path));
        header('Cache-Control: private');
        header('Pragma: private');

        // Enviar archivo
        readfile($this->file_path);
        
        // Registrar descarga
        $this->logActivity('download', 'Manual descargado: ' . $this->title);
        
        return ['success' => true];
    }

    /**
     * Obtener estadísticas de manuales
     */
    public function getStats() {
        $stats = [];
        
        // Total manuales
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Manual activo
        $query = "SELECT COUNT(*) as active FROM " . $this->table_name . " WHERE is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['active'] = $stmt->fetch(PDO::FETCH_ASSOC)['active'];
        
        // Manuales este mes
        $query = "SELECT COUNT(*) as this_month FROM " . $this->table_name . " 
                 WHERE DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['this_month'] = $stmt->fetch(PDO::FETCH_ASSOC)['this_month'];
        
        return $stats;
    }

    /**
     * Validar datos del manual
     */
    public function validate() {
        $errors = [];

        if(empty($this->title)) {
            $errors[] = "El título es requerido";
        }

        if(strlen($this->title) > 255) {
            $errors[] = "El título no puede exceder 255 caracteres";
        }

        if(!empty($this->description) && strlen($this->description) > 1000) {
            $errors[] = "La descripción no puede exceder 1000 caracteres";
        }

        return $errors;
    }

    /**
     * Validar archivo
     */
    private function validateFile($file) {
        if($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Error en la carga del archivo'];
        }

        if($file['size'] > Config::MAX_FILE_SIZE) {
            return ['success' => false, 'message' => 'El archivo excede el tamaño máximo permitido'];
        }

        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if(!in_array($file_extension, Config::ALLOWED_EXTENSIONS)) {
            return ['success' => false, 'message' => 'Tipo de archivo no permitido. Solo se permiten archivos PDF'];
        }

        // Verificar que es realmente un PDF
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if($mime_type !== 'application/pdf') {
            return ['success' => false, 'message' => 'El archivo no es un PDF válido'];
        }

        return ['success' => true];
    }

    /**
     * Registrar actividad
     */
    private function logActivity($action, $description) {
        $query = "INSERT INTO activity_log 
                 SET activity_type='manual', action=:action, entity_id=:entity_id, 
                     description=:description, metadata=:metadata";
        
        $stmt = $this->conn->prepare($query);
        
        $metadata = json_encode([
            'manual_id' => $this->manual_id,
            'title' => $this->title,
            'file_name' => $this->file_name
        ]);
        
        $stmt->bindParam(":action", $action);
        $stmt->bindParam(":entity_id", $this->manual_id);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":metadata", $metadata);
        
        $stmt->execute();
    }
}
?>
