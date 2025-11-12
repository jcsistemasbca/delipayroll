<?php
/**
 * Script para crear trabajadores de prueba
 * Solo ejecutar una vez para poblar la base de datos
 */

require_once '../config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        throw new Exception('No se pudo conectar a la base de datos');
    }
    
    echo "Conectado a la base de datos correctamente.\n";
    
    // Crear trabajadores de prueba
    $workers = [
        [
            'worker_id' => 'W_t08grp_fiv',
            'name' => 'Juan Carlos Pérez',
            'address' => 'Calle 123 #45-67, Bogotá',
            'phone' => '+57 300 123 4567',
            'birthdate' => '1985-03-15',
            'position' => 'Desarrollador Senior',
            'start_date' => '2020-01-15',
            'emergency_contact' => 'María Pérez - 301 234 5678',
            'additional_info' => 'Especialista en desarrollo web',
            'status' => 'active'
        ],
        [
            'worker_id' => 'EMP001',
            'name' => 'Ana María González',
            'address' => 'Carrera 45 #23-89, Medellín',
            'phone' => '+57 310 987 6543',
            'birthdate' => '1990-07-22',
            'position' => 'Analista de Sistemas',
            'start_date' => '2021-03-10',
            'emergency_contact' => 'Luis González - 320 876 5432',
            'additional_info' => 'Experta en análisis de datos',
            'status' => 'active'
        ],
        [
            'worker_id' => 'EMP002',
            'name' => 'Carlos Roberto Silva',
            'address' => 'Avenida 68 #12-34, Cali',
            'phone' => '+57 315 456 7890',
            'birthdate' => '1988-11-30',
            'position' => 'Gerente de Proyecto',
            'start_date' => '2019-06-01',
            'emergency_contact' => 'Sandra Silva - 318 765 4321',
            'additional_info' => 'Certificado en metodologías ágiles',
            'status' => 'active'
        ]
    ];
    
    // Insertar trabajadores
    $stmt = $pdo->prepare("
        INSERT INTO workers 
        (worker_id, name, address, phone, birthdate, position, start_date, emergency_contact, additional_info, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
        name = VALUES(name),
        address = VALUES(address),
        phone = VALUES(phone),
        birthdate = VALUES(birthdate),
        position = VALUES(position),
        start_date = VALUES(start_date),
        emergency_contact = VALUES(emergency_contact),
        additional_info = VALUES(additional_info),
        status = VALUES(status)
    ");
    
    foreach ($workers as $worker) {
        try {
            $stmt->execute([
                $worker['worker_id'],
                $worker['name'],
                $worker['address'],
                $worker['phone'],
                $worker['birthdate'],
                $worker['position'],
                $worker['start_date'],
                $worker['emergency_contact'],
                $worker['additional_info'],
                $worker['status']
            ]);
            echo "✓ Trabajador {$worker['worker_id']} - {$worker['name']} creado/actualizado\n";
        } catch (PDOException $e) {
            echo "✗ Error creando trabajador {$worker['worker_id']}: " . $e->getMessage() . "\n";
        }
    }
    
    // Crear algunos documentos de ejemplo
    echo "\nCreando documentos de ejemplo...\n";
    
    $documents = [
        [
            'document_id' => 'DOC_001_2025_W01',
            'worker_id' => 'W_t08grp_fiv',
            'week_year' => '2025-W01',
            'timecard_file' => 'timecard_w_t08grp_fiv_2025_w01.pdf',
            'timecard_size' => 125000,
            'summary_file' => 'summary_w_t08grp_fiv_2025_w01.pdf',
            'summary_size' => 95000
        ],
        [
            'document_id' => 'DOC_002_2025_W01',
            'worker_id' => 'EMP001',
            'week_year' => '2025-W01',
            'timecard_file' => 'timecard_emp001_2025_w01.pdf',
            'timecard_size' => 110000,
            'payment_file' => 'payment_emp001_2025_w01.pdf',
            'payment_size' => 85000
        ]
    ];
    
    $docStmt = $pdo->prepare("
        INSERT INTO documents 
        (document_id, worker_id, week_year, timecard_file, timecard_size, timecard_uploaded_at, 
         summary_file, summary_size, summary_uploaded_at, payment_file, payment_size, payment_uploaded_at) 
        VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, NOW(), ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
        timecard_file = VALUES(timecard_file),
        timecard_size = VALUES(timecard_size),
        summary_file = VALUES(summary_file),
        summary_size = VALUES(summary_size),
        payment_file = VALUES(payment_file),
        payment_size = VALUES(payment_size)
    ");
    
    foreach ($documents as $doc) {
        try {
            $docStmt->execute([
                $doc['document_id'],
                $doc['worker_id'],
                $doc['week_year'],
                $doc['timecard_file'] ?? null,
                $doc['timecard_size'] ?? null,
                $doc['summary_file'] ?? null,
                $doc['summary_size'] ?? null,
                $doc['payment_file'] ?? null,
                $doc['payment_size'] ?? null
            ]);
            echo "✓ Documento {$doc['document_id']} creado/actualizado\n";
        } catch (PDOException $e) {
            echo "✗ Error creando documento {$doc['document_id']}: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n=== RESUMEN ===\n";
    echo "Trabajadores creados:\n";
    echo "- W_t08grp_fiv (Juan Carlos Pérez)\n";
    echo "- EMP001 (Ana María González)\n";
    echo "- EMP002 (Carlos Roberto Silva)\n";
    echo "\nPuedes usar cualquiera de estos IDs para acceder al portal del trabajador.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
