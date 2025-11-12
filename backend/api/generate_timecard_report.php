<?php
// api/generate_timecard_report.php

require_once '../config/database.php';

// Ruta corregida y validación de existencia del archivo FPDF
$fpdf_path = __DIR__ . '/../libs/fpdf/fpdf.php';
if (!file_exists($fpdf_path)) {
    die('Error: No se encuentra el archivo FPDF en la ruta esperada.');
}
require_once $fpdf_path;

/**
 * Convierte un valor TIME de MySQL a horas decimales
 * Maneja valores negativos como descuentos de tiempo
 * @param string $time_value Valor en formato TIME (HH:MM:SS) o (-HH:MM:SS)
 * @return float Horas en formato decimal (puede ser negativo)
 */

function timeToDecimal($time_value, $truncate = false) {
    if (empty($time_value) || is_null($time_value)) {
        return 0.0;
    }
    
    // Manejar valores negativos (descuentos)
    $is_negative = false;
    if (strpos($time_value, '-') === 0) {
        $is_negative = true;
        $time_value = ltrim($time_value, '-');
    }
    
    $parts = explode(':', $time_value);
    $hours = isset($parts[0]) ? (int)$parts[0] : 0;
    $minutes = isset($parts[1]) ? (int)$parts[1] : 0;
    $seconds = isset($parts[2]) ? (int)$parts[2] : 0;
    
    $decimal = $hours + ($minutes / 60) + ($seconds / 3600);
    
    // TRUNCAR a 2 decimales solo si se solicita (para cálculos de pago)
    if ($truncate) {
        $decimal = floor($decimal * 100) / 100;
    }
    
    return $is_negative ? -$decimal : $decimal;
}

/**
 * Formatea un valor TIME para mostrar en formato legible
 * Muestra valores negativos con el signo - adelante
 * @param string $time_value Valor en formato TIME (HH:MM:SS)
 * @return string Formato HH:MM o -HH:MM si es descuento
 */
function formatTimeDisplay($time_value) {
    if (empty($time_value) || is_null($time_value)) {
        return '';
    }
    
    // Manejar valores negativos (descuentos)
    $is_negative = false;
    if (strpos($time_value, '-') === 0) {
        $is_negative = true;
        $time_value = ltrim($time_value, '-');
    }
    
    $parts = explode(':', $time_value);
    $hours = isset($parts[0]) ? (int)$parts[0] : 0;
    $minutes = isset($parts[1]) ? (int)$parts[1] : 0;
    
    $formatted = sprintf('%d:%02d', $hours, $minutes);
    
    return $is_negative ? '-' . $formatted : $formatted;
}

/**
 * Convierte horas decimales a formato de tiempo HH:MM
 * @param float $decimal_hours Horas en formato decimal
 * @return string Formato HH:MM
 */
function decimalToTimeFormat($decimal_hours) {
    if ($decimal_hours == 0) {
        return '0:00';
    }
    
    $is_negative = $decimal_hours < 0;
    $decimal_hours = abs($decimal_hours);
    
    $hours = floor($decimal_hours);
    $minutes = round(($decimal_hours - $hours) * 60);  // VOLVER A round() para mostrar
    
    // Ajustar si los minutos llegan a 60
    if ($minutes == 60) {
        $hours += 1;
        $minutes = 0;
    }
    
    $formatted = sprintf('%d:%02d', $hours, $minutes);
    
    return $is_negative ? '-' . $formatted : $formatted;
}

// --- 1. Obtener y Validar Parámetros ---
$worker_id = $_GET['worker_id'] ?? null;
$week_year = $_GET['week_year'] ?? null;

if (!$worker_id || !$week_year) {
    http_response_code(400);
    die('Error: Faltan los parámetros worker_id o week_year.');
}

// --- 2. Conectar a la Base de Datos y Obtener Datos ---
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    die('Error: No se pudo conectar a la base de datos.');
}

// Obtener información del trabajador INCLUYENDO TARIFAS
$query_worker = "SELECT name, position, hourly_rate, overtime_rate FROM workers WHERE worker_id = :worker_id";
$stmt_worker = $db->prepare($query_worker);
$stmt_worker->bindParam(':worker_id', $worker_id);
$stmt_worker->execute();
$worker = $stmt_worker->fetch(PDO::FETCH_ASSOC);

if (!$worker) {
    http_response_code(404);
    die('Error: Trabajador no encontrado.');
}

// Obtener los registros de horas
$query_hours = "SELECT * FROM registros_horas WHERE worker_id = :worker_id AND week_year = :week_year ORDER BY fecha ASC, hora_entrada ASC";
$stmt_hours = $db->prepare($query_hours);
$stmt_hours->bindParam(':worker_id', $worker_id);
$stmt_hours->bindParam(':week_year', $week_year);
$stmt_hours->execute();
$records = $stmt_hours->fetchAll(PDO::FETCH_ASSOC);

// --- 3. Generar el PDF con FPDF ---

class PDF extends FPDF
{
    // Cabecera de página
    function Header()
    {
        // Logo
        $logo_path = __DIR__ . '/../../logo.png';
        if (file_exists($logo_path)) {
            $this->Image($logo_path, 10, 8, 25);
        } 
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(80); // Mover a la derecha
        $this->Cell(30, 10, 'TIMECARD REPORT', 0, 0, 'C');
        $this->Ln(20); // Salto de línea
    }

    // Pie de página
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Pagina ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 10);

// --- Información del Trabajador y Semana ---
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(40, 10, 'EMPLOYEE:', 0);
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(100, 10, utf8_decode($worker['name']), 0);
$pdf->Ln(7);

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(40, 10, 'POSITION:', 0);
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(100, 10, utf8_decode($worker['position']), 0);
$pdf->Ln(7);

list($year, $week_num) = sscanf($week_year, "%d-W%d");
$start_date = new DateTime();
$start_date->setISODate($year, $week_num);
$end_date = clone $start_date;
$end_date->modify('+6 days');
$week_range = $start_date->format('m/d/Y') . ' - ' . $end_date->format('m/d/Y');

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(40, 10, 'PAY PERIOD:', 0);
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(100, 10, $week_range, 0);
$pdf->Ln(15);

// --- Tabla de Horas ---
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(230, 230, 230);
$header = ['DATE', 'DEPT', 'IN', 'OUT', 'REG', 'OT1', 'OT2', 'VAC', 'HOL', 'SIC', 'OTH', 'TOTAL'];
$w = [35, 18, 15, 15, 12, 12, 12, 12, 12, 12, 12, 15]; // Anchos de las columnas

// Cabecera de la tabla
for ($i = 0; $i < count($header); $i++) {
    $pdf->Cell($w[$i], 7, $header[$i], 1, 0, 'C', true);
}
$pdf->Ln();

// Datos
$pdf->SetFont('Arial', '', 8);
$totals = array_fill_keys(['reg', 'ot1', 'ot2', 'vac', 'hol', 'sic', 'oth', 'total'], 0.0);

// Agrupar registros por día para mostrar solo filas con horas_total
$records_by_day = [];
foreach ($records as $record) {
    $fecha = $record['fecha'];
    if (!isset($records_by_day[$fecha])) {
        $records_by_day[$fecha] = [];
    }
    $records_by_day[$fecha][] = $record;
}

$current_day = '';
foreach ($records_by_day as $fecha => $day_records) {
    $day_of_week = date('D m/d/y', strtotime($fecha));
    
    // Mostrar todas las filas del día
    foreach ($day_records as $record) {
        $date_display = ($day_of_week != $current_day) ? $day_of_week : '';
        if ($date_display != '') $current_day = $day_of_week;

        $pdf->Cell($w[0], 6, $date_display, 'LR', 0, 'L');
        $pdf->Cell($w[1], 6, $record['departamento'], 'LR', 0, 'C');
        $pdf->Cell($w[2], 6, $record['hora_entrada'] ? date('h:i A', strtotime($record['hora_entrada'])) : '', 'LR', 0, 'C');
        $pdf->Cell($w[3], 6, $record['hora_salida'] ? date('h:i A', strtotime($record['hora_salida'])) : '', 'LR', 0, 'C');
        
        // Mostrar horas en formato HH:MM (con - si es descuento)
        $pdf->Cell($w[4], 6, formatTimeDisplay($record['horas_regulares']), 'LR', 0, 'R');
        $pdf->Cell($w[5], 6, formatTimeDisplay($record['horas_ot1']), 'LR', 0, 'R');
        $pdf->Cell($w[6], 6, formatTimeDisplay($record['horas_ot2']), 'LR', 0, 'R');
        $pdf->Cell($w[7], 6, formatTimeDisplay($record['horas_vac']), 'LR', 0, 'R');
        $pdf->Cell($w[8], 6, formatTimeDisplay($record['horas_hol']), 'LR', 0, 'R');
        $pdf->Cell($w[9], 6, formatTimeDisplay($record['horas_sic']), 'LR', 0, 'R');
        $pdf->Cell($w[10], 6, formatTimeDisplay($record['horas_oth']), 'LR', 0, 'R');
        
        // Mostrar horas_total solo si no es NULL
        $pdf->Cell($w[11], 6, formatTimeDisplay($record['horas_total']), 'LR', 0, 'R');
        $pdf->Ln();
        
        // Convertir a decimal para sumar
        $reg_decimal = timeToDecimal($record['horas_regulares']);
        $ot1_decimal = timeToDecimal($record['horas_ot1']);
        $ot2_decimal = timeToDecimal($record['horas_ot2']);
        $vac_decimal = timeToDecimal($record['horas_vac']);
        $hol_decimal = timeToDecimal($record['horas_hol']);
        $sic_decimal = timeToDecimal($record['horas_sic']);
        $oth_decimal = timeToDecimal($record['horas_oth']);
        
        // Sumar a los totales (SIN truncar en cada paso)
        $totals['reg'] += $reg_decimal;
        $totals['ot1'] += $ot1_decimal;
        $totals['ot2'] += $ot2_decimal;
        $totals['vac'] += $vac_decimal;
        $totals['hol'] += $hol_decimal;
        $totals['sic'] += $sic_decimal;
        $totals['oth'] += $oth_decimal;
    }
}

// Calcular el total sumando todas las columnas y TRUNCAR
$totals['total'] = $totals['reg'] + $totals['ot1'] + $totals['ot2'] + $totals['vac'] + $totals['hol'] + $totals['sic'] + $totals['oth'];

// Línea de cierre de la tabla
$pdf->Cell(array_sum($w), 0, '', 'T');
$pdf->Ln();

// --- Fila de Totales ---
// Los totales se muestran en formato HH:MM
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell($w[0] + $w[1] + $w[2] + $w[3], 7, 'TOTALS', 1, 0, 'R', true);
$pdf->Cell($w[4], 7, decimalToTimeFormat($totals['reg']), 1, 0, 'R', true);
$pdf->Cell($w[5], 7, decimalToTimeFormat($totals['ot1']), 1, 0, 'R', true);
$pdf->Cell($w[6], 7, decimalToTimeFormat($totals['ot2']), 1, 0, 'R', true);
$pdf->Cell($w[7], 7, decimalToTimeFormat($totals['vac']), 1, 0, 'R', true);
$pdf->Cell($w[8], 7, decimalToTimeFormat($totals['hol']), 1, 0, 'R', true);
$pdf->Cell($w[9], 7, decimalToTimeFormat($totals['sic']), 1, 0, 'R', true);
$pdf->Cell($w[10], 7, decimalToTimeFormat($totals['oth']), 1, 0, 'R', true);
$pdf->Cell($w[11], 7, decimalToTimeFormat($totals['total']), 1, 0, 'R', true);
$pdf->Ln(15);

// --- NUEVA SECCIÓN: Cálculo de Pago ---
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, 'PAYMENT CALCULATION', 0, 1, 'L');
$pdf->Ln(3);

// Tarifas
$hourly_rate = (float)$worker['hourly_rate'];
$overtime_rate = (float)$worker['overtime_rate'];

// Calcular total de horas trabajadas (ya incluye descuentos negativos)
// Las primeras 40 horas son regulares, el resto es overtime
$total_hours_worked = $totals['reg'] + $totals['ot1'] + $totals['ot2'];

// Asegurar que no haya horas negativas en el total
$total_hours_worked = max($total_hours_worked, 0.0);

$regular_hours = min($total_hours_worked, 40.0);
$overtime_hours = max($total_hours_worked - 40.0, 0.0);

// Calcular horas de vacaciones (se pagan a tarifa regular)
$vacation_hours = max($totals['vac'], 0.0);

// Calcular horas de enfermedad/sick (se pagan a tarifa regular)
$sick_hours = max($totals['sic'], 0.0);

// Calcular pagos (ahora SÍ truncamos para los cálculos monetarios)
// $regular_hours_for_pay = floor($regular_hours * 100) / 100;
// $overtime_hours_for_pay = floor($overtime_hours * 100) / 100;
// $vacation_hours_for_pay = floor($vacation_hours * 100) / 100;
// $sick_hours_for_pay = floor($sick_hours * 100) / 100;
$regular_hours_for_pay = round($regular_hours, 2);
$overtime_hours_for_pay = round($overtime_hours, 2);
$vacation_hours_for_pay = round($vacation_hours, 2);
$sick_hours_for_pay = round($sick_hours, 2);

$regular_pay = $regular_hours_for_pay * $hourly_rate;
$overtime_pay = $overtime_hours_for_pay * $overtime_rate;
$vacation_pay = $vacation_hours_for_pay * $hourly_rate;
$sick_pay = $sick_hours_for_pay * $hourly_rate;
$gross_pay = $regular_pay + $overtime_pay + $vacation_pay + $sick_pay;

// Mostrar detalles en formato HH:MM
$pdf->SetFont('Arial', '', 10);
$col1_width = 100;
$col2_width = 40;

$pdf->Cell($col1_width, 7, 'Regular Hours (' . decimalToTimeFormat($regular_hours) . ' @ $' . number_format($hourly_rate, 2) . '/hr):', 0, 0, 'L');
$pdf->Cell($col2_width, 7, '$' . number_format($regular_pay, 2), 0, 1, 'R');

// Mostrar horas de vacaciones si existen
if ($vacation_hours > 0) {
    $pdf->Cell($col1_width, 7, 'Vacation Hours (' . decimalToTimeFormat($vacation_hours) . ' @ $' . number_format($hourly_rate, 2) . '/hr):', 0, 0, 'L');
    $pdf->Cell($col2_width, 7, '$' . number_format($vacation_pay, 2), 0, 1, 'R');
}

// Mostrar horas de enfermedad si existen
if ($sick_hours > 0) {
    $pdf->Cell($col1_width, 7, 'Sick Hours (' . decimalToTimeFormat($sick_hours) . ' @ $' . number_format($hourly_rate, 2) . '/hr):', 0, 0, 'L');
    $pdf->Cell($col2_width, 7, '$' . number_format($sick_pay, 2), 0, 1, 'R');
}

if ($overtime_hours > 0) {
    $pdf->Cell($col1_width, 7, 'Overtime Hours (' . decimalToTimeFormat($overtime_hours) . ' @ $' . number_format($overtime_rate, 2) . '/hr):', 0, 0, 'L');
    $pdf->Cell($col2_width, 7, '$' . number_format($overtime_pay, 2), 0, 1, 'R');
}

$pdf->Ln(3);
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($col1_width, 8, 'Total Hours Worked:', 1, 0, 'L', true);
$pdf->Cell($col2_width, 8, decimalToTimeFormat($total_hours_worked + $vacation_hours + $sick_hours), 1, 1, 'R', true);

$pdf->Cell($col1_width, 8, 'Gross Pay:', 1, 0, 'L', true);
$pdf->Cell($col2_width, 8, '$' . number_format($gross_pay, 2), 1, 1, 'R', true);

$pdf->Ln(15);

// --- Sección de Firmas ---
$pdf->SetFont('Arial', 'I', 10);
$pdf->Cell(80, 10, '___________________________________', 0, 0, 'C');
$pdf->Cell(30, 10, '', 0, 0, 'C');
$pdf->Cell(80, 10, '___________________________________', 0, 1, 'C');
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(80, 5, 'Employee Signature', 0, 0, 'C');
$pdf->Cell(30, 5, '', 0, 0, 'C');
$pdf->Cell(80, 5, 'Supervisor Signature', 0, 1, 'C');

$pdf->Output('I', 'Timecard_Report.pdf'); // 'I' para mostrar en el navegador

?>