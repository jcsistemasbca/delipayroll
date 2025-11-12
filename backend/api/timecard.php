<?php
// api/timecard.php

/**
 * Delipayroll Backend - API para Carga de Timecard CSV
 *
 * Este endpoint maneja la subida y procesamiento de archivos CSV de tarjetas de horas.
 * Actualizado para manejar formato de tiempo (HH:MM) en lugar de formato decimal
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

/**
 * Convierte un valor de tiempo en formato HH:MM o -HH:MM a formato TIME de MySQL
 * @param string $time_str Valor de tiempo (ej: "11:04", "-:36", "8:00")
 * @return string|null Tiempo en formato HH:MM:SS o NULL si está vacío
 */
function convertirATiempo($time_str) {
    $time_str = trim($time_str);
    
    if (empty($time_str)) {
        return null;
    }
    
    // Manejar valores negativos (como -:36)
    $es_negativo = false;
    if (strpos($time_str, '-') === 0) {
        $es_negativo = true;
        $time_str = ltrim($time_str, '-');
    }
    
    // Si tiene formato -:XX (solo minutos), convertir a 00:XX
    if (strpos($time_str, ':') === 0) {
        $time_str = '00' . $time_str;
    }
    
    // Validar formato básico
    if (strpos($time_str, ':') === false) {
        return null;
    }
    
    // Separar horas y minutos
    $partes = explode(':', $time_str);
    $horas = intval($partes[0]);
    $minutos = isset($partes[1]) ? intval($partes[1]) : 0;
    
    // Para valores negativos en MySQL TIME, necesitamos manejarlos como negativos
    if ($es_negativo) {
        return sprintf('-%02d:%02d:00', $horas, $minutos);
    }
    
    return sprintf('%02d:%02d:00', $horas, $minutos);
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

        // Actualizar la fecha actual si encontramos una fecha en la primera columna
        if (!empty($first_col) && strpos($first_col, '/') !== false) {
            // Extraer la fecha después de los primeros 4 caracteres (día de la semana)
            $date_part = substr($first_col, 4);
            $date_obj = DateTime::createFromFormat('m/d/y', $date_part);
            if ($date_obj) {
                $current_date = $date_obj->format('Y-m-d');
            }
        }

        // Detener si encontramos la línea de totales
        if (strpos($data[0], 'TOTAL HOURS') !== false || strpos($data[11], 'Hours Worked Week') !== false) {
            break;
        }

        // Columna 0: DATE (fecha)
        // Columna 1: DEPT (departamento)
        // Columna 2: IN (hora entrada)
        // Columna 3: OUT (hora salida)
        // Columna 4: REG (horas regulares)
        // Columna 5: OT1
        // Columna 6: OT2
        // Columna 7: VAC
        // Columna 8: HOL
        // Columna 9: SIC
        // Columna 10: OTH
        // Columna 11: TOTAL

        $departamento = trim($data[1]);
        
        $hora_entrada_str = trim($data[2]);
        $hora_salida_str = trim($data[3]);
        
        $hora_entrada = !empty($hora_entrada_str) ? date("H:i:s", strtotime($hora_entrada_str)) : null;
        $hora_salida = !empty($hora_salida_str) ? date("H:i:s", strtotime($hora_salida_str)) : null;
        
        // Convertir todas las columnas de horas al formato TIME
        $horas_regulares = convertirATiempo($data[4]);
        $horas_ot1 = convertirATiempo($data[5]);
        $horas_ot2 = convertirATiempo($data[6]);
        $horas_vac = convertirATiempo($data[7]);
        $horas_hol = convertirATiempo($data[8]);
        $horas_sic = convertirATiempo($data[9]);
        $horas_oth = convertirATiempo($data[10]);
        $horas_total = convertirATiempo($data[11]);

        // Solo insertar si hay algún dato relevante
        if($hora_entrada != null || $hora_salida != null || $horas_regulares != null || 
           $horas_ot1 != null || $horas_ot2 != null || $horas_vac != null || 
           $horas_hol != null || $horas_sic != null || $horas_oth != null){
            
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
    echo json_encode(["status" => "error", "message" => "Error al procesar el archivo: " . $e->getMessage()]);
}
?>