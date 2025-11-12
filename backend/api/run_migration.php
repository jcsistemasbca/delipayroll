<?php
/**
 * Run Migration from Web Browser
 */

header('Content-Type: text/html; charset=utf-8');

echo "<h2>Ejecutar Migración de Base de Datos</h2>";
echo "<p>Ejecutando migración para agregar campos de contraseña...</p>";
echo "<pre>";

// Capturar la salida del script de migración
ob_start();

try {
    require_once '../config/database.php';
    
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
        echo "⚠ Columna 'password' ya existe\n";
    }
    
    if (!$passwordSetExists) {
        echo "Agregando columna 'password_set'...\n";
        $pdo->exec("ALTER TABLE workers ADD COLUMN password_set TINYINT(1) DEFAULT 0 NOT NULL COMMENT 'Indica si el trabajador ya estableció contraseña'");
        echo "✓ Columna 'password_set' agregada\n";
    } else {
        echo "⚠ Columna 'password_set' ya existe\n";
    }
    
    // Add index for better performance
    try {
        $pdo->exec("CREATE INDEX idx_worker_password ON workers (worker_id, password_set)");
        echo "✓ Índice 'idx_worker_password' creado\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "⚠ Índice 'idx_worker_password' ya existe\n";
        } else {
            echo "❌ Error al crear índice: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n=== Verificando estructura de la tabla ===\n";
    $stmt = $pdo->query("DESCRIBE workers");
    $allColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($allColumns as $col) {
        echo "- {$col['Field']} ({$col['Type']}) - {$col['Null']} - Default: {$col['Default']}\n";
    }
    
    echo "\n✅ Migración completada exitosamente\n";
    
} catch (Exception $e) {
    echo "❌ Error durante la migración: " . $e->getMessage() . "\n";
}

$output = ob_get_clean();
echo htmlspecialchars($output);

echo "</pre>";
echo "<p><a href='check_workers.php'>Ver trabajadores disponibles</a></p>";
echo "<p><a href='../../workerzone/'>Ir al portal de trabajadores</a></p>";
?>
