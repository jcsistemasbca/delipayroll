<?php
/**
 * Delipayroll Backend - Document Class
 * 
 * Clase para manejar operaciones CRUD de documentos
 */

require_once '../config/database.php';

class Document {
    private $conn;
    private $table_name = "documents";

    // Propiedades del documento
    public $id;
    public $document_id;
    public $worker_id;
    public $week_year;
    public $timecard_file;
    public $timecard_size;
    public $timecard_uploaded_at;
    public $summary_file;
    public $summary_size;
    public $summary_uploaded_at;
    public $payment_file;
    public $payment_size;
    public $payment_uploaded_at;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Crear un nuevo registro de documento
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET document_id=:document_id, worker_id=:worker_id, week_year=:week_year";

        $stmt = $this->conn->prepare($query);

        // Limpiar datos
        $this->document_id = htmlspecialchars(strip_tags($this->document_id));
        $this->worker_id = htmlspecialchars(strip_tags($this->worker_id));
        $this->week_year = htmlspecialchars(strip_tags($this->week_year));

        // Vincular valores
        $stmt->bindParam(":document_id", $this->document_id);
        $stmt->bindParam(":worker_id", $this->worker_id);
        $stmt->bindParam(":week_year", $this->week_year);

        if($stmt->execute()) {
            $this->logActivity('create', 'Registro de documento creado para semana ' . $this->week_year);
            return true;
        }

        return false;
    }

    /**
     * Leer todos los documentos con información del trabajador
     */
    public function read() {
        $query = "SELECT 
                    rh.worker_id,
                    w.name AS worker_name,
                    w.position AS worker_position,
                    rh.week_year,
                    SUM(rh.horas_total) AS total_horas
                FROM 
                    registros_horas rh
                INNER JOIN 
                    workers w ON rh.worker_id = w.worker_id
                GROUP BY 
                    rh.worker_id, 
                    w.name, 
                    w.position, 
                    rh.week_year
                ORDER BY 
                    rh.week_year DESC, 
                    w.name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Leer un documento específico
     */
    public function readOne() {
        $query = "SELECT d.*, w.name as worker_name, w.position as worker_position
                 FROM " . $this->table_name . " d
                 LEFT JOIN workers w ON d.worker_id = w.worker_id
                 WHERE d.document_id = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->document_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->id = $row['id'];
            $this->document_id = $row['document_id'];
            $this->worker_id = $row['worker_id'];
            $this->week_year = $row['week_year'];
            $this->timecard_file = $row['timecard_file'];
            $this->timecard_size = $row['timecard_size'];
            $this->timecard_uploaded_at = $row['timecard_uploaded_at'];
            $this->summary_file = $row['summary_file'];
            $this->summary_size = $row['summary_size'];
            $this->summary_uploaded_at = $row['summary_uploaded_at'];
            $this->payment_file = $row['payment_file'];
            $this->payment_size = $row['payment_size'];
            $this->payment_uploaded_at = $row['payment_uploaded_at'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }

        return false;
    }

    /**
     * Buscar o crear registro de documento por trabajador y semana
     */
    public function findOrCreate($worker_id, $week_year) {
        // Primero intentar encontrar el registro existente
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE worker_id = :worker_id AND week_year = :week_year LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":worker_id", $worker_id);
        $stmt->bindParam(":week_year", $week_year);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            // El registro existe, cargar datos
            $this->id = $row['id'];
            $this->document_id = $row['document_id'];
            $this->worker_id = $row['worker_id'];
            $this->week_year = $row['week_year'];
            $this->timecard_file = $row['timecard_file'];
            $this->timecard_size = $row['timecard_size'];
            $this->timecard_uploaded_at = $row['timecard_uploaded_at'];
            $this->summary_file = $row['summary_file'];
            $this->summary_size = $row['summary_size'];
            $this->summary_uploaded_at = $row['summary_uploaded_at'];
            $this->payment_file = $row['payment_file'];
            $this->payment_size = $row['payment_size'];
            $this->payment_uploaded_at = $row['payment_uploaded_at'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        } else {
            // El registro no existe, crear uno nuevo
            $this->document_id = Config::generateId('D');
            $this->worker_id = $worker_id;
            $this->week_year = $week_year;
            return $this->create();
        }
    }

    /**
     * Cargar archivo de documento
     */
    public function uploadFile($type, $file) {
        if(!in_array($type, ['timecard', 'summary', 'payment'])) {
            return ['success' => false, 'message' => 'Tipo de documento inválido'];
        }

        // Validar archivo
        $validation = $this->validateFile($file);
        if(!$validation['success']) {
            return $validation;
        }

        // Generar nombre único para el archivo
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_filename = $this->worker_id . '_' . $this->week_year . '_' . $type . '_' . time() . '.' . $file_extension;
        $upload_path = Config::DOCUMENTS_PATH . $new_filename;

        // Crear directorio si no existe
        if(!is_dir(Config::DOCUMENTS_PATH)) {
            mkdir(Config::DOCUMENTS_PATH, 0755, true);
        }

        // Mover archivo
        if(move_uploaded_file($file['tmp_name'], $upload_path)) {
            // Actualizar base de datos
            $query = "UPDATE " . $this->table_name . " 
                     SET {$type}_file = :filename, {$type}_size = :filesize, {$type}_uploaded_at = NOW()
                     WHERE document_id = :document_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':filename', $new_filename);
            $stmt->bindParam(':filesize', $file['size']);
            $stmt->bindParam(':document_id', $this->document_id);

            if($stmt->execute()) {
                $this->logActivity('upload', 'Archivo ' . $type . ' cargado para semana ' . $this->week_year);
                return [
                    'success' => true, 
                    'message' => 'Archivo cargado exitosamente',
                    'filename' => $new_filename,
                    'size' => $file['size']
                ];
            }
        }

        return ['success' => false, 'message' => 'Error al cargar el archivo'];
    }

    /**
     * Eliminar documento
     */
    public function delete() {
        // Eliminar archivos físicos primero
        $this->deletePhysicalFiles();

        $query = "DELETE FROM " . $this->table_name . " WHERE document_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->document_id);

        if($stmt->execute()) {
            $this->logActivity('delete', 'Registro de documento eliminado para semana ' . $this->week_year);
            return true;
        }

        return false;
    }

    /**
     * Eliminar archivos físicos
     */
    private function deletePhysicalFiles() {
        $files = [$this->timecard_file, $this->summary_file, $this->payment_file];
        
        foreach($files as $file) {
            if($file && file_exists(Config::DOCUMENTS_PATH . $file)) {
                unlink(Config::DOCUMENTS_PATH . $file);
            }
        }
    }

    /**
     * Obtener documentos por trabajador
     */
    public function getByWorker($worker_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE worker_id = :worker_id 
                 ORDER BY week_year DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':worker_id', $worker_id);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Obtener documentos por semana
     */
    public function getByWeek($week_year) {
        $query = "SELECT d.*, w.name as worker_name, w.position as worker_position
                 FROM " . $this->table_name . " d
                 LEFT JOIN workers w ON d.worker_id = w.worker_id
                 WHERE d.week_year = :week_year 
                 ORDER BY w.name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':week_year', $week_year);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Obtener estadísticas de documentos
     */
    public function getStats() {
        $stats = [];
        
        // Total documentos
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Documentos esta semana
        $current_week = date('Y') . '-W' . date('W');
        $query = "SELECT COUNT(*) as this_week FROM " . $this->table_name . " 
                 WHERE week_year = :week";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':week', $current_week);
        $stmt->execute();
        $stats['this_week'] = $stmt->fetch(PDO::FETCH_ASSOC)['this_week'];
        
        // Documentos este mes
        $query = "SELECT COUNT(*) as this_month FROM " . $this->table_name . " 
                 WHERE DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['this_month'] = $stmt->fetch(PDO::FETCH_ASSOC)['this_month'];
        
        // Documentos pendientes (estimación)
        $query = "SELECT COUNT(*) as active_workers FROM workers WHERE status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $active_workers = $stmt->fetch(PDO::FETCH_ASSOC)['active_workers'];
        
        $expected_docs = $active_workers * 3; // 3 documentos por trabajador
        $stats['pending'] = max(0, $expected_docs - ($stats['this_week'] * 3));
        
        return $stats;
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
                 SET activity_type='document', action=:action, entity_id=:entity_id, 
                     description=:description, metadata=:metadata";
        
        $stmt = $this->conn->prepare($query);
        
        $metadata = json_encode([
            'document_id' => $this->document_id,
            'worker_id' => $this->worker_id,
            'week_year' => $this->week_year
        ]);
        
        $stmt->bindParam(":action", $action);
        $stmt->bindParam(":entity_id", $this->document_id);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":metadata", $metadata);
        
        $stmt->execute();
    }
}
?>
