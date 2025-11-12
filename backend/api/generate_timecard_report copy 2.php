<?php
// api/generate_timecard_report.php

require_once '../config/database.php';

// Ruta corregida y validación de existencia del archivo FPDF
$fpdf_path = __DIR__ . '/../libs/fpdf/fpdf.php';
if (!file_exists($fpdf_path)) {
    die('Error: No se encuentra el archivo FPDF en la ruta esperada.');
}
require_once $fpdf_path;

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

$current_day = '';
foreach ($records as $record) {
    $day_of_week = date('D m/d/y', strtotime($record['fecha']));
    
    $date_display = ($day_of_week != $current_day) ? $day_of_week : '';
    if ($date_display != '') $current_day = $day_of_week;

    // Función auxiliar para formatear solo si no es nulo
    $format_if_not_null = function($value) {
        return !is_null($value) && $value !== '' ? number_format((float)$value, 2) : '';
    };

    $pdf->Cell($w[0], 6, $date_display, 'LR', 0, 'L');
    $pdf->Cell($w[1], 6, $record['departamento'], 'LR', 0, 'C');
    $pdf->Cell($w[2], 6, $record['hora_entrada'] ? date('h:i A', strtotime($record['hora_entrada'])) : '', 'LR', 0, 'C');
    $pdf->Cell($w[3], 6, $record['hora_salida'] ? date('h:i A', strtotime($record['hora_salida'])) : '', 'LR', 0, 'C');
    $pdf->Cell($w[4], 6, $format_if_not_null($record['horas_regulares']), 'LR', 0, 'R');
    $pdf->Cell($w[5], 6, $format_if_not_null($record['horas_ot1']), 'LR', 0, 'R');
    $pdf->Cell($w[6], 6, $format_if_not_null($record['horas_ot2']), 'LR', 0, 'R');
    $pdf->Cell($w[7], 6, $format_if_not_null($record['horas_vac']), 'LR', 0, 'R');
    $pdf->Cell($w[8], 6, $format_if_not_null($record['horas_hol']), 'LR', 0, 'R');
    $pdf->Cell($w[9], 6, $format_if_not_null($record['horas_sic']), 'LR', 0, 'R');
    $pdf->Cell($w[10], 6, $format_if_not_null($record['horas_oth']), 'LR', 0, 'R');
    $pdf->Cell($w[11], 6, $format_if_not_null($record['horas_total']), 'LR', 0, 'R');
    $pdf->Ln();

    // Sumar a los totales
    $totals['reg'] += (float)$record['horas_regulares'];
    $totals['ot1'] += (float)$record['horas_ot1'];
    $totals['ot2'] += (float)$record['horas_ot2'];
    $totals['vac'] += (float)$record['horas_vac'];
    $totals['hol'] += (float)$record['horas_hol'];
    $totals['sic'] += (float)$record['horas_sic'];
    $totals['oth'] += (float)$record['horas_oth'];
    $totals['total'] += (float)$record['horas_regulares'] + (float)$record['horas_ot1'] + (float)$record['horas_ot2'] + (float)$record['horas_vac'] + (float)$record['horas_hol'] + (float)$record['horas_sic'] + (float)$record['horas_oth'];
}
// Línea de cierre de la tabla
$pdf->Cell(array_sum($w), 0, '', 'T');
$pdf->Ln();

// --- Fila de Totales ---
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell($w[0] + $w[1] + $w[2] + $w[3], 7, 'TOTALS', 1, 0, 'R', true);
$pdf->Cell($w[4], 7, number_format($totals['reg'], 2), 1, 0, 'R', true);
$pdf->Cell($w[5], 7, number_format($totals['ot1'], 2), 1, 0, 'R', true);
$pdf->Cell($w[6], 7, number_format($totals['ot2'], 2), 1, 0, 'R', true);
$pdf->Cell($w[7], 7, number_format($totals['vac'], 2), 1, 0, 'R', true);
$pdf->Cell($w[8], 7, number_format($totals['hol'], 2), 1, 0, 'R', true);
$pdf->Cell($w[9], 7, number_format($totals['sic'], 2), 1, 0, 'R', true);
$pdf->Cell($w[10], 7, number_format($totals['oth'], 2), 1, 0, 'R', true);
$pdf->Cell($w[11], 7, number_format($totals['total'], 2), 1, 0, 'R', true);
$pdf->Ln(15);

// --- NUEVA SECCIÓN: Cálculo de Pago ---
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, 'PAYMENT CALCULATION', 0, 1, 'L');
$pdf->Ln(3);

// Tarifas
$hourly_rate = (float)$worker['hourly_rate'];
$overtime_rate = (float)$worker['overtime_rate'];

// RECALCULAR: Las primeras 40 horas son regulares, el resto es overtime
$total_hours_worked = $totals['reg'] + $totals['ot1'] + $totals['ot2'];
$regular_hours = min($total_hours_worked, 40.0);
$overtime_hours = max($total_hours_worked - 40.0, 0.0);

// Calcular pagos
$regular_pay = $regular_hours * $hourly_rate;
$overtime_pay = $overtime_hours * $overtime_rate;
$gross_pay = $regular_pay + $overtime_pay;

// Mostrar detalles
$pdf->SetFont('Arial', '', 10);
$col1_width = 100;
$col2_width = 40;

$pdf->Cell($col1_width, 7, 'Regular Hours (' . number_format($regular_hours, 2) . ' hrs @ $' . number_format($hourly_rate, 2) . '/hr):', 0, 0, 'L');
$pdf->Cell($col2_width, 7, '$' . number_format($regular_pay, 2), 0, 1, 'R');

$pdf->Cell($col1_width, 7, 'Overtime Hours (' . number_format($overtime_hours, 2) . ' hrs @ $' . number_format($overtime_rate, 2) . '/hr):', 0, 0, 'L');
$pdf->Cell($col2_width, 7, '$' . number_format($overtime_pay, 2), 0, 1, 'R');

$pdf->Ln(3);
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($col1_width, 8, 'Total Hours:', 1, 0, 'L', true);
$pdf->Cell($col2_width, 8, number_format($total_hours_worked, 2), 1, 1, 'R', true);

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