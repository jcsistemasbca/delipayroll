<?php
/**
 * Delipayroll Backend - Database Installer
 * 
 * Script para crear la base de datos y tablas
 */

require_once '../config/database.php';

echo "=== Delipayroll Database Installer ===\n\n";

try {
    // Crear instancia de Database
    $database = new Database();
    
    echo "Conectando a MySQL...\n";
    
    // Crear base de datos y tablas
    if($database->createDatabase()) {
        echo "✓ Base de datos 'delipayroll_db' creada exitosamente\n";
        echo "✓ Tabla 'workers' creada exitosamente\n";
        echo "✓ Tabla 'documents' creada exitosamente\n";
        echo "✓ Tabla 'manuals' creada exitosamente\n";
        echo "✓ Tabla 'activity_log' creada exitosamente\n\n";
        
        // Conectar a la base de datos recién creada
        $db = $database->getConnection();
        
        if($db) {
            echo "✓ Conexión a la base de datos establecida\n\n";
            
            // Insertar datos de ejemplo (opcional)
            echo "¿Desea insertar datos de ejemplo? (y/n): ";
            $handle = fopen("php://stdin", "r");
            $line = fgets($handle);
            fclose($handle);
            
            if(trim(strtolower($line)) === 'y' || trim(strtolower($line)) === 'yes') {
                insertSampleData($db);
            }
            
            echo "\n=== Instalación completada ===\n";
            echo "La base de datos está lista para usar.\n\n";
            echo "Configuración de la base de datos:\n";
            echo "- Host: localhost\n";
            echo "- Base de datos: delipayroll_db\n";
            echo "- Usuario: root\n";
            echo "- Contraseña: (vacía)\n\n";
            echo "URLs de la API:\n";
            echo "- Trabajadores: /api/workers.php\n";
            echo "- Documentos: /api/documents.php\n";
            echo "- Manuales: /api/manuals.php\n";
            echo "- Dashboard: /api/dashboard.php\n\n";
            
        } else {
            echo "✗ Error al conectar con la base de datos\n";
        }
        
    } else {
        echo "✗ Error al crear la base de datos\n";
    }
    
} catch(Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

function insertSampleData($db) {
    echo "\nInsertando datos de ejemplo...\n";
    
    try {
        // Datos de trabajadores de ejemplo
        $workers = [
            [
                'worker_id' => 'W_' . time() . '_001',
                'name' => 'Juan Carlos Pérez',
                'address' => 'Calle 123 #45-67, Bogotá, Colombia',
                'phone' => '310-555-0123',
                'birthdate' => '1985-03-15',
                'position' => 'Desarrollador Senior',
                'start_date' => '2023-01-15',
                'office' => 'Dallas',
                'emergency_contact' => 'María Pérez - 320-555-0456',
                'additional_info' => 'Especialista en JavaScript y Python. 8 años de experiencia.',
                'status' => 'active'
            ],
            [
                'worker_id' => 'W_' . time() . '_002',
                'name' => 'Ana María González',
                'address' => 'Carrera 78 #12-34, Medellín, Colombia',
                'phone' => '315-555-0789',
                'birthdate' => '1990-08-22',
                'position' => 'Diseñadora UX/UI',
                'start_date' => '2023-03-10',
                'office' => 'Bissonnet',
                'emergency_contact' => 'Carlos González - 301-555-0321',
                'additional_info' => 'Especialista en diseño de interfaces móviles y web.',
                'status' => 'active'
            ],
            [
                'worker_id' => 'W_' . time() . '_003',
                'name' => 'Luis Fernando Ramírez',
                'address' => 'Avenida 45 #67-89, Cali, Colombia',
                'phone' => '318-555-0456',
                'birthdate' => '1988-12-05',
                'position' => 'Gerente de Proyecto',
                'start_date' => '2022-11-20',
                'office' => 'West',
                'emergency_contact' => 'Patricia Ramírez - 317-555-0789',
                'additional_info' => 'PMP certificado, gestión de equipos multidisciplinarios.',
                'status' => 'active'
            ]
        ];
        
        $sql = "INSERT INTO workers (worker_id, name, address, phone, birthdate, position, start_date, office, emergency_contact, additional_info, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        
        foreach($workers as $worker) {
            $stmt->execute([
                $worker['worker_id'],
                $worker['name'],
                $worker['address'],
                $worker['phone'],
                $worker['birthdate'],
                $worker['position'],
                $worker['start_date'],
                $worker['office'],
                $worker['emergency_contact'],
                $worker['additional_info'],
                $worker['status']
            ]);
        }
        
        echo "✓ Trabajadores de ejemplo insertados\n";
        
        // Insertar algunos registros de documentos de ejemplo
        $current_week = date('Y') . '-W' . str_pad(date('W'), 2, '0', STR_PAD_LEFT);
        $documents = [
            [
                'document_id' => 'D_' . time() . '_001',
                'worker_id' => $workers[0]['worker_id'],
                'week_year' => $current_week
            ],
            [
                'document_id' => 'D_' . time() . '_002',
                'worker_id' => $workers[1]['worker_id'],
                'week_year' => $current_week
            ]
        ];
        
        $sql = "INSERT INTO documents (document_id, worker_id, week_year) VALUES (?, ?, ?)";
        $stmt = $db->prepare($sql);
        
        foreach($documents as $document) {
            $stmt->execute([
                $document['document_id'],
                $document['worker_id'],
                $document['week_year']
            ]);
        }
        
        echo "✓ Registros de documentos de ejemplo insertados\n";
        
        // Insertar manual de ejemplo
        $manual_data = [
            'manual_id' => 'M_' . time() . '_001',
            'title' => 'Manual de Procedimientos 2024',
            'description' => 'Manual completo de procedimientos y políticas de la empresa actualizado para el año 2024.',
            'file_name' => 'manual_ejemplo.pdf',
            'file_size' => 2458720,
            'file_path' => '../uploads/manuals/manual_ejemplo.pdf',
            'is_active' => 1
        ];
        
        $sql = "INSERT INTO manuals (manual_id, title, description, file_name, file_size, file_path, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            $manual_data['manual_id'],
            $manual_data['title'],
            $manual_data['description'],
            $manual_data['file_name'],
            $manual_data['file_size'],
            $manual_data['file_path'],
            $manual_data['is_active']
        ]);
        
        echo "✓ Manual de ejemplo insertado\n";
        
        // Insertar actividad de ejemplo
        $activities = [
            [
                'activity_type' => 'worker',
                'action' => 'create',
                'entity_id' => $workers[0]['worker_id'],
                'description' => 'Trabajador creado: ' . $workers[0]['name'],
                'metadata' => json_encode(['worker_id' => $workers[0]['worker_id'], 'name' => $workers[0]['name']])
            ],
            [
                'activity_type' => 'worker',
                'action' => 'create',
                'entity_id' => $workers[1]['worker_id'],
                'description' => 'Trabajador creado: ' . $workers[1]['name'],
                'metadata' => json_encode(['worker_id' => $workers[1]['worker_id'], 'name' => $workers[1]['name']])
            ],
            [
                'activity_type' => 'manual',
                'action' => 'create',
                'entity_id' => $manual_data['manual_id'],
                'description' => 'Manual creado: ' . $manual_data['title'],
                'metadata' => json_encode(['manual_id' => $manual_data['manual_id'], 'title' => $manual_data['title']])
            ]
        ];
        
        $sql = "INSERT INTO activity_log (activity_type, action, entity_id, description, metadata) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        
        foreach($activities as $activity) {
            $stmt->execute([
                $activity['activity_type'],
                $activity['action'],
                $activity['entity_id'],
                $activity['description'],
                $activity['metadata']
            ]);
        }
        
        echo "✓ Actividad de ejemplo insertada\n";
        echo "\nDatos de ejemplo insertados exitosamente!\n";
        
    } catch(Exception $e) {
        echo "✗ Error insertando datos de ejemplo: " . $e->getMessage() . "\n";
    }
}
?>
