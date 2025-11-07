<?php
include("../includes/db.php");
header('Content-Type: application/json');

try {
    $offers = $pdo->query("
        SELECT * FROM offers 
        WHERE is_active = 1 AND (valid_till IS NULL OR valid_till >= CURDATE()) 
        ORDER BY created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $offers
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}