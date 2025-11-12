<?php
/**
 * Simple Migration Execution
 */

header('Content-Type: text/plain');

echo "=== Ejecutando Migración ===\n";

try {
    require_once '../config/database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        throw new Exception('No se pudo conectar a la base de datos');
    }
    
    echo "✓ Conexión a BD exitosa\n";
    
    // Check current table structure
    $stmt = $pdo->query("DESCRIBE workers");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $passwordExists = in_array('password', $columns);
    $passwordSetExists = in_array('password_set', $columns);
    
    echo "Columnas actuales: " . implode(', ', $columns) . "\n";
    echo "password existe: " . ($passwordExists ? 'Sí' : 'No') . "\n";
    echo "password_set existe: " . ($passwordSetExists ? 'Sí' : 'No') . "\n";
    
    if (!$passwordExists) {
        echo "Agregando columna 'password'...\n";
        $pdo->exec("ALTER TABLE workers ADD COLUMN password VARCHAR(255) NULL DEFAULT NULL");
        echo "✓ Columna 'password' agregada\n";
    }
    
    if (!$passwordSetExists) {
        echo "Agregando columna 'password_set'...\n";
        $pdo->exec("ALTER TABLE workers ADD COLUMN password_set TINYINT(1) DEFAULT 0 NOT NULL");
        echo "✓ Columna 'password_set' agregada\n";
    }
    
    echo "\n=== Migración completada ===\n";
    echo "El sistema está listo para usar\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
