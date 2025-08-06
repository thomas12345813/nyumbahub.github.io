<?php
session_start();
require 'db_connection.php';

// Check if user is landlord
if ($_SESSION['role'] !== 'landlord') {
    header("Location: index.php");
    exit();
}

// Get landlord profile data
$landlordId = $_SESSION['user_id'];
$stmt = $pdo->prepare("
    SELECT u.first_name, u.middle_name, u.last_name, u.email, u.phone, 
           lp.description, lp.profile_picture, lp.created_at 
    FROM users u
    LEFT JOIN landlord_profiles lp ON u.id = lp.landlord_id
    WHERE u.id = ?
");

$stmt->execute([$landlordId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = $_POST['phone'] ?? '';
    $description = $_POST['description'] ?? '';
    $location = $_POST['location'] ?? '';
    
    try {
        // Update basic user info
        $stmt = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
        $stmt->execute([$phone, $landlordId]);
        
     
       // Handle profile picture upload
$profilePicture = $defaultAvatar; // Default value
if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/profile_pictures/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $fileExt = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
    $fileName = 'landlord_' . $landlordId . '_' . time() . '.' . $fileExt;
    $uploadPath = $uploadDir . $fileName;
    
    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $uploadPath)) {
        $profilePicture = $uploadPath;
        
        // Delete old profile picture if it exists and isn't the default
        if (!empty($profile['profile_picture']) && $profile['profile_picture'] !== $defaultAvatar) {
            @unlink($profile['profile_picture']);
        }
    }
}
        
        // Update or insert landlord profile
        $stmt = $pdo->prepare("
            INSERT INTO landlord_profiles (landlord_id, description, profile_picture, phone)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            description = VALUES(description),
            profile_picture = VALUES(profile_picture),
            phone = VALUES(phone)
        ");
        $stmt->execute([$landlordId, $description, $profilePicture, $phone]);
        
        $_SESSION['success'] = "Profile updated successfully!";
        header("Location: landlord_profile.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
}

// Get landlord's properties for display
$stmt = $pdo->prepare("
    SELECT p.*, 
           (SELECT AVG(rating) FROM property_ratings WHERE property_id = p.id) as avg_rating
    FROM properties p
    WHERE p.landlord_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$landlordId]);
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../SHUSHI/PICS/Untitled-1.jpg">
    <title>NyumbaHub</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .profile-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #ff6600;
            margin-bottom: 20px;
        }
        
        .profile-name {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .profile-email {
            color: #7f8c8d;
            margin-bottom: 15px;
        }
        
        .profile-bio {
            text-align: center;
            max-width: 600px;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .profile-stats {
            display: flex;
            gap: 30px;
            margin-bottom: 20px;
        }
        
        .profile-stat {
            text-align: center;
        }
        
        .profile-stat-value {
            font-size: 20px;
            font-weight: bold;
        }
        
        .profile-stat-label {
            font-size: 14px;
            color: #7f8c8d;
        }
        
        .edit-profile-btn {
       display: inline-block;
       background: var(--secondary-color);
       color: white;
       padding: 12px 20px;
       border-radius: 10px;
       text-decoration: none;
       font-size: 16px;
       margin-top: 10px;
       transition: 0.3s;
       width: 150px;
        }
        
        .edit-profile-btn:hover {
            background-color: black;
            transform: translateY(-3px);
        }
        
        .profile-content {
            display: flex;
            gap: 20px;
        }
        
        .profile-form {
            display: none; /* Hidden by default */
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1000;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }

        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }

        .close-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 24px;
            cursor: pointer;
            color: #777;
        }
        
        .close-btn:hover {
            color: #333;
        }
        
        .profile-properties {
            flex: 2;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .profile-picture-upload {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .profile-picture-preview {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .properties-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 2fr));
            gap: 20px;
        }
        
        .property-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .property-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .property-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }
        
        .property-details {
            padding: 15px;
        }
        
        .property-title {
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .property-price {
            color: #ff6600;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .property-location {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .property-rating {
            color: #ffcc00;
            margin-bottom: 10px;
        }
        
        .property-status {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .property-status.available {
            background: #2ecc71;
            color: white;
        }
        
        .property-status.rented {
            background: #e74c3c;
            color: white;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .property-image-slider {
    position: relative;
    width: 100%;
    height: 180px;
    overflow: hidden;
}

.star {
    font-size: 1.2em;
    transition: color 0.2s;
    cursor: pointer;
}

.star:hover, .star:hover ~ .star {
    color: #ffcc00 !important;
}

.rating-text {
    font-size: 0.9em;
    color: #777;
    margin-left: 5px;
}
.slider-container {
    position: relative;
    width: 100%;
    height: 100%;
}

.slide {
    position: absolute;
    width: 100%;
    height: 100%;
    opacity: 0;
    transition: opacity 0.5s ease;
}

.slide.active {
    opacity: 1;
}

.slide img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.slider-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(0, 0, 0, 0.7);
    color: white;
    border: none;
    padding: 12px 15px;
    cursor: pointer;
    z-index: 10;
    border-radius: 50%;
    font-size: 18px;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
}

.slider-nav:hover {
    background: rgba(0, 0, 0, 0.9);
    transform: translateY(-50%) scale(1.1);
}

.slider-nav.prev {
    left: 10px;
}

.slider-nav.next {
    right: 10px;
}

.slider-nav:hover {
    background: rgba(0,0,0,0.8);
}
        
        @media (max-width: 768px) {
            .profile-content {
                flex-direction: column;
            }
            
            .profile-header {
                padding: 15px;
            }
            
            .profile-picture {
                width: 120px;
                height: 120px;
            }
        }
    </style>
</head>
<body>
  
    
    <div class="profile-container">
        <?php if (isset($_SESSION['error'])): ?>
            <div class="error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
      <div class="profile-header">
            <img src="<?= htmlspecialchars($profile['profile_picture'] ?? 'default-avatar.jpg') ?>" 
                 alt="Profile Picture" class="profile-picture">
            <h1 class="profile-name"><?= htmlspecialchars($profile['first_name'] . ' ' . (!empty($profile['middle_name']) ? $profile['middle_name'] . ' ' : '') . $profile['last_name']) ?></h1>
         <div class="profile-email"><?= htmlspecialchars($profile['email']) ?></div>
            
            <?php if (!empty($profile['description'])): ?>
                <div class="profile-bio"><?= nl2br(htmlspecialchars($profile['description'])) ?></div>
            <?php endif; ?>
            
            <div class="profile-stats">
                <div class="profile-stat">
                    <div class="profile-stat-value"><?= count($properties) ?></div>
                    <div class="profile-stat-label">Properties</div>
                </div>
                <div class="profile-stat">
                    <div class="profile-stat-value">
                        <?php 
                            $activeLeases = array_filter($properties, function($p) {
                                return $p['status'] === 'rented';
                            });
                            echo count($activeLeases);
                        ?>
                    </div>
                    <div class="profile-stat-label">Active Leases</div>
                </div>
              
            </div>
            
           <button class="edit-profile-btn"><a href="#edit-profile" ></a>Edit Profile</button> 
        </div>
        
        <div class="profile-content">

               <!-- Add overlay div -->
                <div class="overlay" id="overlay"></div>
    
                  <!-- Modified profile form with close button -->
                  <div class="profile-form" id="edit-profile">
                     <span class="close-btn" id="close-btn">&times;</span>
                      <h2 class="section-title">Edit Profile</h2>
                             <form method="POST" enctype="multipart/form-data">
                      <div class="form-group">
                          <label for="profile_picture">Profile Picture</label>
                       <div class="profile-picture-upload">
                            <img src="<?= htmlspecialchars($profile['profile_picture'] ?? 'default-avatar.jpg') ?>" 
                            alt="Current Profile Picture" class="profile-picture-preview" id="profile-picture-preview">
                           <input type="file" name="profile_picture" id="profile_picture" accept="image/*">
                   </div>
               </div>
            
            <div class="form-group">
                <label for="description">Bio</label>
                <textarea name="description" id="description"><?= htmlspecialchars($profile['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>">
            </div>
            
            <button type="submit" class="btn">Save Changes</button>
        </form>
    </div>
    
            
            <div class="profile-properties">
            
                
                <?php if (empty($properties)): ?>
                    <p>You haven't listed any properties yet.</p>
                    <a href="landlord_add_property.php" class="btn">Add Your First Property</a>
                <?php else: ?>
                    <div class="properties-grid">
                        <?php foreach ($properties as $property): ?>
                    

<div class="property-card">
    <div class="property-image-slider">
        <?php 
        // Get all images for the property
        $imgStmt = $pdo->prepare("SELECT image_url FROM property_images WHERE property_id = ? ORDER BY is_primary DESC");
        $imgStmt->execute([$property['id']]);
        $images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($images)) {
            $images = ['default-property.jpg'];
        }
        ?>
        
        <div class="slider-container">
            <?php foreach ($images as $index => $image): ?>
                <div class="slide <?= $index === 0 ? 'active' : '' ?>">
                    <img src="<?= htmlspecialchars($image) ?>" alt="<?= htmlspecialchars($property['title']) ?>">
                </div>
            <?php endforeach; ?>
            
            <?php if (count($images) > 1): ?>
             <button class="slider-nav prev">❮</button>
             <button class="slider-nav next">❯</button>
             <?php endif; ?>
        </div>
    </div>
    
    <div class="property-details">
        <div class="property-title"><?= htmlspecialchars($property['title']) ?></div>
        <div class="property-price">TZS <?= number_format($property['price'], 2) ?>/month</div>
       <p><span><i class="fa-solid fa-location-dot"></i></span> <?php echo htmlspecialchars($property['location']); ?></p>
        
      <div class="property-rating" data-property-id="<?= $property['id'] ?>" data-avg-rating="<?= $property['avg_rating'] ?>">
    <?php for ($i = 1; $i <= 5; $i++): ?>
        <span class="star" data-rating="<?= $i ?>" 
              style="color: <?= $i <= round($property['avg_rating']) ? '#ffcc00' : '#ddd' ?>">
            ★
        </span>
    <?php endfor; ?>
    <span class="rating-text">(<?= number_format($property['avg_rating'], 1) ?>)</span>
</div>
        
        <span class="property-status <?= $property['status'] ?>">
            <?= ucfirst($property['status']) ?>
        </span>
    </div>
</div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div style="text-align: center; margin-top: 20px;">
                       <a href="landlord_dashboard.php" class="btn">View Dashboard</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
  
    
    <script>
        // Preview profile picture before upload
        document.getElementById('profile_picture').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profile-picture-preview').src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        });
        
        // Show/hide edit profile form
        document.querySelector('.edit-profile-btn').addEventListener('click', function() {
            document.getElementById('edit-profile').style.display = 'block';
            document.getElementById('overlay').style.display = 'block';
            document.body.style.overflow = 'hidden'; // Prevent scrolling
        });
        
        // Close button functionality
        document.getElementById('close-btn').addEventListener('click', function() {
            document.getElementById('edit-profile').style.display = 'none';
            document.getElementById('overlay').style.display = 'none';
            document.body.style.overflow = 'auto'; // Re-enable scrolling
        });
        
        // Close when clicking on overlay
        document.getElementById('overlay').addEventListener('click', function() {
            document.getElementById('edit-profile').style.display = 'none';
            this.style.display = 'none';
            document.body.style.overflow = 'auto';
        });

        // Property image slider functionality
document.querySelectorAll('.slider-container').forEach(slider => {
    const slides = slider.querySelectorAll('.slide');
    const prevBtn = slider.querySelector('.prev');
    const nextBtn = slider.querySelector('.next');
    let currentSlide = 0;
    
    function showSlide(index) {
        slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === index);
        });
    }
    
    if (prevBtn && nextBtn) {
        prevBtn.addEventListener('click', () => {
            currentSlide = (currentSlide - 1 + slides.length) % slides.length;
            showSlide(currentSlide);
        });
        
        nextBtn.addEventListener('click', () => {
            currentSlide = (currentSlide + 1) % slides.length;
            showSlide(currentSlide);
        });
    }
});
    </script>
</body>
</html>