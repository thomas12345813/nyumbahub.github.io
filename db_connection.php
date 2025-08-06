<?php
// db_connection.php
$host = 'localhost';
$db = 'hozi';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

function getLandlordName($landlordId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT first_name, middle_name, last_name FROM users WHERE id = ?");
    $stmt->execute([$landlordId]);
    $name = $stmt->fetch(PDO::FETCH_ASSOC);
    return $name['first_name'] . ' ' . (!empty($name['middle_name']) ? $name['middle_name'] . ' ' : '') . $name['last_name'];
}

function getLandlordProfilePic($landlordId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT profile_picture FROM landlord_profiles WHERE landlord_id = ?");
    $stmt->execute([$landlordId]);
    return $stmt->fetchColumn() ?: 'default-avatar.jpg';
}

function displayStarRating($rating) {
    $fullStars = floor($rating);
    $halfStar = round($rating - $fullStars);
    $emptyStars = 5 - $fullStars - $halfStar;
    
    $html = str_repeat('★', $fullStars);
    $html .= $halfStar ? '½' : '';
    $html .= str_repeat('☆', $emptyStars);
    
    return $html;
}
function getPropertyAverageRating($propertyId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT AVG(rating) FROM property_ratings WHERE property_id = ?");
    $stmt->execute([$propertyId]);
    return $stmt->fetchColumn() ?: 0; // Return 0 if no ratings exist
}

function getInitials($first_name, $middle_name = '', $last_name = '') {
    $initials = strtoupper(substr($first_name, 0, 1));
    if (!empty($middle_name)) {
        $initials .= strtoupper(substr($middle_name, 0, 1));
    }
    $initials .= strtoupper(substr($last_name, 0, 1));
    return $initials;
}
?>