<?php
/**
 * Test de conexión simple para Delipayroll
 */

// Headers para CORS
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

// Configuración de la base de datos
$host = "delitrack_bddelipayroll";
$port = "3306";
$db_name = "payroll";
$username = "adminpayroll";
$password = "34976534e3b60410ff86";


$response = [
    'status' => 'success',
    'message' => 'Backend funcionando correctamente',
    'data' => [
        'server_time' => date('Y-m-d H:i:s'),
        'php_version' => phpversion(),
        'database_connected' => false,
        'backend_url' => 'https://delitrack-delipayroll.jbb2s5.easypanel.host/backend'
    ]
];

try {
    // Test de conexión a base de datos
    $dsn = "mysql:host=$host;port=$port;dbname=$db_name;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    // Test de consulta simple
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM workers");
    $result = $stmt->fetch();
    
    $response['data']['database_connected'] = true;
    $response['data']['workers_count'] = $result['count'];
    $response['message'] = 'Backend y base de datos funcionando correctamente';
    
} catch (PDOException $e) {
    $response['status'] = 'error';
    $response['message'] = 'Error de conexión a base de datos: ' . $e->getMessage();
    $response['data']['database_connected'] = false;
    $response['data']['database_error'] = $e->getMessage();
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>
