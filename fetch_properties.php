<?php
require 'db_connection.php';

header('Location: landlord_dashboard.php');

try {
    $searchTerm = isset($_GET['search']) ? '%' . $_GET['search'] . '%' : '%';
    $districtFilter = isset($_GET['district']) && $_GET['district'] != 'all' ? $_GET['district'] . '%' : '%';

    $query = "SELECT * FROM properties 
              WHERE (title LIKE :searchTerm OR description LIKE :searchTerm)
              AND location LIKE :districtFilter
              AND status = 'available'";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':searchTerm', $searchTerm);
    $stmt->bindParam(':districtFilter', $districtFilter);
    $stmt->execute();
    
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>