<?php
session_start();
require 'db_connection.php';

// Check if user is logged in as tenant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tenant') {
    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode(['error' => 'You must be logged in as a tenant to rate properties']);
    exit();
}

// Validate input
$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['property_id'], $data['rating']) || 
    !is_numeric($data['property_id']) || 
    !is_numeric($data['rating']) || 
    $data['rating'] < 1 || $data['rating'] > 5) {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['error' => 'Invalid rating data']);
    exit();
}

try {
    // Begin transaction
    $pdo->beginTransaction();
    
    // Check if property exists and get landlord info
    $stmt = $pdo->prepare("SELECT id, landlord_id FROM properties WHERE id = ?");
    $stmt->execute([$data['property_id']]);
    $property = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$property) {
        throw new Exception("Property not found");
    }

    // Insert or update property rating
    $stmt = $pdo->prepare("
        INSERT INTO property_ratings 
        (property_id, tenant_id, rating, comment)
        VALUES 
        (:property_id, :tenant_id, :rating, :comment)
        ON DUPLICATE KEY UPDATE
        rating = VALUES(rating),
        comment = VALUES(comment),
        created_at = CURRENT_TIMESTAMP
    ");
    
    $stmt->execute([
        ':property_id' => $data['property_id'],
        ':tenant_id' => $_SESSION['user_id'],
        ':rating' => $data['rating'],
        ':comment' => $data['comment'] ?? ''
    ]);
    
    // Create notification for landlord
    $message = "Your property received a {$data['rating']}-star rating";
    $stmt = $pdo->prepare("
        INSERT INTO notifications 
        (landlord_id, property_id, action_type, message)
        VALUES 
        (:landlord_id, :property_id, 'property_rating', :message)
    ");
    $stmt->execute([
        ':landlord_id' => $property['landlord_id'],
        ':property_id' => $data['property_id'],
        ':message' => $message
    ]);
    
    // Calculate new average rating
    $stmt = $pdo->prepare("
        SELECT AVG(rating) as avg_rating 
        FROM property_ratings 
        WHERE property_id = ?
    ");
    $stmt->execute([$data['property_id']]);
    $avgRating = (float)$stmt->fetchColumn();
    
    // Commit transaction
    $pdo->commit();
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'average_rating' => $avgRating
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>