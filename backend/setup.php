<?php
// Instalación simplificada para contenedor Docker de Easypanel

echo "<h1>Instalación Delipayroll Backend</h1>";
echo "<p>Iniciando instalación en contenedor Docker...</p>";

try {
    // Incluir configuración de base de datos
    require_once __DIR__ . '/config/database.php';
    
    echo "<p>✅ Configuración cargada correctamente</p>";
    
    // Crear instancia de base de datos
    $database = new Database();
    
    echo "<p>🔄 Intentando conectar a la base de datos...</p>";
    echo "<p>Host: 46.202.178.219:3307</p>";
    echo "<p>Database: payroll</p>";
    echo "<p>User: adminpayroll</p>";
    
    // Crear base de datos y tablas
    if ($database->createDatabase()) {
        echo "<p>✅ Base de datos y tablas creadas exitosamente</p>";
    } else {
        echo "<p>❌ Error creando base de datos</p>";
        exit();
    }
    
    // Verificar conexión
    $conn = $database->getConnection();
    if ($conn) {
        echo "<p>✅ Conexión a base de datos establecida</p>";
        
        // Probar una consulta simple
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM workers");
        $stmt->execute();
        $result = $stmt->fetch();
        
        echo "<p>✅ Tabla workers verificada: {$result['count']} registros</p>";
        
    } else {
        echo "<p>❌ Error de conexión a base de datos</p>";
        exit();
    }
    
    // Crear directorio de uploads si no existe
    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
        mkdir($uploadDir . '/documents', 0755, true);
        mkdir($uploadDir . '/manuals', 0755, true);
        echo "<p>✅ Directorios de upload creados</p>";
    }
    
    echo "<h2>🎉 ¡Instalación completada exitosamente!</h2>";
    echo "<p><strong>API URL:</strong> https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api</p>";
    echo "<p><strong>Test URL:</strong> <a href='test.php'>test.php</a></p>";
    echo "<p><strong>Frontend URL:</strong> https://delitrack-delipayroll.jbb2s5.easypanel.host/</p>";
    
    echo "<h3>Próximos pasos:</h3>";
    echo "<ul>";
    echo "<li>Verificar que el test.php funcione correctamente</li>";
    echo "<li>Probar la API desde el frontend</li>";
    echo "<li>Crear el primer trabajador desde la interfaz</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p>❌ Error durante la instalación: " . $e->getMessage() . "</p>";
    echo "<p>Detalles del error:</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
h1, h2 { color: #333; }
p { margin: 10px 0; }
.error { color: red; }
.success { color: green; }
pre { background: #eee; padding: 10px; border-radius: 5px; }
</style>
