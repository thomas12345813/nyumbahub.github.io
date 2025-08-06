<?php
require 'db_connection.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $landlordId = $data['landlord_id'];
    
    $query = "SELECT phone FROM landlords WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$landlordId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result && !empty($result['phone'])) {
        echo json_encode([
            'success' => true,
            'phone' => $result['phone']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Phone number not found'
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>