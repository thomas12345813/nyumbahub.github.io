<?php

// landlord_profile_tenant_view.php
session_start();
require 'db_connection.php';

// Allow any logged-in user to view landlord profile
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

// Get landlord ID from query parameter
$landlordId = $_GET['id'] ?? null;
if (!$landlordId) {
    header("Location: index.php");
    exit();
}

// Get landlord profile data
$stmt = $pdo->prepare("
    SELECT u.first_name, u.middle_name, u.last_name, u.email, u.phone, 
           lp.description, lp.profile_picture, lp.created_at 
    FROM users u
    LEFT JOIN landlord_profiles lp ON u.id = lp.landlord_id
    WHERE u.id = ? AND u.role = 'landlord'
");
$stmt->execute([$landlordId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    header("Location: index.php");
    exit();
}

// Get landlord's available properties
$stmt = $pdo->prepare("
    SELECT p.*, 
           (SELECT AVG(rating) FROM property_ratings WHERE property_id = p.id) as avg_rating
    FROM properties p
    WHERE p.landlord_id = ? AND p.status = 'available'
    ORDER BY p.created_at DESC
    LIMIT 6
");
$stmt->execute([$landlordId]);
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get average rating for the landlord
$stmt = $pdo->prepare("
    SELECT AVG(pr.rating) as avg_rating
    FROM property_ratings pr
    JOIN properties p ON pr.property_id = p.id
    WHERE p.landlord_id = ?
");
$stmt->execute([$landlordId]);
$avgRating = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>NyumbaHub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #FF6600;
            --dark: #222222;
            --light: #FFFFFF;
            --gray: #F5F5F5;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--gray);
            color: var(--dark);
        }
        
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
            border: 5px solid var(--primary);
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
        
        .back-btn {
            background: var(--dark);
            color: white;
            padding: 10px 25px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .back-btn:hover {
            background: #111;
            transform: translateY(-2px);
        }
        
        .section-title {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .properties-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr); /* 4 columns */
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
            color: var(--primary);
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
            font-size: 25px; 
        }
        
        .view-btn {
            display: inline-block;
            padding: 8px 15px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .view-btn:hover {
            background: #e65c00;
        }
        
        .rating-display {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .rating-value {
            font-size: 24px;
            font-weight: bold;
        }
        
        /* Add to your <style> */
.property-slideshow {
    position: relative;
}
.slide-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(34,34,34,0.7);
    color: #fff;
    border: none;
    font-size: 16px; /* reduced from 22px */
    padding: 3px 7px; /* reduced from 6px 12px */
    border-radius: 50%;
    cursor: pointer;
    z-index: 2;
}
.slide-arrow.left { left: 10px; }
.slide-arrow.right { right: 10px; }
.property-slideshow img { transition: opacity 0.3s; }

        @media (max-width: 1024px) {
            .properties-grid {
                grid-template-columns: repeat(2, 1fr); /* 2 columns on tablets */
            }
        }
        @media (max-width: 600px) {
            .properties-grid {
                grid-template-columns: 1fr; /* 1 column on mobile */
            }
        }
        @media (max-width: 768px) {
            .profile-header {
                padding: 15px;
            }
            
            .profile-picture {
                width: 120px;
                height: 120px;
            }
            
            .profile-stats {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>

    
    <div class="profile-container">
        <div class="profile-header">
            <img src="<?= htmlspecialchars($profile['profile_picture'] ?? 'default-avatar.jpg') ?>" 
                 alt="Profile Picture" class="profile-picture">
            <h1 class="profile-name"><?= htmlspecialchars($profile['first_name'] . ' ' . (!empty($profile['middle_name']) ? $profile['middle_name'] . ' ' : '') . $profile['last_name']) ?></h1>
            <div class="profile-email"><?= htmlspecialchars($profile['email']) ?></div>
            
            <?php if ($avgRating): ?>
                <div class="rating-display">
                    <div class="rating-value"><?= round($avgRating, 1) ?></div>
                    <div class="stars">
                        <?= str_repeat('★', round($avgRating)) ?>
                        <?= str_repeat('☆', 5 - round($avgRating)) ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($profile['description'])): ?>
                <div class="profile-bio"><?= nl2br(htmlspecialchars($profile['description'])) ?></div>
            <?php endif; ?>
            
            <div class="profile-stats">
                <div class="profile-stat">
                    <div class="profile-stat-value"><?= count($properties) ?></div>
                    <div class="profile-stat-label">Available Properties</div>
                </div>
                <div class="profile-stat">
                    <div class="profile-stat-value">
                        <?= $profile['phone'] ? htmlspecialchars($profile['phone']) : 'Not provided' ?>
                    </div>
                    <div class="profile-stat-label">Contact Phone</div>
                </div>
            </div>
            
            <a href="javascript:history.back()" class="back-btn">Back to Properties</a>
        </div>
        
        <div>
            
            <?php if (empty($properties)): ?>
                <p>This landlord currently has no available properties.</p>
            <?php else: ?>
                <div class="properties-grid">
                    <?php foreach ($properties as $property): ?>
                        <div class="property-card">
                            <?php 
                                // Get all images for the property
                                $stmt = $pdo->prepare("SELECT image_url FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, id ASC");
                                $stmt->execute([$property['id']]);
                                $images = $stmt->fetchAll(PDO::FETCH_COLUMN);
                                if (empty($images)) $images[] = 'default-property.jpg';
                                $propertyAvgRating = $property['avg_rating'] !== null ? round($property['avg_rating'], 1) : 0;
                            ?>
                            <div class="property-slideshow">
                                <?php foreach ($images as $idx => $img): ?>
                                    <img src="<?= htmlspecialchars($img) ?>" 
                                         alt="<?= htmlspecialchars($property['title']) ?>" 
                                         class="property-image" style="display:<?= $idx === 0 ? 'block' : 'none' ?>;">
                                <?php endforeach; ?>
                                <?php if (count($images) > 1): ?>
                                    <button class="slide-arrow left" data-dir="prev"><i class="fa-solid fa-chevron-left"></i></button>
                                    <button class="slide-arrow right" data-dir="next"><i class="fa-solid fa-chevron-right"></i></button>
                                <?php endif; ?>
                            </div>
                            <div class="property-details">
                                <div class="property-title"><?= htmlspecialchars($property['title']) ?></div>
                                <div class="property-price">TZS <?= number_format($property['price'], 2) ?>/month</div>
                                <p><span><i class="fa-solid fa-location-dot"></i></span> <?= htmlspecialchars($property['location']); ?></p>
                                
                                <div class="property-rating" data-property-id="<?= $property['id'] ?>" data-avg-rating="<?= $propertyAvgRating ?>">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="star" data-rating="<?= $i ?>" 
                                            style="cursor: pointer; color: <?= $i <= round($propertyAvgRating) ? '#ffcc00' : '#ddd' ?>">
                                            ★
                                        </span>
                                    <?php endfor; ?>
                                    <span class="rating-text">(<?= $propertyAvgRating ?>)</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
document.querySelectorAll('.property-slideshow').forEach(function(slideshow) {
    const slides = slideshow.querySelectorAll('.property-image');
    let current = 0;
    function showSlide(idx) {
        slides.forEach((img, i) => {
            img.style.display = (i === idx) ? '' : 'none';
        });
        current = idx;
    }
    slideshow.querySelectorAll('.slide-arrow').forEach(btn => {
        btn.addEventListener('click', function() {
            let dir = this.getAttribute('data-dir');
            let next = dir === 'next' ? (current + 1) % slides.length : (current - 1 + slides.length) % slides.length;
            showSlide(next);
        });
    });
});
</script>
</body>
</html>