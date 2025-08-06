<?php
// delete_property.php
session_start();
require 'db_connection.php';

// Check if user is landlord
if ($_SESSION['role'] !== 'landlord') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $propertyId = $_POST['property_id'] ?? null;
    
    if ($propertyId) {
        try {
            // First check if this property belongs to the logged-in landlord
            $stmt = $pdo->prepare("SELECT id FROM properties WHERE id = ? AND landlord_id = ?");
            $stmt->execute([$propertyId, $_SESSION['user_id']]);
            $property = $stmt->fetch();
            
            if ($property) {
                // Begin transaction
                $pdo->beginTransaction();
                
                try {
                    // Delete property images
                    $stmt = $pdo->prepare("DELETE FROM property_images WHERE property_id = ?");
                    $stmt->execute([$propertyId]);
                    
                    // Delete property ratings
                    $stmt = $pdo->prepare("DELETE FROM property_ratings WHERE property_id = ?");
                    $stmt->execute([$propertyId]);
                    
                    // Delete the property
                    $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ?");
                    $stmt->execute([$propertyId]);
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    $_SESSION['success'] = "Property deleted successfully!";
                } catch (Exception $e) {
                    // Rollback transaction if any error occurs
                    $pdo->rollBack();
                    throw $e;
                }
            } else {
                $_SESSION['error'] = "Property not found or you don't have permission to delete it.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Invalid property ID.";
    }
}

header("Location: landlord_dashboard.php");
exit();
?>