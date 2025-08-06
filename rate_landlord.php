<?php
session_start();
require 'db_connection.php';

$data = json_decode(file_get_contents('php://input'), true);

try {
    // Insert landlord rating
    $stmt = $pdo->prepare("
        INSERT INTO landlord_ratings 
        (landlord_id, tenant_id, rating, comment)
        VALUES 
        (:landlord_id, :tenant_id, :rating, :comment)
    ");
    
    $stmt->execute([
        ':landlord_id' => $data['landlord_id'],
        ':tenant_id' => $_SESSION['user_id'],
        ':rating' => $data['rating'],
        ':comment' => $data['comment']
    ]);
    
    // Create notification for landlord
    $stmt = $pdo->prepare("
        INSERT INTO notifications 
        (landlord_id, action_type, message)
        VALUES 
        (?, 'landlord_rating', 'You received a new rating from a tenant')
    ");
    $stmt->execute([$data['landlord_id']]);
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}