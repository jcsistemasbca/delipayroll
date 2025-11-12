<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';

if (!isset($_GET['week_year'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing week_year parameter']);
    exit();
}

$week_year = $_GET['week_year'];

$db = new Database();
$conn = $db->getConnection();

try {
    /*
     * Devuelve el estado de la primera entrada que encuentre para esa semana.
     * Se asume que todas las entradas para una semana específica (ej: '2024-W40')
     * tienen el mismo 'estado', según la lógica de tus botones Activar/Ocultar.
    */
    $query = "SELECT estado FROM weekly_payment_summary 
              WHERE week_year = :week_year 
              LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([':week_year' => $week_year]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        // Se encontró un registro, devuelve su estado
        echo json_encode(['success' => true, 'estado' => $result['estado']]);
    } else {
        // No hay registros para esa semana, se asume 'Oculta' (null)
        echo json_encode(['success' => true, 'estado' => null]);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>