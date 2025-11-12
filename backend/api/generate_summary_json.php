<?php
error_reporting(E_ALL); 
ini_set('display_errors', 1);
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';

if (!isset($_GET['worker_id']) || !isset($_GET['week_year'])) {
    http_response_code(400);
    echo json_encode([
        'error' => true,
        'message' => 'Missing parameters: worker_id and week_year are required'
    ]);
    exit();
}

$worker_id = $_GET['worker_id'];
$week_year = $_GET['week_year'];

$db = new Database();
$conn = $db->getConnection();

/**
 * Convierte un valor TIME de MySQL a horas decimales
 */
function timeToDecimal($time_value) {
    if (empty($time_value) || is_null($time_value)) {
        return 0.0;
    }
    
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
    
    return $is_negative ? -$decimal : $decimal;
}

try {
    // === OBTENER INFORMACIÓN DEL TRABAJADOR ===
    $worker_query = "SELECT name, hourly_rate, overtime_rate
                     FROM workers WHERE worker_id = :worker_id";
    $stmt = $conn->prepare($worker_query);
    $stmt->bindParam(':worker_id', $worker_id);
    $stmt->execute();
    $worker = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $worker['fica_tax_rate'] = 0.00;
    $worker['federal_tax_rate'] = 0.00;

    if (!$worker) {
        http_response_code(404);
        echo json_encode([
            'error' => true,
            'message' => 'Worker not found'
        ]);
        exit();
    }

    // === CALCULAR FECHAS DE LA SEMANA ===
    $parts = explode('-W', strtoupper($week_year));
    if (count($parts) != 2) {
        http_response_code(400);
        echo json_encode([
            'error' => true,
            'message' => 'Invalid week_year format. Expected format: YYYY-WNN (e.g., 2025-W41)'
        ]);
        exit();
    }

    $year = (int)$parts[0];
    $week = (int)$parts[1];

    $week_start = new DateTime();
    $week_start->setISODate($year, $week, 1);
    $week_end = clone $week_start;
    $week_end->modify('+6 days');

    // === OBTENER REGISTROS ===
    $query = "SELECT fecha, tipo_registro, hora_entrada, hora_salida, 
              horas_regulares, horas_ot1, horas_ot2, horas_vac, horas_sic, horas_total, departamento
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
        echo json_encode([
            'error' => true,
            'message' => 'No time records found for this worker and week'
        ]);
        exit();
    }

    // === CALCULAR TOTALES DIRECTAMENTE DE LA BD (MISMA LÓGICA DEL PDF) ===
    $totals_from_db = ['reg' => 0, 'ot1' => 0, 'ot2' => 0, 'vac' => 0, 'sic' => 0];
    
    foreach ($all_records as $record) {
        $totals_from_db['reg'] += timeToDecimal($record['horas_regulares']);
        $totals_from_db['ot1'] += timeToDecimal($record['horas_ot1']);
        $totals_from_db['ot2'] += timeToDecimal($record['horas_ot2']);
        $totals_from_db['vac'] += timeToDecimal($record['horas_vac']);
        $totals_from_db['sic'] += timeToDecimal($record['horas_sic']);
    }

    // === PROCESAR DATOS POR DÍA (PARA MOSTRAR EN LA TABLA) ===
    $days_data = [];
    $week_totals = ['dcto' => 0, 'vacation' => 0, 'sick' => 0, 'regular' => 0, 'overtime' => 0, 'total' => 0];

    $grouped_by_date = [];
    foreach ($all_records as $rec) {
        $grouped_by_date[$rec['fecha']][] = $rec;
    }

    $current_date = clone $week_start;
    for ($day_num = 0; $day_num < 7; $day_num++) {
        $date_str = $current_date->format('Y-m-d');
        $day_name = $current_date->format('l');
        
        $day_info = [
            'date' => $current_date->format('m/d/Y'),
            'day_name' => $day_name,
            'in1' => '',
            'out1' => '',
            'in2' => '',
            'out2' => '',
            'breaks' => [],
            'dcto' => 0.0,
            'vacation' => 0.0,
            'sick' => 0.0,
            'regular' => 0.0,
            'overtime' => 0.0,
            'total' => 0.0
        ];
        
        if (isset($grouped_by_date[$date_str])) {
            $day_records = $grouped_by_date[$date_str];
            $day_reg = 0;
            $day_dcto = 0;
            $day_vac = 0;
            $day_sic = 0;
            $day_ot = 0;
            
            foreach ($day_records as $record) {
                $type = strtoupper(trim($record['tipo_registro']));
                
                // Separar descuentos de horas regulares positivas
                $reg_hours = timeToDecimal($record['horas_regulares']);
                
                if ($reg_hours < 0) {
                    $day_dcto += $reg_hours; // Acumular descuentos (valores negativos)
                } else {
                    $day_reg += $reg_hours; // Acumular horas regulares positivas
                }
                
                $day_vac += timeToDecimal($record['horas_vac']);
                $day_sic += timeToDecimal($record['horas_sic']);
                $day_ot += timeToDecimal($record['horas_ot1']) + timeToDecimal($record['horas_ot2']);
                
                // Procesar entradas/salidas para mostrar
                if ($type === 'LDW' || $type === 'LWW' || $type === 'LBM') {
                    if (!empty($record['hora_entrada'])) {
                        $day_info['in1'] = date('g:i A', strtotime($record['hora_entrada']));
                    }
                    if (!empty($record['hora_salida'])) {
                        $day_info['out2'] = date('g:i A', strtotime($record['hora_salida']));
                    }
                }
                
                if ($type === 'LUNCH') {
                    if (!empty($record['hora_entrada'])) {
                        $day_info['out1'] = date('g:i A', strtotime($record['hora_entrada']));
                    }
                    if (!empty($record['hora_salida'])) {
                        $day_info['in2'] = date('g:i A', strtotime($record['hora_salida']));
                    }
                }
                
                if ($type === 'BREAK') {
                    $break_info = [];
                    if (!empty($record['hora_entrada'])) {
                        $break_info['out'] = date('g:i A', strtotime($record['hora_entrada']));
                    }
                    if (!empty($record['hora_salida'])) {
                        $break_info['in'] = date('g:i A', strtotime($record['hora_salida']));
                    }
                    if (!empty($break_info)) {
                        $day_info['breaks'][] = $break_info;
                    }
                }
            }
            
            // Asignar valores separados
            $day_info['dcto'] = $day_dcto; // Será negativo o 0
            $day_info['vacation'] = max($day_vac, 0);
            $day_info['sick'] = max($day_sic, 0);
            $day_info['regular'] = max($day_reg, 0);
            $day_info['overtime'] = max($day_ot, 0);
            $day_info['total'] = $day_reg + $day_vac + $day_sic + $day_ot + $day_dcto; // El descuento resta automáticamente
        }
        
        $days_data[] = $day_info;
        
        $week_totals['dcto'] += $day_info['dcto'];
        $week_totals['vacation'] += $day_info['vacation'];
        $week_totals['sick'] += $day_info['sick'];
        $week_totals['regular'] += $day_info['regular'];
        $week_totals['overtime'] += $day_info['overtime'];
        $week_totals['total'] += $day_info['total'];
        
        $current_date->modify('+1 day');
    }

    // === CALCULAR PAGOS (MISMA LÓGICA QUE EL PDF) ===
    $total_hours_worked = $totals_from_db['reg'] + $totals_from_db['ot1'] + $totals_from_db['ot2'];
    $total_hours_worked = max($total_hours_worked, 0.0);
    
    // Las primeras 40 horas son regulares, el resto overtime
    $adjusted_regular = min($total_hours_worked, 40.0);
    $adjusted_overtime = max($total_hours_worked - 40.0, 0.0);
    $adjusted_vacation = max($totals_from_db['vac'], 0.0);
    $adjusted_sick = max($totals_from_db['sic'], 0.0);

    $adjusted_regular_for_pay = round($adjusted_regular, 2);
    $adjusted_overtime_for_pay = round($adjusted_overtime, 2);
    $adjusted_vacation_for_pay = round($adjusted_vacation, 2);
    $adjusted_sick_for_pay = round($adjusted_sick, 2);

    $regular_pay = $adjusted_regular_for_pay * floatval($worker['hourly_rate']);
    $vacation_pay = $adjusted_vacation_for_pay * floatval($worker['hourly_rate']);
    $sick_pay = $adjusted_sick_for_pay * floatval($worker['hourly_rate']);
    $overtime_pay = $adjusted_overtime_for_pay * floatval($worker['overtime_rate']);
    

    $gross_pay = $regular_pay + $vacation_pay + $sick_pay + $overtime_pay;
    $fica_deduction = $gross_pay * (floatval($worker['fica_tax_rate']) / 100);
    $federal_deduction = $gross_pay * (floatval($worker['federal_tax_rate']) / 100);
    $net_pay = $gross_pay - $fica_deduction - $federal_deduction;

    // === VERIFICAR SI HAY DATOS GUARDADOS ===
    $salary = 0;
    $bonuses = 0;
    $commissions = 0;
    $has_saved_data = false;
    
    try {
        $saved_query = "SELECT salary, bonuses, commissions, gross_pay, fica_deduction, 
                        federal_deduction, net_pay, created_at, updated_at 
                        FROM weekly_payment_summary 
                        WHERE worker_id = :worker_id AND week_year = :week_year 
                        LIMIT 1";
        $stmt_saved = $conn->prepare($saved_query);
        $stmt_saved->execute([':worker_id' => $worker_id, ':week_year' => $week_year]);
        $saved_data = $stmt_saved->fetch(PDO::FETCH_ASSOC);

        if ($saved_data) {
            $has_saved_data = true;
            $salary = floatval($saved_data['salary']);
            $bonuses = floatval($saved_data['bonuses']);
            $commissions = floatval($saved_data['commissions']);
            $gross_pay = floatval($saved_data['gross_pay']);
            $fica_deduction = floatval($saved_data['fica_deduction']);
            $federal_deduction = floatval($saved_data['federal_deduction']);
            $net_pay = floatval($saved_data['net_pay']);
        }
    } catch (PDOException $e) {
        error_log("Error checking saved data: " . $e->getMessage());
    }

    // === RESPUESTA JSON ===
    $response = [
        'success' => true,
        'has_saved_data' => $has_saved_data,
        'worker' => [
            'name' => $worker['name'],
            'hourly_rate' => number_format($worker['hourly_rate'], 2),
            'overtime_rate' => number_format($worker['overtime_rate'], 2),
            'fica_tax_rate' => number_format($worker['fica_tax_rate'], 2),
            'federal_tax_rate' => number_format($worker['federal_tax_rate'], 2)
        ],
        'week_year' => $week_year,
        'week_dates' => [
            'start' => $week_start->format('m/d/Y'),
            'end' => $week_end->format('m/d/Y')
        ],
        'days' => $days_data,
        'week_totals' => [
            'dcto' => round($week_totals['dcto'], 2),
            'vacation' => round($week_totals['vacation'], 2),
            'sick' => round($week_totals['sick'], 2),
            'regular' => round($week_totals['regular'], 2),
            'overtime' => round($week_totals['overtime'], 2),
            'total' => round($week_totals['total'], 2)
        ],
        'adjusted_hours' => [
            'regular' => round($adjusted_regular, 2),
            'vacation' => round($adjusted_vacation, 2),
            'sick' => round($adjusted_sick, 2),
            'overtime' => round($adjusted_overtime, 2)
        ],
        'payments' => [
            'salary' => round($salary, 2),
            'regular_pay' => round($regular_pay, 2),
            'vacation_pay' => round($vacation_pay, 2),
            'sick_pay' => round($sick_pay, 2),
            'overtime_pay' => round($overtime_pay, 2),
            'bonuses' => round($bonuses, 2),
            'commissions' => round($commissions, 2),
            'gross_pay' => round($gross_pay, 2),
            'fica_deduction' => round($fica_deduction, 2),
            'federal_deduction' => round($federal_deduction, 2),
            'net_pay' => round($net_pay, 2)
        ]
    ];

    echo json_encode($response, JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Internal server error: ' . $e->getMessage()
    ]);
}
?>