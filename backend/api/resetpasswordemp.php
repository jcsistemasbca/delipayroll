<?php

// Incluir PHPMailer
require_once 'PHPMailer/src/Exception.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// guarda la firma en el servidor
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');


// Manejar OPTIONS request para CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}
// Solo permitir GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$workerId = $_GET['worker_id'] ?? null;
$token = $_GET['token'] ?? null;

if (!$workerId || !$token) {
    echo json_encode(['success' => false, 'message' => 'ID de trabajador y token requeridos']);
    exit;
}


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

// busca el token en la base de datos

$stmt = $pdo->prepare("
            SELECT * FROM recuperar 
            WHERE worker_id = ? AND token = ? AND status = 'pendiente'
        ");
$stmt->execute([$workerId, $token]);

$worker = $stmt->fetch();

if (!$worker) {
    echo "<script>alert('Token inválido o ya utilizado');</script>";
    exit;
}

//restablece la contraseña
$stmt = $pdo->prepare("UPDATE workers SET password = NULL, password_set = 0 WHERE worker_id = ?");
$success = $stmt->execute([$workerId]);

if (!$success) {
    
    echo "<script>alert('❌ Error al resetear contraseña');</script>";
    exit;
}


//guarda el codigo en la base de datos
$stmt = $pdo->prepare("
            UPDATE recuperar SET status = 'usado'
            WHERE worker_id = ?
        ");
$stmt->execute([$workerId]);


echo "<script>alert('✅ Contraseña restablecida correctamente. Por favor, ingresa nuevamente.');</script>";
echo "<script>window.location.href = 'https://deliworkzone.ldisystem.com/workerzone/';</script>";

