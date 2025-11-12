<?php
error_reporting(E_ALL); 
ini_set('display_errors', 1);
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
$fpdf_path = __DIR__ . '/../libs/fpdf/fpdf.php';
if (!file_exists($fpdf_path)) {
    http_response_code(500); 
    die('Error: FPDF library not found.');
}
require_once $fpdf_path;

if (!isset($_GET['worker_id']) || !isset($_GET['week_year'])) {
    http_response_code(400); 
    die("Error: Missing parameters.");
}

$worker_id = $_GET['worker_id'];
$week_year = $_GET['week_year'];

$db = new Database();
$conn = $db->getConnection();

// === OBTENER INFORMACIÓN DEL TRABAJADOR ===
$worker_query = "SELECT name, hourly_rate, overtime_rate, fica_tax_rate, federal_tax_rate 
                 FROM workers WHERE worker_id = :worker_id";
$stmt = $conn->prepare($worker_query);
$stmt->bindParam(':worker_id', $worker_id);
$stmt->execute();
$worker = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$worker) {
    http_response_code(404); 
    die("Error: Worker not found.");
}

// === CALCULAR FECHAS DE LA SEMANA ===
$parts = explode('-W', strtoupper($week_year));
if (count($parts) != 2) {
    http_response_code(400); 
    die("Error: Invalid week_year format.");
}

$year = (int)$parts[0];
$week = (int)$parts[1];

$week_start = new DateTime();
$week_start->setISODate($year, $week, 1);
$week_end = clone $week_start;
$week_end->modify('+6 days');

// === OBTENER REGISTROS ===
$query = "SELECT fecha, tipo_registro, hora_entrada, hora_salida, horas_regulares, horas_total, departamento
          FROM registros_horas 
          WHERE worker_id = :worker_id AND week_year = :week_year
          ORDER BY fecha ASC, hora_entrada ASC";
$stmt = $conn->prepare($query);
$stmt->execute([':worker_id' => $worker_id, ':week_year' => $week_year]);
$all_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($all_records)) {
    $first_record_date = new DateTime($all_records[0]['fecha']);
    $first_record_week = $first_record_date->format('o-\WW');
    
    if ($first_record_week !== $week_year) {
        $week_start = clone $first_record_date;
        $week_start->modify('monday this week');
        $week_end = clone $week_start;
        $week_end->modify('+6 days');
    }
}

if (empty($all_records)) {
    http_response_code(404); 
    die("Error: No time records found.");
}

// === PROCESAR DATOS POR DÍA ===
$days_data = [];
$week_totals = ['dcto' => 0, 'vacation' => 0, 'regular' => 0, 'overtime' => 0, 'total' => 0];

$grouped_by_date = [];
foreach ($all_records as $rec) {
    $grouped_by_date[$rec['fecha']][] = $rec;
}

$current_date = clone $week_start;
for ($day_num = 0; $day_num < 7; $day_num++) {
    $date_str = $current_date->format('Y-m-d');
    $day_name = $current_date->format('l');
    
    $day_info = [
        'date' => $date_str,
        'day_name' => $day_name,
        'in1' => '', 'out1' => '', 'in2' => '', 'out2' => '',
        'break_out' => '', 'break_in' => '',  // NUEVO: columnas para break
        'dcto' => 0, 'vacation' => 0, 'regular' => 0, 'overtime' => 0, 'total' => 0
    ];
    
    if (isset($grouped_by_date[$date_str])) {
        $day_records = $grouped_by_date[$date_str];
        $ldw_hours = 0;
        $total_discounts = 0;
        
        foreach ($day_records as $record) {
            $type = strtoupper(trim($record['tipo_registro']));
            
            if ($type === 'LDW' || $type === 'LWW' || $type === 'LBM') {
                if (!empty($record['hora_entrada'])) {
                    $day_info['in1'] = date('g:i A', strtotime($record['hora_entrada']));
                }
                if (!empty($record['hora_salida'])) {
                    $day_info['out2'] = date('g:i A', strtotime($record['hora_salida']));
                }
                
                if (!empty($record['hora_entrada']) && !empty($record['hora_salida'])) {
                    $start = new DateTime($record['hora_entrada']);
                    $end = new DateTime($record['hora_salida']);
                    $diff = $end->getTimestamp() - $start->getTimestamp();
                    $ldw_hours = $diff / 3600;
                } else if (!empty($record['horas_total'])) {
                    $ldw_hours = floatval($record['horas_total']);
                }
            }
            
            if ($type === 'LUNCH') {
                if (!empty($record['hora_entrada'])) {
                    $day_info['out1'] = date('g:i A', strtotime($record['hora_entrada']));
                }
                if (!empty($record['hora_salida'])) {
                    $day_info['in2'] = date('g:i A', strtotime($record['hora_salida']));
                }
                
                if (!empty($record['hora_entrada']) && !empty($record['hora_salida'])) {
                    $start = new DateTime($record['hora_entrada']);
                    $end = new DateTime($record['hora_salida']);
                    $diff = $end->getTimestamp() - $start->getTimestamp();
                    $lunch_hours = -($diff / 3600);
                    $total_discounts += $lunch_hours;
                } else if (!empty($record['horas_regulares']) && floatval($record['horas_regulares']) < 0) {
                    $total_discounts += floatval($record['horas_regulares']);
                }
            }
            
            // NUEVO: Procesar registros de BREAK
            if ($type === 'BREAK') {
                if (!empty($record['hora_entrada'])) {
                    $day_info['break_out'] = date('g:i A', strtotime($record['hora_entrada']));
                }
                if (!empty($record['hora_salida'])) {
                    $day_info['break_in'] = date('g:i A', strtotime($record['hora_salida']));
                }
                
                if (!empty($record['horas_regulares']) && floatval($record['horas_regulares']) < 0) {
                    $total_discounts += floatval($record['horas_regulares']);
                }
            }
        }
        
        $day_info['dcto'] = $total_discounts;
        $net_hours = $ldw_hours + $total_discounts;
        
        if ($net_hours > 8) {
            $day_info['regular'] = 8.00;
            $day_info['overtime'] = $net_hours - 8;
        } else {
            $day_info['regular'] = max(0, $net_hours);
            $day_info['overtime'] = 0;
        }
        
        $day_info['total'] = $net_hours;
    }
    
    $days_data[] = $day_info;
    
    $week_totals['dcto'] += $day_info['dcto'];
    $week_totals['vacation'] += $day_info['vacation'];
    $week_totals['regular'] += $day_info['regular'];
    $week_totals['overtime'] += $day_info['overtime'];
    $week_totals['total'] += $day_info['total'];
    
    $current_date->modify('+1 day');
}

// === CALCULAR PAGOS ===
$adjusted_regular = $week_totals['regular'];
$adjusted_overtime = $week_totals['overtime'];

if ($adjusted_regular < 40 && $adjusted_overtime > 0) {
    $hours_needed = 40 - $adjusted_regular;
    $hours_to_move = min($hours_needed, $adjusted_overtime);
    
    $adjusted_regular += $hours_to_move;
    $adjusted_overtime -= $hours_to_move;
}

$regular_pay = $adjusted_regular * floatval($worker['hourly_rate']);
$overtime_pay = $adjusted_overtime * floatval($worker['overtime_rate']);
$gross_pay = $regular_pay + $overtime_pay;
$fica_deduction = $gross_pay * (floatval($worker['fica_tax_rate']) / 100);
$federal_deduction = $gross_pay * (floatval($worker['federal_tax_rate']) / 100);
$net_pay = $gross_pay - $fica_deduction - $federal_deduction;

// === GENERAR PDF ===
class WeeklyPDF extends FPDF {
    function Header() {
        $this->SetFont('Arial', 'B', 18);
        $this->Cell(0, 10, 'WEEKLY TIME SHEETS', 0, 1, 'C');
        $this->Cell(0, 10, 'Las Delicias Import LLC', 0, 1, 'C');
        $this->Ln(3);
    }
}

$pdf = new WeeklyPDF('L', 'mm', 'Letter'); // CAMBIADO A LANDSCAPE
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 15);

// Info del empleado
$pdf->SetFillColor(245, 245, 245);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 7, 'Employee:', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(70, 7, $worker['name'], 1, 0, 'L');
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 7, 'Start Date:', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(65, 7, $week_start->format('m/d/Y'), 1, 1, 'L');

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 7, 'Pay Period:', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(70, 7, $week_year, 1, 0, 'L');
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(30, 7, 'End Date:', 1, 0, 'L', true);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(65, 7, $week_end->format('m/d/Y'), 1, 1, 'L');
$pdf->Ln(5);

// Tabla de horas con columnas BREAK
$pdf->SetFillColor(230, 230, 230);
$pdf->SetFont('Arial', 'B', 7);
$headers = ['Day', 'Date', 'In', 'Out', 'In', 'Out', 'Break Out', 'Break In', 'Dcto', 'Vac hrs', 'Reg hrs', 'OT hrs', 'Total'];
$widths = [16, 18, 12, 12, 12, 12, 14, 14, 12, 14, 14, 14, 14];

foreach ($headers as $i => $header) {
    $pdf->Cell($widths[$i], 7, $header, 1, 0, 'C', true);
}
$pdf->Ln();

// Datos
$pdf->SetFont('Arial', '', 8);
foreach ($days_data as $day) {
    $pdf->Cell($widths[0], 6, substr($day['day_name'], 0, 3), 1, 0, 'L');
    $pdf->Cell($widths[1], 6, date('m/d/Y', strtotime($day['date'])), 1, 0, 'C');
    $pdf->Cell($widths[2], 6, $day['in1'], 1, 0, 'C');
    $pdf->Cell($widths[3], 6, $day['out1'], 1, 0, 'C');
    $pdf->Cell($widths[4], 6, $day['in2'], 1, 0, 'C');
    $pdf->Cell($widths[5], 6, $day['out2'], 1, 0, 'C');
    $pdf->Cell($widths[6], 6, $day['break_out'], 1, 0, 'C');  // BREAK OUT
    $pdf->Cell($widths[7], 6, $day['break_in'], 1, 0, 'C');   // BREAK IN
    $pdf->Cell($widths[8], 6, number_format($day['dcto'], 2), 1, 0, 'C');
    $pdf->Cell($widths[9], 6, number_format($day['vacation'], 2), 1, 0, 'C');
    $pdf->Cell($widths[10], 6, number_format($day['regular'], 2), 1, 0, 'C');
    $pdf->Cell($widths[11], 6, number_format($day['overtime'], 2), 1, 0, 'C');
    $pdf->Cell($widths[12], 6, number_format($day['total'], 2), 1, 1, 'C');
}

// Totales
$pdf->SetFont('Arial', 'B', 8);
$pdf->SetFillColor(230, 230, 230);
$total_label_width = array_sum(array_slice($widths, 0, 8));
$pdf->Cell($total_label_width, 7, 'Total Hours:', 1, 0, 'R', true);
$pdf->Cell($widths[8], 7, number_format($week_totals['dcto'], 2), 1, 0, 'C', true);
$pdf->Cell($widths[9], 7, number_format($week_totals['vacation'], 2), 1, 0, 'C', true);
$pdf->Cell($widths[10], 7, number_format($week_totals['regular'], 2), 1, 0, 'C', true);
$pdf->Cell($widths[11], 7, number_format($week_totals['overtime'], 2), 1, 0, 'C', true);
$pdf->Cell($widths[12], 7, number_format($week_totals['total'], 2), 1, 1, 'C', true);
$pdf->Ln(8);

// Resumen de pago (dos columnas)
$col_width = 55;
$value_width = 30;
$col_spacing = 10;
$col1_x = $pdf->GetX();
$col2_x = $col1_x + $col_width + $value_width + $col_spacing;

// COLUMNA 1: Pay Summary
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(240, 240, 240);
$pdf->Cell($col_width + $value_width, 7, 'Pay Summary', 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 10);
$y_start = $pdf->GetY();

$pdf->Cell($col_width, 6, 'Total hrs', 1, 0, 'L');
$pdf->Cell($value_width, 6, number_format($week_totals['total'], 2), 1, 1, 'R');

$pdf->Cell($col_width, 6, 'Regular hrs (' . number_format($adjusted_regular, 2) . ')', 1, 0, 'L');
$pdf->Cell($value_width, 6, '$' . number_format($regular_pay, 2), 1, 1, 'R');

$pdf->Cell($col_width, 6, 'Overtime hrs (' . number_format($adjusted_overtime, 2) . ')', 1, 0, 'L');
$pdf->Cell($value_width, 6, '$' . number_format($overtime_pay, 2), 1, 1, 'R');

$pdf->Cell($col_width, 6, 'Total Gross Pay', 1, 0, 'L');
$pdf->Cell($value_width, 6, '$' . number_format($gross_pay, 2), 1, 1, 'R');

$pdf->Cell($col_width, 6, 'Hourly rate', 1, 0, 'L');
$pdf->Cell($value_width, 6, '$' . number_format($worker['hourly_rate'], 2), 1, 1, 'R');

$pdf->Cell($col_width, 6, 'Overtime rate', 1, 0, 'L');
$pdf->Cell($value_width, 6, '$' . number_format($worker['overtime_rate'], 2), 1, 1, 'R');

// COLUMNA 2: Taxes
$pdf->SetXY($col2_x, $y_start - 7);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell($col_width + $value_width, 7, 'Taxes', 1, 1, 'C', true);

$pdf->SetX($col2_x);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell($col_width, 6, 'FICA (' . number_format($worker['fica_tax_rate'], 2) . '%)', 1, 0, 'L');
$pdf->Cell($value_width, 6, '-$' . number_format($fica_deduction, 2), 1, 1, 'R');

$pdf->SetX($col2_x);
$pdf->Cell($col_width, 6, 'Federal (' . number_format($worker['federal_tax_rate'], 2) . '%)', 1, 0, 'L');
$pdf->Cell($value_width, 6, '-$' . number_format($federal_deduction, 2), 1, 1, 'R');

// Filas vacías para alinear
for ($i = 0; $i < 3; $i++) {
    $pdf->SetX($col2_x);
    $pdf->Cell($col_width, 6, '', 1, 0, 'L');
    $pdf->Cell($value_width, 6, '', 1, 1, 'R');
}

// Total Net Pay
$pdf->SetX($col2_x);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(230, 230, 230);
$pdf->Cell($col_width, 6, 'Total Net Pay', 1, 0, 'R', true);
$pdf->Cell($value_width, 6, '$' . number_format($net_pay, 2), 1, 1, 'R', true);

$filename = 'WeeklyTimeSheet_' . $worker['name'] . '_' . $week_year . '.pdf';
$pdf->Output('I', $filename);
?>