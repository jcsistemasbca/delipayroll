<?php
/**
 * Delipayroll Backend - Instalador para Easypanel
 * Versión simplificada para contenedor Docker
 */

// Configuración directa de la base de datos
$host = "delitrack_bddelipayroll";
$port = "3306";
$db_name = "payroll";
$username = "adminpayroll";
$password = "34976534e3b60410ff86";


echo "<h1>🚀 Instalador Delipayroll - Easypanel</h1>";
echo "<p>Iniciando instalación en contenedor Docker...</p>";

try {
    // Test de PHP básico
    echo "<h2>✅ Test de PHP</h2>";
    echo "<p>PHP Version: " . phpversion() . "</p>";
    echo "<p>Fecha actual: " . date('Y-m-d H:i:s') . "</p>";
    
    // Test de extensiones
    if (extension_loaded('pdo')) {
        echo "<p>✅ PDO disponible</p>";
    } else {
        echo "<p>❌ PDO NO disponible</p>";
        exit();
    }
    
    if (extension_loaded('pdo_mysql')) {
        echo "<p>✅ PDO MySQL disponible</p>";
    } else {
        echo "<p>❌ PDO MySQL NO disponible</p>";
        exit();
    }
    
    echo "<h2>🔄 Conexión a Base de Datos</h2>";
    echo "<p><strong>Host:</strong> $host:$port</p>";
    echo "<p><strong>Database:</strong> $db_name</p>";
    echo "<p><strong>Usuario:</strong> $username</p>";
    
    // Conectar a MySQL sin especificar base de datos
    $dsn = "mysql:host=$host;port=$port;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "<p>✅ Conexión a MySQL exitosa</p>";
    
    // Crear base de datos si no existe
    $sql = "CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    $pdo->exec($sql);
    echo "<p>✅ Base de datos '$db_name' verificada/creada</p>";
    
    // Usar la base de datos
    $pdo->exec("USE `$db_name`");
    echo "<p>✅ Usando base de datos '$db_name'</p>";
    
    echo "<h2>📋 Creando Tablas</h2>";
    
    // Crear tabla workers
    $sql = "CREATE TABLE IF NOT EXISTS workers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        worker_id VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(255) NOT NULL,
        address TEXT NOT NULL,
        phone VARCHAR(20) NOT NULL,
        birthdate DATE NOT NULL,
        position VARCHAR(100) NOT NULL,
        start_date DATE NOT NULL,
        emergency_contact VARCHAR(255),
        additional_info TEXT,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_worker_id (worker_id),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    echo "<p>✅ Tabla 'workers' creada</p>";
    
    // Crear tabla documents
    $sql = "CREATE TABLE IF NOT EXISTS documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        document_id VARCHAR(50) UNIQUE NOT NULL,
        worker_id VARCHAR(50) NOT NULL,
        week_year VARCHAR(10) NOT NULL,
        timecard_file VARCHAR(255),
        timecard_size INT,
        timecard_uploaded_at TIMESTAMP NULL,
        summary_file VARCHAR(255),
        summary_size INT,
        summary_uploaded_at TIMESTAMP NULL,
        payment_file VARCHAR(255),
        payment_size INT,
        payment_uploaded_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_document_id (document_id),
        INDEX idx_worker_id (worker_id),
        INDEX idx_week_year (week_year),
        UNIQUE KEY unique_worker_week (worker_id, week_year)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    echo "<p>✅ Tabla 'documents' creada</p>";
    
    // Crear tabla manuals
    $sql = "CREATE TABLE IF NOT EXISTS manuals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        manual_id VARCHAR(50) UNIQUE NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        file_name VARCHAR(255) NOT NULL,
        file_size INT NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        is_active BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_manual_id (manual_id),
        INDEX idx_is_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    echo "<p>✅ Tabla 'manuals' creada</p>";
    
    // Crear tabla activity_log
    $sql = "CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        activity_type ENUM('worker', 'document', 'manual') NOT NULL,
        action ENUM('create', 'update', 'delete', 'upload') NOT NULL,
        entity_id VARCHAR(50) NOT NULL,
        description TEXT NOT NULL,
        metadata JSON,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_activity_type (activity_type),
        INDEX idx_action (action),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    echo "<p>✅ Tabla 'activity_log' creada</p>";
    
    // Verificar tablas creadas
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<h2>📊 Tablas en la base de datos:</h2>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
    
    // Crear directorios de upload
    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
        echo "<p>✅ Directorio uploads/ creado</p>";
    }
    
    if (!is_dir($uploadDir . '/documents')) {
        mkdir($uploadDir . '/documents', 0755, true);
        echo "<p>✅ Directorio uploads/documents/ creado</p>";
    }
    
    if (!is_dir($uploadDir . '/manuals')) {
        mkdir($uploadDir . '/manuals', 0755, true);
        echo "<p>✅ Directorio uploads/manuals/ creado</p>";
    }
    
    echo "<h2>🎉 ¡Instalación Completada!</h2>";
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3>✅ Sistema listo para usar</h3>";
    echo "<p><strong>Base de datos:</strong> Configurada y funcionando</p>";
    echo "<p><strong>Tablas:</strong> Creadas correctamente</p>";
    echo "<p><strong>Directorios:</strong> Configurados para uploads</p>";
    echo "</div>";
    
    echo "<h3>🔗 URLs importantes:</h3>";
    echo "<ul>";
    echo "<li><strong>Frontend:</strong> <a href='../'>https://delitrack-delipayroll.jbb2s5.easypanel.host/</a></li>";
    echo "<li><strong>Test Backend:</strong> <a href='test-connection.php'>test-connection.php</a></li>";
    echo "</ul>";
    
    echo "<h3>📋 Próximos pasos:</h3>";
    echo "<ol>";
    echo "<li>Probar el frontend para verificar la conexión</li>";
    echo "<li>Crear el primer trabajador desde la interfaz</li>";
    echo "<li>Verificar que los archivos se suban correctamente</li>";
    echo "</ol>";
    
} catch (PDOException $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h2>❌ Error de Base de Datos</h2>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>Código:</strong> " . $e->getCode() . "</p>";
    echo "</div>";
    
    echo "<h3>🔧 Soluciones posibles:</h3>";
    echo "<ul>";
    echo "<li>Verificar que el contenedor MySQL esté corriendo</li>";
    echo "<li>Verificar las credenciales de la base de datos</li>";
    echo "<li>Verificar que el puerto 3307 esté accesible</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h2>❌ Error General</h2>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    margin: 40px; 
    background: #f8f9fa; 
    color: #333;
}
h1, h2, h3 { color: #2c3e50; }
p { margin: 10px 0; }
ul, ol { margin: 15px 0; padding-left: 30px; }
li { margin: 5px 0; }
a { color: #007bff; text-decoration: none; }
a:hover { text-decoration: underline; }
</style>
