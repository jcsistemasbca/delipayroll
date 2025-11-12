<?php
/**
 * Delipayroll Backend - Office Column Migration
 * 
 * Script para agregar la columna 'office' a la tabla workers
 */

require_once 'config/database.php';

echo "=== Delipayroll - Migración de Columna Office ===\n\n";

try {
    // Crear instancia de Database
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception("No se pudo conectar a la base de datos");
    }
    
    echo "✓ Conectado a la base de datos\n";
    
    // Verificar si la columna office ya existe
    $checkColumn = "SHOW COLUMNS FROM workers LIKE 'office'";
    $stmt = $db->prepare($checkColumn);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "✓ La columna 'office' ya existe en la tabla workers\n";
    } else {
        echo "→ Agregando columna 'office' a la tabla workers...\n";
        
        // Agregar la columna office después de start_date
        $addColumn = "ALTER TABLE workers ADD COLUMN office ENUM('Dallas', 'Bissonnet', 'West') NOT NULL DEFAULT 'Dallas' AFTER start_date";
        $db->exec($addColumn);
        
        echo "✓ Columna 'office' agregada exitosamente\n";
        
        // Agregar índice para la columna office
        $addIndex = "ALTER TABLE workers ADD INDEX idx_office (office)";
        $db->exec($addIndex);
        
        echo "✓ Índice para la columna 'office' agregado exitosamente\n";
    }
    
    // Verificar trabajadores existentes sin office asignada
    $checkWorkers = "SELECT COUNT(*) as count FROM workers WHERE office IS NULL OR office = ''";
    $stmt = $db->prepare($checkWorkers);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] > 0) {
        echo "→ Actualizando {$result['count']} trabajadores sin oficina asignada...\n";
        
        // Asignar office por defecto a trabajadores existentes
        $updateWorkers = "UPDATE workers SET office = 'Dallas' WHERE office IS NULL OR office = ''";
        $stmt = $db->prepare($updateWorkers);
        $stmt->execute();
        
        echo "✓ Trabajadores actualizados con oficina por defecto (Dallas)\n";
    } else {
        echo "✓ Todos los trabajadores tienen oficina asignada\n";
    }
    
    // Mostrar resumen de oficinas
    $officeSummary = "SELECT office, COUNT(*) as count FROM workers GROUP BY office ORDER BY office";
    $stmt = $db->prepare($officeSummary);
    $stmt->execute();
    
    echo "\n=== Resumen de Trabajadores por Oficina ===\n";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "- {$row['office']}: {$row['count']} trabajador(es)\n";
    }
    
    echo "\n✅ Migración completada exitosamente\n";
    echo "\nCambios realizados:\n";
    echo "1. Columna 'office' agregada a la tabla workers\n";
    echo "2. Índice creado para mejorar consultas por oficina\n";
    echo "3. Trabajadores existentes actualizados con oficina por defecto\n";
    echo "4. Valores permitidos: Dallas, Bissonnet, West\n";
    
} catch(Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
