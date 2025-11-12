<?php
// Script para detectar y eliminar BOM del archivo

$file = 'generate_summary_report.php';

if (file_exists($file)) {
    $content = file_get_contents($file);
    
    // Detectar BOM
    $bom = pack('H*','EFBBBF');
    $hasBOM = (substr($content, 0, 3) === $bom);
    
    echo "Archivo: $file<br>";
    echo "Tamaño: " . strlen($content) . " bytes<br>";
    echo "Primeros 10 caracteres (hex): " . bin2hex(substr($content, 0, 10)) . "<br>";
    echo "Tiene BOM UTF-8: " . ($hasBOM ? 'SÍ' : 'NO') . "<br><br>";
    
    if ($hasBOM) {
        // Eliminar BOM
        $content = substr($content, 3);
        file_put_contents($file, $content);
        echo "✓ BOM eliminado exitosamente<br>";
    }
    
    // Verificar espacios al inicio
    if (preg_match('/^\s+<\?php/', $content)) {
        echo "⚠ ADVERTENCIA: Hay espacios antes de &lt;?php<br>";
        // Eliminar espacios
        $content = ltrim($content);
        file_put_contents($file, $content);
        echo "✓ Espacios eliminados<br>";
    }
    
    echo "<br>Contenido limpio. Prueba nuevamente.";
    
} else {
    echo "Error: Archivo no encontrado";
}
?>