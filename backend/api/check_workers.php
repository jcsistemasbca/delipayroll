<?php
/**
 * Check Workers in Server Database
 */

header('Content-Type: text/html; charset=utf-8');

echo "<h2>Verificación de Trabajadores en Servidor</h2>";

try {
    require_once '../config/database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        echo "<p style='color: red;'>❌ No se pudo conectar a la base de datos del servidor</p>";
        exit;
    }
    
    echo "<p style='color: green;'>✅ Conexión exitosa a la base de datos del servidor</p>";
    echo "<p><strong>Host:</strong> 46.202.178.219:3307</p>";
    echo "<p><strong>Database:</strong> payroll</p>";
    
    // Verificar si la tabla workers existe
    $tables = $pdo->query("SHOW TABLES LIKE 'workers'")->fetchAll();
    if (empty($tables)) {
        echo "<p style='color: red;'>❌ La tabla 'workers' no existe</p>";
        exit;
    }
    
    echo "<p style='color: green;'>✅ Tabla 'workers' encontrada</p>";
    
    // Verificar estructura de la tabla
    echo "<h3>Estructura de la tabla workers:</h3>";
    $columns = $pdo->query("DESCRIBE workers")->fetchAll();
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Columna</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Listar trabajadores
    $stmt = $pdo->prepare("SELECT worker_id, name, status, password_set FROM workers ORDER BY worker_id LIMIT 10");
    $stmt->execute();
    $workers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Trabajadores en la base de datos (primeros 10):</h3>";
    if (empty($workers)) {
        echo "<p style='color: orange;'>⚠️ No hay trabajadores en la base de datos</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Worker ID</th><th>Nombre</th><th>Estado</th><th>Password Set</th></tr>";
        foreach ($workers as $worker) {
            $passwordStatus = isset($worker['password_set']) ? ($worker['password_set'] ? 'Sí' : 'No') : 'N/A';
            echo "<tr>";
            echo "<td><strong>{$worker['worker_id']}</strong></td>";
            echo "<td>{$worker['name']}</td>";
            echo "<td>{$worker['status']}</td>";
            echo "<td>{$passwordStatus}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<h3>Para probar el login, usa uno de estos Worker IDs:</h3>";
        echo "<ul>";
        foreach (array_slice($workers, 0, 3) as $worker) {
            echo "<li><strong>{$worker['worker_id']}</strong> ({$worker['name']})</li>";
        }
        echo "</ul>";
    }
    
    // Verificar total de trabajadores
    $count = $pdo->query("SELECT COUNT(*) as total FROM workers")->fetch();
    echo "<p><strong>Total de trabajadores:</strong> {$count['total']}</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
