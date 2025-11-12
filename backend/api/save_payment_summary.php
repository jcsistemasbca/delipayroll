<?php
error_reporting(E_ALL); 
ini_set('display_errors', 1);
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use POST.'
    ]);
    exit();
}

// Leer el body JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Validar datos requeridos (mínimos)
$required_fields = [
    'worker_id', 'week_year', 'total_hours', 'gross_pay', 'fica_rate', 'fica_deduction',
    'federal_rate', 'federal_deduction', 'net_pay'
];

foreach ($required_fields as $field) {
    if (!isset($data[$field])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => "Missing required field: $field"
        ]);
        exit();
    }
}

try {
    $db = new Database();
    $conn = $db->getConnection();

    // Verificar si el trabajador existe
    $check_worker = "SELECT worker_id FROM workers WHERE worker_id = :worker_id";
    $stmt = $conn->prepare($check_worker);
    $stmt->bindParam(':worker_id', $data['worker_id']);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Worker not found'
        ]);
        exit();
    }

    // Preparar valores opcionales con defaults
    $regular_hours = isset($data['regular_hours']) ? $data['regular_hours'] : 0;
    $vacation_hours = isset($data['vacation_hours']) ? $data['vacation_hours'] : 0;
    $sick_hours = isset($data['sick_hours']) ? $data['sick_hours'] : 0;
    $overtime_hours = isset($data['overtime_hours']) ? $data['overtime_hours'] : 0;
    $regular_pay = isset($data['regular_pay']) ? $data['regular_pay'] : 0;
    $vacation_pay = isset($data['vacation_pay']) ? $data['vacation_pay'] : 0;
    $sick_pay = isset($data['sick_pay']) ? $data['sick_pay'] : 0;
    $overtime_pay = isset($data['overtime_pay']) ? $data['overtime_pay'] : 0;
    $salary = isset($data['salary']) ? $data['salary'] : 0;
    $bonuses = isset($data['bonuses']) ? $data['bonuses'] : 0;
    $commissions = isset($data['commissions']) ? $data['commissions'] : 0;

    // Insertar o actualizar el resumen de pago
    $query = "INSERT INTO weekly_payment_summary (
                worker_id, week_year, total_hours, regular_hours, vacation_hours, sick_hours, overtime_hours,
                regular_pay, vacation_pay, sick_pay, overtime_pay, salary, bonuses, commissions, gross_pay,
                fica_rate, fica_deduction, federal_rate, federal_deduction, net_pay
              ) VALUES (
                :worker_id, :week_year, :total_hours, :regular_hours, :vacation_hours, :sick_hours, :overtime_hours,
                :regular_pay, :vacation_pay, :sick_pay, :overtime_pay, :salary, :bonuses, :commissions, :gross_pay,
                :fica_rate, :fica_deduction, :federal_rate, :federal_deduction, :net_pay
              ) ON DUPLICATE KEY UPDATE
                total_hours = VALUES(total_hours),
                regular_hours = VALUES(regular_hours),
                vacation_hours = VALUES(vacation_hours),
                sick_hours = VALUES(sick_hours),
                overtime_hours = VALUES(overtime_hours),
                regular_pay = VALUES(regular_pay),
                vacation_pay = VALUES(vacation_pay),
                sick_pay = VALUES(sick_pay),
                overtime_pay = VALUES(overtime_pay),
                salary = VALUES(salary),
                bonuses = VALUES(bonuses),
                commissions = VALUES(commissions),
                gross_pay = VALUES(gross_pay),
                fica_rate = VALUES(fica_rate),
                fica_deduction = VALUES(fica_deduction),
                federal_rate = VALUES(federal_rate),
                federal_deduction = VALUES(federal_deduction),
                net_pay = VALUES(net_pay),
                updated_at = CURRENT_TIMESTAMP";

    $stmt = $conn->prepare($query);
    
    // Bind todos los parámetros UNA SOLA VEZ
    $stmt->bindParam(':worker_id', $data['worker_id']);
    $stmt->bindParam(':week_year', $data['week_year']);
    $stmt->bindParam(':total_hours', $data['total_hours']);
    $stmt->bindParam(':regular_hours', $regular_hours);
    $stmt->bindParam(':vacation_hours', $vacation_hours);
    $stmt->bindParam(':sick_hours', $sick_hours);
    $stmt->bindParam(':overtime_hours', $overtime_hours);
    $stmt->bindParam(':regular_pay', $regular_pay);
    $stmt->bindParam(':vacation_pay', $vacation_pay);
    $stmt->bindParam(':sick_pay', $sick_pay);
    $stmt->bindParam(':overtime_pay', $overtime_pay);
    $stmt->bindParam(':salary', $salary);
    $stmt->bindParam(':bonuses', $bonuses);
    $stmt->bindParam(':commissions', $commissions);
    $stmt->bindParam(':gross_pay', $data['gross_pay']);
    $stmt->bindParam(':fica_rate', $data['fica_rate']);
    $stmt->bindParam(':fica_deduction', $data['fica_deduction']);
    $stmt->bindParam(':federal_rate', $data['federal_rate']);
    $stmt->bindParam(':federal_deduction', $data['federal_deduction']);
    $stmt->bindParam(':net_pay', $data['net_pay']);

    if ($stmt->execute()) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Payment summary saved successfully',
            'worker_id' => $data['worker_id'],
            'week_year' => $data['week_year']
        ]);
    } else {
        throw new Exception('Failed to save payment summary');
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>