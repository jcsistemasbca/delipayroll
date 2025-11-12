<?php
require_once '../config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Crear más documentos de prueba
    $documents = [
        [
            'document_id' => 'DOC_003_2025_W02',
            'worker_id' => 'W_t08grp_fiv',
            'week_year' => '2025-W02',
            'timecard_file' => 'TIMECARD_W_T08GRP_FIV_2025_W02.PDF',
            'timecard_size' => 135000,
            'summary_file' => 'SUMMARY_W_T08GRP_FIV_2025_W02.PDF',
            'summary_size' => 105000,
            'payment_file' => 'PAYMENT_W_T08GRP_FIV_2025_W02.PDF',
            'payment_size' => 89000
        ],
        [
            'document_id' => 'DOC_004_2025_W31',
            'worker_id' => 'W_t08grp_fiv', 
            'week_year' => '2025-W31',
            'timecard_file' => 'W_T08GRP_FIV_2025-W31_TIMECARD_1753917849.PDF',
            'timecard_size' => 142000,
            'summary_file' => null,
            'summary_size' => null,
            'payment_file' => null,
            'payment_size' => null
        ]
    ];

    $stmt = $pdo->prepare("
        INSERT INTO documents 
        (document_id, worker_id, week_year, timecard_file, timecard_size, timecard_uploaded_at, 
         summary_file, summary_size, summary_uploaded_at, payment_file, payment_size, payment_uploaded_at) 
        VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, NOW(), ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
        timecard_file = VALUES(timecard_file),
        summary_file = VALUES(summary_file),
        payment_file = VALUES(payment_file)
    ");

    foreach ($documents as $doc) {
        $stmt->execute([
            $doc['document_id'],
            $doc['worker_id'],
            $doc['week_year'],
            $doc['timecard_file'],
            $doc['timecard_size'],
            $doc['summary_file'],
            $doc['summary_size'],
            $doc['payment_file'],
            $doc['payment_size']
        ]);
        echo "✓ Documento {$doc['document_id']} creado/actualizado\n";
    }
    
    echo "\nDocumentos adicionales creados correctamente!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
