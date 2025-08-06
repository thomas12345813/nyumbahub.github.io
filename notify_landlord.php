<?php
header('location: landlord_dashboard.php');

$host = 'localhost';
$db = 'hozi';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $data = json_decode(file_get_contents('php://input'), true);
    
    // Get landlord ID for this property
    $stmt = $pdo->prepare('SELECT landlord_id FROM properties WHERE id = ?');
    $stmt->execute([$data['property_id']]);
    $property = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($property) {
        // Insert notification
        $stmt = $pdo->prepare('INSERT INTO notifications (landlord_id, property_id, action_type, message, is_read) 
                              VALUES (?, ?, ?, ?, 0)');
        
        $message = $data['action'] === 'view' 
            ? 'Someone viewed your property' 
            : 'Someone wants to contact you about your property';
            
        $stmt->execute([
            $property['landlord_id'],
            $data['property_id'],
            $data['action'],
            $message
        ]);
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Property not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>