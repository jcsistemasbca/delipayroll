<?php

// Incluir PHPMailer
require_once 'PHPMailer/src/Exception.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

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
            SELECT * FROM workers 
            WHERE worker_id = ?
        ");
$stmt->execute([$workerId]);

$worker = $stmt->fetch();
if (!$worker) {
    echo json_encode(['success' => false, 'message' => 'Trabajador no encontrado']);
    exit;
}

$email = $worker['email'];
$type_contract = $worker['type_contract'];

//genera un codigo aletario de 6 digitos

$codigo = rand(100000, 999999);

//guarda el codigo en la base de datos
$stmt = $pdo->prepare("
            INSERT INTO recuperar (worker_id, token, status)
            VALUES (?, ?, 'pendiente')
        ");
$stmt->execute([$workerId, $codigo]);

$mail = new PHPMailer(true);

$emaildest = $email;
if($type_contract == 'Empleado') {
   
    $link = "https://deliworkzone.ldisystem.com/backend/api/resetpasswordemp.php?worker_id={$workerId}&token={$codigo}";
} else {
    $link = "https://deliworkzone.ldisystem.com/backend/api/resetpassworcont.php?worker_id={$workerId}&token={$codigo}";

}

try {
    // Configuración del servidor
    $mail->isSMTP();
    $mail->Host = 'smtp-relay.brevo.com';
    $mail->SMTPAuth = true;
    $mail->Username = '93f86c001@smtp-brevo.com';
    $mail->Password = 'vOEJRVp2B7trMjdA';
    //$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';

    

    $subject = "Recuperar contraseña";
    $message = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px; }
                .container { max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 10px; overflow: hidden; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .content { padding: 30px; }
                .button { display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .footer { background-color: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Recuperar Contraseña</h1>
                    
                </div>
                <div class='content'>
                    

                    
                    <p>Ingresa al link para restablecer tu contraseña: <strong>{$link}</strong></p>
                    
                   
                     
                    
                </div>
                <div class='footer'>
                    <p>© 2025 Quesos Las Delicias. Todos los derechos reservados.</p>

                </div>
            </div>
        </body>
        </html>
        ";

    // Configuración del destinatario y contenido
    $mail->setFrom('soporte@ldisystem.com', 'Soporte Delipayroll');
    $mail->addAddress($emaildest);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $message;

    // Enviar email
    $mail->send();
    
    echo json_encode(['success' => true, 'message' => 'Email enviado']);

} catch (Exception $e) {
    echo json_encode([
        "success" => false, 
        "message" => "Error al enviar el email: " . $e->getMessage()
    ]);
}


