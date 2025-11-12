<?php
ob_start();
header("Content-Type: text/html; charset=UTF-8");
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    header("Content-Type: application/json");
    require_once '../config/database.php';
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "INSERT INTO weekly_payment_summary 
                  (worker_id, week_year, total_hours, regular_hours, overtime_hours, 
                   regular_pay, overtime_pay, bonuses, commissions, gross_pay, 
                   fica_rate, fica_deduction, federal_rate, federal_deduction, net_pay)
                  VALUES 
                  (:worker_id, :week_year, :total_hours, :regular_hours, :overtime_hours,
                   :regular_pay, :overtime_pay, :bonuses, :commissions, :gross_pay,
                   :fica_rate, :fica_deduction, :federal_rate, :federal_deduction, :net_pay)
                  ON DUPLICATE KEY UPDATE
                  total_hours = :total_hours,
                  regular_hours = :regular_hours,
                  overtime_hours = :overtime_hours,
                  regular_pay = :regular_pay,
                  overtime_pay = :overtime_pay,
                  bonuses = :bonuses,
                  commissions = :commissions,
                  gross_pay = :gross_pay,
                  fica_rate = :fica_rate,
                  fica_deduction = :fica_deduction,
                  federal_rate = :federal_rate,
                  federal_deduction = :federal_deduction,
                  net_pay = :net_pay,
                  updated_at = CURRENT_TIMESTAMP";
        
        $stmt = $conn->prepare($query);
        $stmt->execute($data);
        
        echo json_encode(['success' => true, 'message' => 'Datos guardados correctamente']);
        exit();
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al guardar: ' . $e->getMessage()]);
        exit();
    }
}

// Si es OPTIONS, responder para CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Para GET, establecer content type HTML
header("Content-Type: text/html; charset=UTF-8");

require_once '../config/database.php';

if (!isset($_GET['worker_id']) || !isset($_GET['week_year'])) {
    http_response_code(400); 
    die("Error: Missing parameters.");
}

$worker_id = $_GET['worker_id'];
$week_year = $_GET['week_year'];

$db = new Database();
$conn = $db->getConnection();

// === OBTENER INFORMACIÓN DEL TRABAJADOR ===
$worker_query = "SELECT name, hourly_rate, overtime_rate FROM workers WHERE worker_id = :worker_id";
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
        'break_out' => '', 'break_in' => '',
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

// === VERIFICAR SI YA EXISTEN DATOS GUARDADOS ===
$saved_query = "SELECT * FROM weekly_payment_summary WHERE worker_id = :worker_id AND week_year = :week_year";
$stmt = $conn->prepare($saved_query);
$stmt->execute([':worker_id' => $worker_id, ':week_year' => $week_year]);
$saved_data = $stmt->fetch(PDO::FETCH_ASSOC);

// Si existen datos guardados, usar esos valores
if ($saved_data) {
    $bonuses = $saved_data['bonuses'];
    $commissions = $saved_data['commissions'];
    $fica_rate = $saved_data['fica_rate'];
    $federal_rate = $saved_data['federal_rate'];
    $gross_pay = $saved_data['gross_pay'];
    $fica_deduction = $saved_data['fica_deduction'];
    $federal_deduction = $saved_data['federal_deduction'];
    $net_pay = $saved_data['net_pay'];
} else {
    // Valores por defecto
    $bonuses = 0;
    $commissions = 0;
    $fica_rate = 7.65;
    $federal_rate = 7.67;
    $gross_pay = $regular_pay + $overtime_pay;
    $fica_deduction = $gross_pay * ($fica_rate / 100);
    $federal_deduction = $gross_pay * ($federal_rate / 100);
    $net_pay = $gross_pay - $fica_deduction - $federal_deduction;
}
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weekly Time Sheet - <?php echo htmlspecialchars($worker['name']); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1, h2 { text-align: center; margin-bottom: 10px; }
        h1 { font-size: 24px; }
        h2 { font-size: 20px; margin-bottom: 20px; }
        
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 30px; }
        .info-row { display: grid; grid-template-columns: 120px 1fr; }
        .info-label { background: #f5f5f5; padding: 8px; font-weight: bold; border: 1px solid #ddd; }
        .info-value { padding: 8px; border: 1px solid #ddd; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 11px; }
        th { background: #e6e6e6; padding: 8px 4px; border: 1px solid #000; text-align: center; font-weight: bold; }
        td { padding: 6px 4px; border: 1px solid #000; text-align: center; }
        .day-col { text-align: left; }
        .total-row { background: #e6e6e6; font-weight: bold; }
        
        .summary-container { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 30px; }
        .summary-box { border: 2px solid #ddd; }
        .summary-title { background: #f0f0f0; padding: 10px; text-align: center; font-weight: bold; border-bottom: 2px solid #ddd; }
        .summary-row { display: grid; grid-template-columns: 1fr auto; border-bottom: 1px solid #ddd; }
        .summary-row:last-child { border-bottom: none; }
        .summary-label { padding: 8px 12px; }
        .summary-value { padding: 8px 12px; text-align: right; min-width: 120px; border-left: 1px solid #ddd; }
        .summary-value input { width: 100%; border: none; text-align: right; font-family: inherit; font-size: inherit; }
        .summary-value input:focus { outline: 2px solid #4CAF50; background: #fffacd; }
        .editable { background: #fffacd; }
        .total-net { background: #e6e6e6; font-weight: bold; font-size: 14px; }
        
        .btn-container { text-align: center; margin-top: 30px; }
        .btn-save { background: #4CAF50; color: white; padding: 15px 40px; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; font-weight: bold; }
        .btn-save:hover { background: #45a049; }
        .btn-save:active { transform: scale(0.98); }
        
        .message { padding: 15px; margin: 20px 0; border-radius: 5px; text-align: center; display: none; }
        .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        @media print {
            .btn-container { display: none; }
            .editable { background: white; }
            body { background: white; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>WEEKLY TIME SHEETS</h1>
        <h2>Las Delicias Import LLC</h2>
        
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Employee:</div>
                <div class="info-value"><?php echo htmlspecialchars($worker['name']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Start Date:</div>
                <div class="info-value"><?php echo $week_start->format('m/d/Y'); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Pay Period:</div>
                <div class="info-value"><?php echo $week_year; ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">End Date:</div>
                <div class="info-value"><?php echo $week_end->format('m/d/Y'); ?></div>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Day</th>
                    <th>Date</th>
                    <th>In</th>
                    <th>Out</th>
                    <th>In</th>
                    <th>Out</th>
                    <th>Break Out</th>
                    <th>Break In</th>
                    <th>Dcto</th>
                    <th>Vac hrs</th>
                    <th>Reg hrs</th>
                    <th>OT hrs</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($days_data as $day): ?>
                <tr>
                    <td class="day-col"><?php echo substr($day['day_name'], 0, 3); ?></td>
                    <td><?php echo date('m/d/Y', strtotime($day['date'])); ?></td>
                    <td><?php echo $day['in1']; ?></td>
                    <td><?php echo $day['out1']; ?></td>
                    <td><?php echo $day['in2']; ?></td>
                    <td><?php echo $day['out2']; ?></td>
                    <td><?php echo $day['break_out']; ?></td>
                    <td><?php echo $day['break_in']; ?></td>
                    <td><?php echo number_format($day['dcto'], 2); ?></td>
                    <td><?php echo number_format($day['vacation'], 2); ?></td>
                    <td><?php echo number_format($day['regular'], 2); ?></td>
                    <td><?php echo number_format($day['overtime'], 2); ?></td>
                    <td><?php echo number_format($day['total'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="8">Total Hours:</td>
                    <td><?php echo number_format($week_totals['dcto'], 2); ?></td>
                    <td><?php echo number_format($week_totals['vacation'], 2); ?></td>
                    <td><?php echo number_format($week_totals['regular'], 2); ?></td>
                    <td><?php echo number_format($week_totals['overtime'], 2); ?></td>
                    <td><?php echo number_format($week_totals['total'], 2); ?></td>
                </tr>
            </tbody>
        </table>
        
        <div class="summary-container">
            <div class="summary-box">
                <div class="summary-title">Pay Summary</div>
                <div class="summary-row">
                    <div class="summary-label">Total hrs</div>
                    <div class="summary-value" id="display_total_hours"><?php echo number_format($week_totals['total'], 2); ?></div>
                </div>
                <div class="summary-row">
                    <div class="summary-label">Regular hrs (<?php echo number_format($adjusted_regular, 2); ?>)</div>
                    <div class="summary-value" id="display_regular_pay">$<?php echo number_format($regular_pay, 2); ?></div>
                </div>
                <div class="summary-row">
                    <div class="summary-label">Overtime hrs (<?php echo number_format($adjusted_overtime, 2); ?>)</div>
                    <div class="summary-value" id="display_overtime_pay">$<?php echo number_format($overtime_pay, 2); ?></div>
                </div>
                <div class="summary-row">
                    <div class="summary-label">Bonuses</div>
                    <div class="summary-value editable">
                        <input type="number" id="bonuses" value="<?php echo number_format($bonuses, 2, '.', ''); ?>" step="0.01" min="0">
                    </div>
                </div>
                <div class="summary-row">
                    <div class="summary-label">Commissions</div>
                    <div class="summary-value editable">
                        <input type="number" id="commissions" value="<?php echo number_format($commissions, 2, '.', ''); ?>" step="0.01" min="0">
                    </div>
                </div>
                <div class="summary-row">
                    <div class="summary-label"><strong>Total Gross Pay</strong></div>
                    <div class="summary-value" id="display_gross_pay"><strong>$<?php echo number_format($gross_pay, 2); ?></strong></div>
                </div>
                <div class="summary-row">
                    <div class="summary-label">Hourly rate</div>
                    <div class="summary-value">$<?php echo number_format($worker['hourly_rate'], 2); ?></div>
                </div>
                <div class="summary-row">
                    <div class="summary-label">Overtime rate</div>
                    <div class="summary-value">$<?php echo number_format($worker['overtime_rate'], 2); ?></div>
                </div>
            </div>
            
            <div class="summary-box">
                <div class="summary-title">Taxes</div>
                <div class="summary-row">
                    <div class="summary-label">FICA (
                        <input type="number" id="fica_rate" value="<?php echo number_format($fica_rate, 2, '.', ''); ?>" 
                               step="0.01" min="0" max="100" style="width: 50px; border: 1px solid #ccc; padding: 2px;">%)
                    </div>
                    <div class="summary-value" id="display_fica">-$<?php echo number_format($fica_deduction, 2); ?></div>
                </div>
                <div class="summary-row">
                    <div class="summary-label">Federal (
                        <input type="number" id="federal_rate" value="<?php echo number_format($federal_rate, 2, '.', ''); ?>" 
                               step="0.01" min="0" max="100" style="width: 50px; border: 1px solid #ccc; padding: 2px;">%)
                    </div>
                    <div class="summary-value" id="display_federal">-$<?php echo number_format($federal_deduction, 2); ?></div>
                </div>
                <div class="summary-row" style="height: 120px;">
                    <div class="summary-label"></div>
                    <div class="summary-value"></div>
                </div>
                <div class="summary-row total-net">
                    <div class="summary-label">Total Net Pay</div>
                    <div class="summary-value" id="display_net_pay">$<?php echo number_format($net_pay, 2); ?></div>
                </div>
            </div>
        </div>
        
        <div class="message" id="message"></div>
        
        <div class="btn-container">
            <button class="btn-save" onclick="savePaymentData()">Guardar Información</button>
        </div>
    </div>
    
    <script>
        const workerData = {
            worker_id: '<?php echo $worker_id; ?>',
            week_year: '<?php echo $week_year; ?>',
            total_hours: <?php echo $week_totals['total']; ?>,
            regular_hours: <?php echo $adjusted_regular; ?>,
            overtime_hours: <?php echo $adjusted_overtime; ?>,
            regular_pay: <?php echo $regular_pay; ?>,
            overtime_pay: <?php echo $overtime_pay; ?>,
            hourly_rate: <?php echo $worker['hourly_rate']; ?>,
            overtime_rate: <?php echo $worker['overtime_rate']; ?>
        };
        
        function calculateTotals() {
            const bonuses = parseFloat(document.getElementById('bonuses').value) || 0;
            const commissions = parseFloat(document.getElementById('commissions').value) || 0;
            const ficaRate = parseFloat(document.getElementById('fica_rate').value) || 0;
            const federalRate = parseFloat(document.getElementById('federal_rate').value) || 0;
            
            const grossPay = workerData.regular_pay + workerData.overtime_pay + bonuses + commissions;
            const ficaDeduction = grossPay * (ficaRate / 100);
            const federalDeduction = grossPay * (federalRate / 100);
            const netPay = grossPay - ficaDeduction - federalDeduction;
            
            document.getElementById('display_gross_pay').innerHTML = '<strong>$' + grossPay.toFixed(2) + '</strong>';
            document.getElementById('display_fica').textContent = '-$' + ficaDeduction.toFixed(2);
            document.getElementById('display_federal').textContent = '-$' + federalDeduction.toFixed(2);
            document.getElementById('display_net_pay').textContent = '$' + netPay.toFixed(2);
            
            return { grossPay, ficaDeduction, federalDeduction, netPay, bonuses, commissions, ficaRate, federalRate };
        }
        
        document.getElementById('bonuses').addEventListener('input', calculateTotals);
        document.getElementById('commissions').addEventListener('input', calculateTotals);
        document.getElementById('fica_rate').addEventListener('input', calculateTotals);
        document.getElementById('federal_rate').addEventListener('input', calculateTotals);
        
        async function savePaymentData() {
            const totals = calculateTotals();
            
            const data = {
                worker_id: workerData.worker_id,
                week_year: workerData.week_year,
                total_hours: workerData.total_hours,
                regular_hours: workerData.regular_hours,
                overtime_hours: workerData.overtime_hours,
                regular_pay: workerData.regular_pay,
                overtime_pay: workerData.overtime_pay,
                bonuses: totals.bonuses,
                commissions: totals.commissions,
                gross_pay: totals.grossPay,
                fica_rate: totals.ficaRate,
                fica_deduction: totals.ficaDeduction,
                federal_rate: totals.federalRate,
                federal_deduction: totals.federalDeduction,
                net_pay: totals.netPay
            };
            
            const btn = event.target;
            btn.disabled = true;
            btn.textContent = 'Guardando...';
            
            try {
                const response = await fetch(window.location.pathname + window.location.search, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                const messageDiv = document.getElementById('message');
                messageDiv.style.display = 'block';
                
                if (result.success) {
                    messageDiv.className = 'message success';
                    messageDiv.textContent = result.message;
                    setTimeout(() => {
                        messageDiv.style.display = 'none';
                    }, 5000);
                } else {
                    messageDiv.className = 'message error';
                    messageDiv.textContent = result.message;
                }
                
            } catch (error) {
                const messageDiv = document.getElementById('message');
                messageDiv.style.display = 'block';
                messageDiv.className = 'message error';
                messageDiv.textContent = 'Error al guardar los datos: ' + error.message;
            } finally {
                btn.disabled = false;
                btn.textContent = 'Guardar Información';
            }
        }
    </script>
</body>
</html>