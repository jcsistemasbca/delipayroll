<?php

// guarda la firma en el servidor
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
// Manejar OPTIONS request para CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}
// Solo permitir POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}
// Obtener datos de entrada
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['worker_id'])) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos', 'data' => $data]);
    exit;
}
$workerId = $data['worker_id'];

// Validar ID de trabajador
if (empty($workerId)) {
    echo json_encode(['success' => false, 'message' => 'ID de trabajador requerido']);
    exit;
}

// guarda los datos en la tabla contracts

// Configuración de la base de datos
$host = "delitrack_bddelipayroll";
 $port = "3306";
 $db_name = "payroll";
 $username = "adminpayroll";
 $password = "34976534e3b60410ff86";

try {
    // Conexión a la base de datos
    $dsn = "mysql:host=$host;port=$port;dbname=$db_name;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión a base de datos: ' . $e->getMessage()]);
    exit;
}

// guarda la firma en base64

$stmt = $pdo->prepare("
            SELECT * FROM contracts WHERE worker_id = ?
        ");
$stmt->execute([$workerId]);
$contrato = $stmt->fetch();

//BUSCA LOS DATOS en la tabla workers
$stmt_worker = $pdo->prepare("
            SELECT * FROM workers WHERE worker_id = ?
        ");
$stmt_worker->execute([$workerId]);
$worker = $stmt_worker->fetch();

//envia los datos en json
if (!$worker) {
    echo json_encode(['success' => false, 'message' => 'Trabajador no encontrado']);
    exit;
}

$datosTrabajador = [
    'id' => $worker['id'],
    'name' => $worker['name'],
    'document' => $worker['document'],
    'oficio' => $worker['position'],
    'finicio' => $worker['start_date'],
    'firma' => $contrato['firma'] ?? '',
    'firma_fecha' => $contrato['created_at'] ?? '',
];


// Aquí podrías guardar la ruta de la firma en la base de datos si es necesario
// Responder con éxito
echo json_encode(['success' => true, 'message' => 'Contrato encontrado', 'data' => $datosTrabajador]);
exit;