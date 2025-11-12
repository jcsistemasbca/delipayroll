<?php
// Test de conectividad para Delipayroll Backend
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Si es una petición OPTIONS, responder inmediatamente
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Test de conexión a base de datos
    require_once __DIR__ . '/config/database.php';
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        $response = [
            'status' => 'success',
            'message' => 'Backend funcionando correctamente',
            'data' => [
                'server_time' => date('Y-m-d H:i:s'),
                'php_version' => phpversion(),
                'database_connected' => true,
                'backend_url' => 'https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api'
            ]
        ];
    } else {
        throw new Exception('No se pudo conectar a la base de datos');
    }
    
} catch (Exception $e) {
    $response = [
        'status' => 'error',
        'message' => 'Error en el backend: ' . $e->getMessage(),
        'data' => [
            'server_time' => date('Y-m-d H:i:s'),
            'php_version' => phpversion(),
            'database_connected' => false,
            'error_details' => $e->getMessage()
        ]
    ];
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>
