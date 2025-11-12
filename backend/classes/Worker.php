<?php
/**
 * Delipayroll Backend - Worker Class
 * 
 * Clase para manejar operaciones CRUD de trabajadores
 */

require_once '../config/database.php';

class Worker {
    private $conn;
    private $table_name = "workers";

    // Propiedades del trabajador
    public $id;
    public $worker_id;
    public $name;
    public $document; // Nuevo campo para ID de documento
    public $address;
    public $statuscontract;
    public $phone;
    public $email; // Nuevo campo para email
    public $birthdate;
    public $type_contract; // Nuevo campo para tipo de contrato
    public $position;
    public $start_date;
    public $office;
    public $emergency_contact;
    public $additional_info;
    public $status;
    public $created_at;
    public $updated_at;
    public $hourly_rate;
    public $overtime_rate;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Crear un nuevo trabajador
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET worker_id=:worker_id, name=:name, document=:document, address=:address, phone=:phone, email=:email,
                     birthdate=:birthdate, type_contract=:type_contract, position=:position, start_date=:start_date,
                     office=:office, emergency_contact=:emergency_contact, additional_info=:additional_info,
                     status=:status";

        $stmt = $this->conn->prepare($query);

        // Limpiar datos
        $this->worker_id = htmlspecialchars(strip_tags($this->worker_id));
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->document = htmlspecialchars(strip_tags($this->document));
        $this->address = htmlspecialchars(strip_tags($this->address));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->birthdate = htmlspecialchars(strip_tags($this->birthdate));
        $this->type_contract = htmlspecialchars(strip_tags($this->type_contract));
        $this->position = htmlspecialchars(strip_tags($this->position));
        $this->start_date = htmlspecialchars(strip_tags($this->start_date));
        $this->office = htmlspecialchars(strip_tags($this->office));
        $this->emergency_contact = htmlspecialchars(strip_tags($this->emergency_contact));
        $this->additional_info = htmlspecialchars(strip_tags($this->additional_info));
        $this->status = htmlspecialchars(strip_tags($this->status));

        // Vincular valores
        $stmt->bindParam(":worker_id", $this->worker_id);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":document", $this->document);
        $stmt->bindParam(":address", $this->address);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":birthdate", $this->birthdate);
        $stmt->bindParam(":type_contract", $this->type_contract);
        $stmt->bindParam(":position", $this->position);
        $stmt->bindParam(":start_date", $this->start_date);
        $stmt->bindParam(":office", $this->office);
        $stmt->bindParam(":emergency_contact", $this->emergency_contact);
        $stmt->bindParam(":additional_info", $this->additional_info);
        $stmt->bindParam(":status", $this->status);

        if($stmt->execute()) {
            $this->logActivity('create', 'Trabajador creado: ' . $this->name);
            return true;
        }

        return false;
    }

    /**
     * Leer todos los trabajadores
     */
    // public function read() {
    //     $query = "SELECT * FROM " . $this->table_name . " ORDER BY created_at DESC";
    //     $stmt = $this->conn->prepare($query);
    //     $stmt->execute();
    //     return $stmt;
    // }

    public function read(){
        $query = "
            SELECT
                w.worker_id,
                w.name,
                w.document,  
                w.address,
                w.phone,
                w.email,
                w.birthdate,
                w.type_contract,
                w.position,
                w.start_date,
                w.office,
                w.emergency_contact,
                w.additional_info,
                w.status,
                w.created_at,
                w.updated_at,
                w.hourly_rate,
                w.overtime_rate,
                c.status as contract_status,
                c.file_name as contract_file_name
            FROM
                " . $this->table_name . " w
            LEFT JOIN
                contracts c ON w.worker_id = c.worker_id
            ORDER BY
                w.name ASC
        ";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Leer un trabajador específico
     */
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE worker_id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->worker_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->id = $row['id'];
            $this->worker_id = $row['worker_id'];
            $this->name = $row['name'];
            $this->document = $row['document']; // Leer documento
            $this->address = $row['address'];
            $this->phone = $row['phone'];
            $this->email = $row['email'];
            $this->birthdate = $row['birthdate'];
            $this->type_contract = $row['type_contract']; // Leer tipo de contrato
            $this->position = $row['position'];
            $this->start_date = $row['start_date'];
            $this->office = $row['office'];
            $this->hourly_rate = $row['hourly_rate'];
            $this->overtime_rate = $row['overtime_rate'];
            $this->emergency_contact = $row['emergency_contact'];
            $this->additional_info = $row['additional_info'];
            $this->status = $row['status'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }

        return false;
    }

    /**
     * Actualizar trabajador
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                 SET name=:name, document=:document, address=:address, phone=:phone, email=:email, birthdate=:birthdate, type_contract=:type_contract,
                     position=:position, start_date=:start_date, hourly_rate=:hourly_rate, overtime_rate=:overtime_rate,
                     office=:office, emergency_contact=:emergency_contact,
                     additional_info=:additional_info, status=:status
                 WHERE worker_id=:worker_id";

        $stmt = $this->conn->prepare($query);

        // Limpiar datos
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->document = htmlspecialchars(strip_tags($this->document)); // Limpiar documento
        $this->address = htmlspecialchars(strip_tags($this->address));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->birthdate = htmlspecialchars(strip_tags($this->birthdate));
        $this->type_contract = htmlspecialchars(strip_tags($this->type_contract)); // Limpiar tipo de contrato
        $this->position = htmlspecialchars(strip_tags($this->position));
        $this->start_date = htmlspecialchars(strip_tags($this->start_date));
        $this->hourly_rate = htmlspecialchars(strip_tags($this->hourly_rate));
        $this->overtime_rate = htmlspecialchars(strip_tags($this->overtime_rate));
        $this->office = htmlspecialchars(strip_tags($this->office));
        $this->emergency_contact = htmlspecialchars(strip_tags($this->emergency_contact));
        $this->additional_info = htmlspecialchars(strip_tags($this->additional_info));
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->worker_id = htmlspecialchars(strip_tags($this->worker_id));

        // Vincular valores
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":document", $this->document); // Vincular documento
        $stmt->bindParam(":address", $this->address);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":birthdate", $this->birthdate);
        $stmt->bindParam(":type_contract", $this->type_contract); // Vincular tipo de contrato
        $stmt->bindParam(":position", $this->position);
        $stmt->bindParam(":start_date", $this->start_date);
        $stmt->bindParam(":hourly_rate", $this->hourly_rate);
        $stmt->bindParam(":overtime_rate", $this->overtime_rate);
        $stmt->bindParam(":office", $this->office);
        $stmt->bindParam(":emergency_contact", $this->emergency_contact);
        $stmt->bindParam(":additional_info", $this->additional_info);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":worker_id", $this->worker_id);

        if($stmt->execute()) {
            $this->logActivity('update', 'Trabajador actualizado: ' . $this->name);
            return true;
        }

        return false;
    }

    /**
     * Eliminar trabajador
     */
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE worker_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->worker_id);

        if($stmt->execute()) {
            $this->logActivity('delete', 'Trabajador eliminado: ' . $this->name);
            return true;
        }

        return false;
    }

    /**
     * Buscar trabajadores
     */
    public function search($keywords) {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE name LIKE ? OR position LIKE ? OR phone LIKE ? OR address LIKE ?
                 ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        $keywords = "%{$keywords}%";
        $stmt->bindParam(1, $keywords);
        $stmt->bindParam(2, $keywords);
        $stmt->bindParam(3, $keywords);
        $stmt->bindParam(4, $keywords);
        
        $stmt->execute();
        return $stmt;
    }

    /**
     * Obtener trabajadores activos
     */
    public function getActive() {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE status = 'active' 
                 ORDER BY name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Obtener estadísticas de trabajadores
     */
    public function getStats() {
        $stats = [];
        
        // Total trabajadores
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Trabajadores activos
        $query = "SELECT COUNT(*) as active FROM " . $this->table_name . " WHERE status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['active'] = $stmt->fetch(PDO::FETCH_ASSOC)['active'];
        
        // Trabajadores inactivos
        $stats['inactive'] = $stats['total'] - $stats['active'];
        
        // Trabajadores nuevos este mes
        $query = "SELECT COUNT(*) as new_this_month FROM " . $this->table_name . " 
                 WHERE DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $stats['new_this_month'] = $stmt->fetch(PDO::FETCH_ASSOC)['new_this_month'];
        
        return $stats;
    }

    /**
     * Validar datos del trabajador
     */
    public function validate() {
        $errors = [];

        if(empty($this->name)) {
            $errors[] = "El nombre es requerido";
        }

         // Agregar validación para document después del nombre
        if(empty($this->document)) {
            $errors[] = "El documento de identidad es requerido";
        }

        // Validar formato del documento (solo números y letras)
        if(!empty($this->document) && !preg_match('/^[A-Za-z0-9]+$/', $this->document)) {
            $errors[] = "El documento solo debe contener números y letras";
        }

        if(empty($this->address)) {
            $errors[] = "La dirección es requerida";
        }

        if(empty($this->phone)) {
            $errors[] = "El teléfono es requerido";
        }

        if(empty($this->email)) {
            $errors[] = "El email es requerido";
        }

        if(empty($this->birthdate)) {
            $errors[] = "La fecha de nacimiento es requerida";
        }

        if(empty($this->type_contract)) {
            $errors[] = "El tipo de contrato es requerido";
        }

        if(empty($this->position)) {
            $errors[] = "El cargo es requerido";
        }

        if(empty($this->start_date)) {
            $errors[] = "La fecha de ingreso es requerida";
        }

        // Validar formato de teléfono (más flexible)
        

        // Validar que la fecha de nacimiento sea válida
        if(!empty($this->birthdate) && !strtotime($this->birthdate)) {
            $errors[] = "La fecha de nacimiento no es válida";
        }

        // Validar que la fecha de ingreso sea válida
        if(!empty($this->start_date) && !strtotime($this->start_date)) {
            $errors[] = "La fecha de ingreso no es válida";
        }

        return $errors;
    }

    /**
     * Registrar actividad
     */
    private function logActivity($action, $description) {
        $query = "INSERT INTO activity_log 
                 SET activity_type='worker', action=:action, entity_id=:entity_id, 
                     description=:description, metadata=:metadata";
        
        $stmt = $this->conn->prepare($query);
        
        $metadata = json_encode([
            'worker_id' => $this->worker_id,
            'name' => $this->name,
            'position' => $this->position
        ]);
        
        $stmt->bindParam(":action", $action);
        $stmt->bindParam(":entity_id", $this->worker_id);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":metadata", $metadata);
        
        $stmt->execute();
    }
}
?>
