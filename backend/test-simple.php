<?php
// Test básico de PHP para Delipayroll
echo "<h1>Test de PHP - Delipayroll</h1>";

try {
    echo "<p>✅ PHP funcionando correctamente</p>";
    echo "<p>📅 Fecha actual: " . date('Y-m-d H:i:s') . "</p>";
    echo "<p>🔧 Versión PHP: " . phpversion() . "</p>";
    
    // Test de extensiones necesarias
    if (extension_loaded('pdo')) {
        echo "<p>✅ PDO disponible</p>";
    } else {
        echo "<p>❌ PDO NO disponible</p>";
    }
    
    if (extension_loaded('pdo_mysql')) {
        echo "<p>✅ PDO MySQL disponible</p>";
    } else {
        echo "<p>❌ PDO MySQL NO disponible</p>";
    }
    
    // Test de conexión a base de datos
    echo "<h2>Test de conexión a base de datos</h2>";
    
$host = "delitrack_bddelipayroll";
$port = "3306";
$db_name = "payroll";
$username = "adminpayroll";
$password = "34976534e3b60410ff86";

    
    echo "<p>🔍 Intentando conectar a:</p>";
    echo "<ul>";
    echo "<li>Host: $host</li>";
    echo "<li>Puerto: $port</li>";
    echo "<li>Base de datos: $db_name</li>";
    echo "<li>Usuario: $username</li>";
    echo "</ul>";
    
    try {
        $dsn = "mysql:host=$host;port=$port;dbname=$db_name;charset=utf8mb4";
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        
        echo "<p>✅ Conexión a base de datos exitosa</p>";
        
        // Test de consulta simple
        $stmt = $pdo->query("SELECT 1 as test");
        $result = $stmt->fetch();
        echo "<p>✅ Consulta de prueba exitosa: " . $result['test'] . "</p>";
        
    } catch (PDOException $e) {
        echo "<p>❌ Error de conexión: " . $e->getMessage() . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error general: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><strong>Siguientes pasos:</strong></p>";
echo "<ul>";
echo "<li>Si la conexión funciona, ejecutar setup completo</li>";
echo "<li>Si hay errores, revisar credenciales de base de datos</li>";
echo "</ul>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
h1, h2 { color: #333; }
ul { background: #fff; padding: 15px; border-radius: 5px; }
p { margin: 10px 0; }
</style>
