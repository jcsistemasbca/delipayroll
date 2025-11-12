<?php
/**
 * Migration: Add password field to workers table
 * Adds password and password_set fields for worker authentication
 */

require_once 'config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        throw new Exception('No se pudo conectar a la base de datos');
    }
    
    echo "=== Migración: Agregando campos de contraseña a la tabla workers ===\n";
    
    // Check if columns already exist
    $stmt = $pdo->query("DESCRIBE workers");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $passwordExists = in_array('password', $columns);
    $passwordSetExists = in_array('password_set', $columns);
    
    if (!$passwordExists) {
        echo "Agregando columna 'password'...\n";
        $pdo->exec("ALTER TABLE workers ADD COLUMN password VARCHAR(255) NULL DEFAULT NULL COMMENT 'Contraseña hasheada del trabajador'");
        echo "✓ Columna 'password' agregada\n";
    } else {
        echo "✓ Columna 'password' ya existe\n";
    }
    
    if (!$passwordSetExists) {
        echo "Agregando columna 'password_set'...\n";
        $pdo->exec("ALTER TABLE workers ADD COLUMN password_set BOOLEAN DEFAULT FALSE COMMENT 'Indica si el trabajador ya estableció su contraseña'");
        echo "✓ Columna 'password_set' agregada\n";
    } else {
        echo "✓ Columna 'password_set' ya existe\n";
    }
    
    // Add index for better performance
    try {
        $pdo->exec("CREATE INDEX idx_workers_password_set ON workers(password_set)");
        echo "✓ Índice idx_workers_password_set agregado\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "✓ Índice idx_workers_password_set ya existe\n";
        } else {
            throw $e;
        }
    }
    
    echo "\n=== Migración completada exitosamente ===\n";
    echo "Los trabajadores ahora pueden establecer contraseñas en su primer inicio de sesión.\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
?>
