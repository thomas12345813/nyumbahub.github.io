<?php
session_start();
require_once 'db_connection.php'; // Assuming you have a db connection file

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notification_id'])) {
    try {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND landlord_id = ?');
        $stmt->execute([$_POST['notification_id'], $_SESSION['user_id']]);
        
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['error' => 'Invalid request']);
}
?>