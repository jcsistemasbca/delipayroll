<?php
header("Content-Type: text/html; charset=UTF-8");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>PHP Configuration Check</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
        .info { background: #e8f5e9; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .warning { background: #fff3cd; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .success { background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        table td { padding: 8px; border: 1px solid #ddd; }
        table td:first-child { font-weight: bold; background: #f9f9f9; width: 40%; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 PHP Configuration Diagnostic</h1>
        
        <div class="success">
            <strong>✓ PHP is executing correctly!</strong><br>
            If you see this formatted page, PHP is working.
        </div>
        
        <h2>Server Information</h2>
        <table>
            <tr>
                <td>PHP Version</td>
                <td><?php echo PHP_VERSION; ?></td>
            </tr>
            <tr>
                <td>Server Software</td>
                <td><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></td>
            </tr>
            <tr>
                <td>Document Root</td>
                <td><?php echo $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown'; ?></td>
            </tr>
            <tr>
                <td>Current Script</td>
                <td><?php echo $_SERVER['SCRIPT_FILENAME'] ?? 'Unknown'; ?></td>
            </tr>
            <tr>
                <td>PHP SAPI</td>
                <td><?php echo php_sapi_name(); ?></td>
            </tr>
        </table>
        
        <h2>Headers Being Sent</h2>
        <div class="info">
            <strong>Content-Type:</strong> <?php echo headers_sent() ? 'Already sent' : 'text/html; charset=UTF-8'; ?><br>
            <strong>Output Buffering:</strong> <?php echo ini_get('output_buffering') ? 'Enabled' : 'Disabled'; ?>
        </div>
        
        <h2>File Permissions Check</h2>
        <?php
        $file = 'generate_summary_report.php';
        if (file_exists($file)) {
            $perms = fileperms($file);
            $readable = is_readable($file) ? '✓ Yes' : '✗ No';
            echo "<div class='info'>";
            echo "<strong>File:</strong> $file<br>";
            echo "<strong>Exists:</strong> ✓ Yes<br>";
            echo "<strong>Readable:</strong> $readable<br>";
            echo "<strong>Permissions:</strong> " . substr(sprintf('%o', $perms), -4) . "<br>";
            echo "</div>";
        } else {
            echo "<div class='error'><strong>✗ File not found:</strong> $file</div>";
        }
        ?>
        
        <h2>Test Direct Include</h2>
        <?php
        if (file_exists($file)) {
            echo "<div class='warning'>";
            echo "<strong>Attempting to include file...</strong><br>";
            echo "If you see HTML content below, the file works when included:<br><br>";
            echo "<iframe src='generate_summary_report.php?worker_id=W_t0bxvv_wt5&week_year=2025-W41' width='100%' height='400' style='border: 1px solid #ddd;'></iframe>";
            echo "</div>";
        }
        ?>
        
        <h2>Recommendation</h2>
        <div class="info">
            <strong>If the iframe above shows code instead of a formatted page:</strong>
            <ul>
                <li>Your server might have PHP execution disabled for this directory</li>
                <li>The file might have incorrect MIME type association</li>
                <li>Contact your hosting provider about PHP configuration</li>
            </ul>
            <strong>If the iframe shows a formatted page:</strong>
            <ul>
                <li>The issue is likely with how you're accessing the file</li>
                <li>Try accessing it directly with the full URL</li>
            </ul>
        </div>
        
        <div style="margin-top: 30px; padding: 15px; background: #f9f9f9; border-left: 4px solid #4CAF50;">
            <strong>📝 Next Steps:</strong><br>
            1. Check if the iframe above renders correctly<br>
            2. If not, contact your hosting provider<br>
            3. If yes, access the file directly in a new tab
        </div>
    </div>
</body>
</html>