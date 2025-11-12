<?php
/**
 * Reset worker password for testing
 */

header('Content-Type: text/plain');

try {
    require_once '../config/database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        throw new Exception('No se pudo conectar a la base de datos');
    }
    
    $workerId = 'W_t0l2t1_1sql'; // Worker ID para resetear
    
    echo "Reseteando contraseña para: $workerId\n";
    
    // Reset password fields
    $stmt = $pdo->prepare("UPDATE workers SET password = NULL, password_set = 0 WHERE worker_id = ?");
    $success = $stmt->execute([$workerId]);
    
    if ($success) {
        echo "✓ Contraseña reseteada exitosamente\n";
        echo "Ahora puedes probar el primer ingreso con este worker ID\n";
        
        // Verify the change
        $stmt = $pdo->prepare("SELECT worker_id, name, status, password, password_set FROM workers WHERE worker_id = ?");
        $stmt->execute([$workerId]);
        $worker = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($worker) {
            echo "\nEstado actual:\n";
            echo "Worker ID: {$worker['worker_id']}\n";
            echo "Name: {$worker['name']}\n";
            echo "Status: {$worker['status']}\n";
            echo "Password: " . ($worker['password'] ? 'SET' : 'NULL') . "\n";
            echo "Password Set: {$worker['password_set']}\n";
        }
    } else {
        echo "❌ Error al resetear contraseña\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
