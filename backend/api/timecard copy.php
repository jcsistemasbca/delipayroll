<?php
// api/timecard.php

/**
 * Delipayroll Backend - API para Carga de Timecard CSV
 *
 * Este endpoint maneja la subida y procesamiento de archivos CSV de tarjetas de horas.
 */

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Método no permitido."]);
    exit();
}

require_once '../config/database.php';

$worker_id = $_POST['worker_id'] ?? null;
$week_year = $_POST['week_year'] ?? null;
$file = $_FILES['timecard_csv'] ?? null;

if (!$worker_id || !$week_year || !$file || $file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Faltan datos o hubo un error al subir el archivo."]);
    exit();
}

$file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if ($file_extension !== 'csv') {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Formato de archivo no válido. Solo se permiten archivos CSV."]);
    exit();
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "No se pudo conectar a la base de datos."]);
    exit();
}

$db->beginTransaction();

try {
    $query_delete = "DELETE FROM registros_horas WHERE worker_id = :worker_id AND week_year = :week_year";
    $stmt_delete = $db->prepare($query_delete);
    $stmt_delete->bindParam(':worker_id', $worker_id);
    $stmt_delete->bindParam(':week_year', $week_year);
    $stmt_delete->execute();

    $handle = fopen($file['tmp_name'], "r");

    for ($i = 0; $i < 4; $i++) {
        fgetcsv($handle); // Omitir las 4 líneas de encabezado
    }

    $current_date = null;

    $query_insert = "INSERT INTO registros_horas 
        (worker_id, week_year, fecha, departamento, tipo_registro, hora_entrada, hora_salida, horas_regulares, horas_ot1, horas_ot2, horas_vac, horas_hol, horas_sic, horas_oth, horas_total) 
        VALUES 
        (:worker_id, :week_year, :fecha, :departamento, :tipo_registro, :hora_entrada, :hora_salida, :horas_regulares, :horas_ot1, :horas_ot2, :horas_vac, :horas_hol, :horas_sic, :horas_oth, :horas_total)";
    $stmt_insert = $db->prepare($query_insert);

    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        if (count($data) < 12 || empty(implode('', array_map('trim', $data)))) {
            continue;
        }

        $first_col = trim($data[0]);

        if (!empty($first_col)) {
            $date_part = substr($first_col, 4);
            $date_obj = DateTime::createFromFormat('m/d/y', $date_part);
            if ($date_obj) {
                $current_date = $date_obj->format('Y-m-d');
            }
        }

        $fecha_texto = $data[0];
        
        $hora_entrada_str = trim($data[2]);
        $hora_salida_str = trim($data[3]);
        
        $hora_entrada = !empty($hora_entrada_str) ? date("H:i:s", strtotime($hora_entrada_str)) : null;
        $hora_salida = !empty($hora_salida_str) ? date("H:i:s", strtotime($hora_salida_str)) : null;

        $departamento = trim($data[1]);
        $horas_regulares = !empty(trim($data[4])) ? floatval($data[4]) : null;
        $horas_ot1 = !empty(trim($data[5])) ? floatval($data[5]) : null;
        $horas_ot2 = !empty(trim($data[6])) ? floatval($data[6]) : null;
        $horas_vac = !empty(trim($data[7])) ? floatval($data[7]) : null;
        $horas_hol = !empty(trim($data[8])) ? floatval($data[8]) : null;
        $horas_sic = !empty(trim($data[9])) ? floatval($data[9]) : null;
        $horas_oth = !empty(trim($data[10])) ? floatval($data[10]) : null;
        $horas_total = !empty(trim($data[11])) ? floatval($data[11]) : null;

        $stmt_insert->bindParam(':worker_id', $worker_id);
        $stmt_insert->bindParam(':week_year', $week_year);
        $stmt_insert->bindParam(':fecha', $current_date);
        $stmt_insert->bindParam(':departamento', $departamento);
        $stmt_insert->bindParam(':tipo_registro', $departamento);
        $stmt_insert->bindParam(':hora_entrada', $hora_entrada);
        $stmt_insert->bindParam(':hora_salida', $hora_salida);
        $stmt_insert->bindParam(':horas_regulares', $horas_regulares);
        $stmt_insert->bindParam(':horas_ot1', $horas_ot1);
        $stmt_insert->bindParam(':horas_ot2', $horas_ot2);
        $stmt_insert->bindParam(':horas_vac', $horas_vac);
        $stmt_insert->bindParam(':horas_hol', $horas_hol);
        $stmt_insert->bindParam(':horas_sic', $horas_sic);
        $stmt_insert->bindParam(':horas_oth', $horas_oth);
        $stmt_insert->bindParam(':horas_total', $horas_total);

       

        if (strpos($data[11], 'Hours Worked Week') !== false) {
            break; // Detener la lectura del archivo
        }

        if($hora_entrada != null || $hora_salida != null){
            if (!$stmt_insert->execute()) {
                throw new Exception("Error al insertar fila en la base de datos.");
            }
        }

        
        
    }
    
    fclose($handle);
    $db->commit();

    http_response_code(200);
    echo json_encode(["status" => "success", "message" => "Tarjeta de horas importada correctamente."]);

} catch (Exception $e) {
    $db->rollBack();
    http_response_code(500);
    // Para depuración, puedes enviar el mensaje de error real. En producción, un mensaje genérico es mejor.
    echo json_encode(["status" => "error", "message" => "Error al procesar el archivo: " . $e->getMessage()]);
}
?>