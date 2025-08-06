<?php
session_start();
require 'db_connection.php';

if ($_SESSION['role'] !== 'landlord') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $property_id = $_POST['property_id'];
    $status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE properties SET status = :status WHERE id = :id AND landlord_id = :landlord_id");
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $property_id);
        $stmt->bindParam(':landlord_id', $_SESSION['user_id']);
        $stmt->execute();
        
        $_SESSION['success'] = "Property status updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating property status: " . $e->getMessage();
    }
}

header("Location: landlord_dashboard.php");
exit();
?>