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
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit();
}

$worker_id = $_GET['worker_id'];
$week_year = $_GET['week_year'];

$db = new Database();
$conn = $db->getConnection();

try {
    $query = "SELECT * FROM weekly_payment_summary 
              WHERE worker_id = :worker_id AND week_year = :week_year";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([':worker_id' => $worker_id, ':week_year' => $week_year]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo json_encode(['success' => true, 'data' => $result]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'No payment summary found']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>