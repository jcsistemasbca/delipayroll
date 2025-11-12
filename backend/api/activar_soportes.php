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

// Verificar si se recibió una solicitud POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtener la semana del cuerpo de la solicitud
    $data = json_decode(file_get_contents("php://input"), true);
    $week = $data['week'] ?? null;

    if ($week) {
        // Lógica para activar soportes para la semana especificada
        $db = new Database();
        $conn = $db->getConnection();

        $stmt = $conn->prepare("UPDATE weekly_payment_summary SET estado = 'activo' WHERE week_year = :semana");
        $stmt->bindParam(':semana', $week);
        $stmt->execute();

        // Responder con éxito
        echo json_encode([
            'status' => 'success',
            'message' => 'Soportes activados correctamente.',
            'data' => [
                'week' => $week
            ]
        ]);
    } else {
        // Responder con error
        echo json_encode([
            'status' => 'error',
            'message' => 'Semana no válida.',
            'errors' => [
                'week' => 'La semana es requerida.'
            ]
        ]);
    }
} else {
    // Responder con método no permitido
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Método no permitido.'
    ]);
}
