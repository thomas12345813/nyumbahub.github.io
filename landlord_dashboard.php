<?php
session_start();
// Check if user is landlord
if ($_SESSION['role'] !== 'landlord') {
    header("Location: index.php");
    exit();
}

// Database connection
$host = 'localhost';
$db = 'hozi';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get landlord properties
    $stmt = $pdo->prepare("SELECT * FROM properties WHERE landlord_id = :landlord_id");
    $stmt->bindParam(':landlord_id', $_SESSION['user_id']);
    $stmt->execute();
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    
    // Get notifications
    $notifications = [];
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../SHUSHI/PICS/Untitled-1.jpg">
    <link rel="stylesheet" href="landlord_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   <title>NyumbaHub</title>

</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1><i class="fa-solid fa-circle-user"></i> Landlord Dashboard</h1>
            <div class="header-right">
                <p class="welcome-message">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?></p>
                <a href="landlord_profile.php" class="btn btn-outline">My Profile</a>
                <a href="index.php" class="btn btn-outline">Home</a>
            </div>
        </div>
        
        <!-- Add Property Card -->
        <div class="add-property-card">
            <h2>Add Your Property</h2>
            <p>Get started by listing your property to attract potential tenants. Fill in the details and upload photos to make your listing stand out.</p>
            <a href="landlord_add_property.php" class="btn">Add New Property</a>
        </div>
        
        <div class="stats-section">
            <div class="stat-card">
                <h2>Total Properties</h2>
                <div class="stat-value"><?php echo count($properties); ?></div>
                <div class="stat-actions">
                    <a href="landlord_add_property.php">Add New</a>
                </div>
            </div>
            


        </div>
        
 <!-- Inotifications section  -->
<div class="notifications-section">
    <div class="notifications-header">
        <h2>
           <span><i class="fa-solid fa-bell"></i></span> Notifications 
            <?php 
            // Get unread notifications count
            $stmt = $pdo->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE landlord_id = :landlord_id AND is_read = 0");
            $stmt->bindParam(':landlord_id', $_SESSION['user_id']);
            $stmt->execute();
            $unread_count = $stmt->fetch(PDO::FETCH_ASSOC)['unread_count'];
            
            if ($unread_count > 0): ?>
                <span class="notification-badge"><?php echo $unread_count; ?></span>
            <?php endif; ?>
        </h2>
        <button id="toggle-read-notifications" class="btn btn-outline">Show Notifications</button>
    </div>
    
    <?php 
    // Get unread notifications
    $stmt = $pdo->prepare("
        SELECT n.*, p.title as property_title 
        FROM notifications n
        LEFT JOIN properties p ON n.property_id = p.id
        WHERE n.landlord_id = :landlord_id AND n.is_read = 0
        ORDER BY n.created_at DESC
    ");
    $stmt->bindParam(':landlord_id', $_SESSION['user_id']);
    $stmt->execute();
    $unread_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get read notifications (initially hidden)
    $stmt = $pdo->prepare("
        SELECT n.*, p.title as property_title 
        FROM notifications n
        LEFT JOIN properties p ON n.property_id = p.id
        WHERE n.landlord_id = :landlord_id AND n.is_read = 1
        ORDER BY n.created_at DESC
    ");
    $stmt->bindParam(':landlord_id', $_SESSION['user_id']);
    $stmt->execute();
    $read_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <!-- Unread Notifications -->
    <div class="notifications-list">
        <?php foreach($unread_notifications as $notification): ?>
            <div class="notification-item unread" data-id="<?php echo $notification['id']; ?>">
                <div class="notification-message">
                    <?php echo htmlspecialchars($notification['message']); ?>
                    <?php if ($notification['property_title']): ?>
                        (<?php echo htmlspecialchars($notification['property_title']); ?>)
                    <?php endif; ?>
                </div>
                <div class="notification-time">
                    <?php echo htmlspecialchars($notification['created_at']); ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <!-- Read Notifications (hidden by default) -->
        <div class="read-notifications" style="display: none;">
            <?php foreach($read_notifications as $notification): ?>
                <div class="notification-item read" data-id="<?php echo $notification['id']; ?>">
                    <div class="notification-message">
                        <?php echo htmlspecialchars($notification['message']); ?>
                        <?php if ($notification['property_title']): ?>
                            (<?php echo htmlspecialchars($notification['property_title']); ?>)
                        <?php endif; ?>
                    </div>
                    <div class="notification-time">
                        <?php echo htmlspecialchars($notification['created_at']); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
        
        <div class="properties-section">
            <h2>Properties Overview</h2>
            <div class="property-stats">
                <div class="property-stat">
                    <div class="property-stat-label">Available Properties</div>
                    <div class="property-stat-value">
                        <?php 
                            $available = array_filter($properties, function($item) {
                                return $item['status'] === 'available';
                            });
                            echo count($available);
                        ?>
                    </div>
                </div>
                <div class="property-stat">
                    <div class="property-stat-label">Rented Properties</div>
                    <div class="property-stat-value">
                        <?php 
                            $rented = array_filter($properties, function($item) {
                                return $item['status'] === 'rented';
                            });
                            echo count($rented);
                        ?>
                    </div>
                </div>

            </div>

            <!-- Current Properties List -->
            <div class="properties-section">
                <h2>Your Properties</h2>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <div class="properties-list">
                    <?php foreach ($properties as $property): ?>
                        <div class="property-item">
                            <h3><?= htmlspecialchars($property['title']) ?></h3>
                            <p><?= htmlspecialchars($property['location']) ?> - TZS <?= number_format($property['price'], 2) ?>/month</p>
                            
                            <form method="POST" action="update_property_status.php" class="status-form">
                                <input type="hidden" name="property_id" value="<?= $property['id'] ?>">
                                <div class="status-toggle">
    <label>
        <input type="radio" name="status" value="available" <?= $property['status'] === 'available' ? 'checked' : '' ?>>
        Available
    </label>
    <label>
        <input type="radio" name="status" value="rented" <?= $property['status'] === 'rented' ? 'checked' : '' ?>>
        Rented
    </label>
  
</div>
                                <button type="submit" class="btn btn-outline">Update Status</button>
                            </form>
                            
                            <div class="property-actions">
                                <form method="POST" action="delete_property.php" style="display:inline;">
                                    <input type="hidden" name="property_id" value="<?= $property['id'] ?>">
                                    <button type="submit" class="btn btn-outline" onclick="return confirm('Are you sure you want to delete this property? This action cannot be undone.');">Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
          
        </div>
        
        <div class="footer">
            <p>&copy; 2025 NyumbaHub. All rights reserved.</p>
        </div>
    </div>

    <script>
document.addEventListener('DOMContentLoaded', function() {
    // Mark as read when clicked
    document.querySelectorAll('.notification-item.unread').forEach(item => {
        item.addEventListener('click', function() {
            const notificationId = this.getAttribute('data-id');
            
            // Send AJAX request to mark as read
            fetch('mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'notification_id=' + notificationId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.classList.remove('unread');
                    this.classList.add('read');
                    
                    // Update unread count
                    const badge = document.querySelector('.notification-badge');
                    if (badge) {
                        const newCount = parseInt(badge.textContent) - 1;
                        if (newCount > 0) {
                            badge.textContent = newCount;
                        } else {
                            badge.remove();
                        }
                    }
                }
            });
        });
    });
    
    // Toggle read notifications
    const toggleBtn = document.getElementById('toggle-read-notifications');
    const readNotifications = document.querySelector('.read-notifications');
    
    toggleBtn.addEventListener('click', function() {
        if (readNotifications.style.display === 'none') {
            readNotifications.style.display = 'block';
            this.textContent = 'Hide Notification';
        } else {
            readNotifications.style.display = 'none';
            this.textContent = 'Show Notification';
        }
    });
});
</script>
</body>
</html>