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
if (!$data || !isset($data['worker_id']) || !isset($data['tipo_contrato'])) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos', 'data' => $data]);
    exit;
}
$workerId = $data['worker_id'];
$tipo_contrato = $data['tipo_contrato'];
$email = $data['email'];
$name = $data['name'];

// Validar ID de trabajador
if (empty($workerId)) {
    echo json_encode(['success' => false, 'message' => 'ID de trabajador requerido']);
    exit;
}



$mail = new PHPMailer(true);

$emaildest = $email;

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

    if($tipo_contrato == 'Empleado'){
        $plataforma = 'WorkerZone - Queso las Delicias';
        $link = 'https://deliworkzone.ldisystem.com/wzoneapp/';
    }else{
        $plataforma = 'ContractorZone - Queso las Delicias';
        $link = 'https://deliworkzone.ldisystem.com/czoneapp/';
    }

    $subject = "Acceso a " . $plataforma;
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
                    <h1>".$plataforma."</h1>
                    
                </div>
                <div class='content'>
                    <h2>Hola ".$name.", ya cuentas con acceso a ".$plataforma."</h2>

                    <p>Tu Código de usuario es <strong>{$workerId}</strong></p>
                    <p>Puedes crear tu contraseña en el primer ingreso.</p>
                    <p>El link para ingresar es: <strong>{$link}</strong></p>
                    <p>Haz click en el siguiente enlace para ingresar a tu oficina virtual:</p>
                    <a href='{$link}' class='button'>Ingresar a la Oficina Virtual</a>
                     
                    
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


