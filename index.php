<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="../SHUSHI/PICS/Untitled-1.jpg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <title>NyumbaHub</title>
    <link rel="stylesheet" href="index.css">
    <style>
        /* Add this style for the user dropdown */
        .user-dropdown {
            position: relative;
            display: inline-block;
            cursor: pointer;
            padding: 10px 15px;
            color: #333;
        }
        
        .user-dropdown:hover {
            background-color: #f5f5f5;
            border-radius: 4px;
        }
        
        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: #fff;
            min-width: 160px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1;
            border-radius: 4px;
        }
        
        .dropdown-content a {
            color: #333;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
        }
        
        .dropdown-content a:hover {
            background-color: #f5f5f5;
        }
        
        .user-dropdown:hover .dropdown-content {
            display: block;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 8px;
            color:rgb(133, 123, 123);
        }

        /* Toggle details button style */
        .toggle-details-btn {
            margin: 10px 0;
            padding: 6px 16px;
            background: #f5f5f5;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.2s;
        }
        .toggle-details-btn:hover {
            background: #e0e0e0;
        }

        /* New styles for price range slider */
        .price-range-container {
            margin: 18px 0 0 0;
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 16px;
            background: #f8f8f8;
            border-radius: 8px;
            padding: 10px 18px;
            box-shadow: 0 2px 8px rgba(76,175,80,0.07);
        }

        .price-range-container label {
            font-weight: 600;
            color: #333;
            letter-spacing: 0.5px;
        }

        #price-range {
            width: 220px;
            accent-color: #4caf50;
            height: 6px;
            border-radius: 5px;
            outline: none;
            background: linear-gradient(90deg, #4caf50 60%, #e0e0e0 60%);
            transition: background 0.3s;
            box-shadow: 0 1px 4px rgba(76,175,80,0.08);
        }

        #price-range::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #4caf50;
            border: 2px solid #fff;
            box-shadow: 0 2px 6px rgba(76,175,80,0.18);
            cursor: pointer;
            transition: background 0.2s;
        }
        #price-range::-moz-range-thumb {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #4caf50;
            border: 2px solid #fff;
            box-shadow: 0 2px 6px rgba(76,175,80,0.18);
            cursor: pointer;
            transition: background 0.2s;
        }
        #price-range::-ms-thumb {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #4caf50;
            border: 2px solid #fff;
            box-shadow: 0 2px 6px rgba(76,175,80,0.18);
            cursor: pointer;
            transition: background 0.2s;
        }

        #price-range:focus {
            outline: 2px solid #4caf50;
        }

        #price-value {
            font-weight: bold;
            color: #388e3c;
            min-width: 90px;
            display: inline-block;
            text-align: right;
            font-size: 17px;
            background: #e8f5e9;
            border-radius: 4px;
            padding: 3px 10px;
            margin-left: 6px;
            letter-spacing: 1px;
            box-shadow: 0 1px 2px rgba(76,175,80,0.06);
        }
    </style>
</head>
<body>

<header>
    <a href="#" class="logo">Nyumba<span>Hub</span></a>
    <nav class="nav-menu">
        <a href="index.php">HOME</a>
        <a href="contact.html">CONTACT</a>
        <a href="About.html">ABOUT</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <div class="user-dropdown">
                <div class="user-info">
                    <i class="fas fa-user-circle" style="font-size: 20px;"></i>
                    <span><?= htmlspecialchars($_SESSION['first_name']) ?></span>
                </div>
                <div class="dropdown-content">
                    <?php if($_SESSION['role'] === 'landlord'): ?>
                        <a href="landlord_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    <?php elseif($_SESSION['role'] === 'admin'): ?>
                        <a href="admin_dashboard.php"><i class="fas fa-cog"></i> Admin Dashboard</a>
                    <?php endif; ?>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        <?php else: ?>
            <a class="reg" href="login.html">
                <i class="fas fa-sign-in-alt"></i> LOGIN
            </a>
        <?php endif; ?>
    </nav>
</header>

<!-- Hero Section -->
<section class="hero-section">
    <div class="slideshow">
        <div class="slide active" style="background-image: url('../hozi/image/banner1.png');"></div>
    </div>
    <div class="hero-content">
        <div class="search-box">
            <h2>Find Your Dream Home</h2>
            <div id="search-filter">
                <form method="get" action="index.php">
                    <select id="filter-district" name="district">
                        <option value="all">All Districts</option>
                        <option value="Ilala" <?= isset($_GET['district']) && $_GET['district'] == 'Ilala' ? 'selected' : '' ?>>Ilala</option>
                        <option value="Kinondoni" <?= isset($_GET['district']) && $_GET['district'] == 'Kinondoni' ? 'selected' : '' ?>>Kinondoni</option>
                        <option value="Temeke" <?= isset($_GET['district']) && $_GET['district'] == 'Temeke' ? 'selected' : '' ?>>Temeke</option>
                        <option value="Ubungo" <?= isset($_GET['district']) && $_GET['district'] == 'Ubungo' ? 'selected' : '' ?>>Ubungo</option>
                        <option value="Kigamboni" <?= isset($_GET['district']) && $_GET['district'] == 'Kigamboni' ? 'selected' : '' ?>>Kigamboni</option>
                    </select>
                    <!-- Price Range Slider -->
                    <div class="price-range-container">
                        <label for="price-range">Price Range (TZS):</label>
                        <input type="range" id="price-range" name="price" min="0" max="2000000" step="50000"
                            value="<?= isset($_GET['price']) ? intval($_GET['price']) : 0 ?>">
                        <span id="price-value"><?= isset($_GET['price']) ? number_format(intval($_GET['price'])) : '0' ?></span>
                    </div>
                    <button type="submit" id="searching">Search</button>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Property Listings -->
<section id="property-listings">
    <?php
    require 'db_connection.php';

    // Get the district filter
    $districtFilter = isset($_GET['district']) && $_GET['district'] != 'all' ? $_GET['district'] . '%' : '%';

    // Get the price filter
    $maxPrice = isset($_GET['price']) ? intval($_GET['price']) : 0;

    try {
        $query = "SELECT p.*, u.phone  
                  FROM properties p
                  JOIN users u ON p.landlord_id = u.id
                  WHERE p.status = 'available'
                  AND p.location LIKE :districtFilter
                  AND p.price <= :maxPrice";

        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':districtFilter', $districtFilter);
        $stmt->bindParam(':maxPrice', $maxPrice, PDO::PARAM_INT);
        $stmt->execute();
        $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($properties)) {
            echo '<div style="text-align:center; margin:40px 0; color:#888; font-size:1.2em;">
                No properties found for the selected price range.
            </div>';
        } else {
            foreach ($properties as $property): 
                // Get average rating for each property
                $ratingQuery = "SELECT AVG(rating) as avg_rating FROM property_ratings WHERE property_id = ?";
                $ratingStmt = $pdo->prepare($ratingQuery);
                $ratingStmt->execute([$property['id']]);
                $ratingResult = $ratingStmt->fetch(PDO::FETCH_ASSOC);
                $avgRating = $ratingResult['avg_rating'] ?? 0;
        ?>
            <div class="property-card <?= $property['status'] === 'unavailable' ? 'unavailable-property' : ''; ?>">
                <div class="property-header">
                    <h3><?= htmlspecialchars($property['title']); ?></h3>
                    <div class="property-status <?= strtolower($property['status']); ?>">
                        <?= ucfirst($property['status']); ?>
                    </div>
                </div>
                <div class="property-slideshow" data-property-id="<?= $property['id'] ?>">
                    <button class="slide-nav slide-prev" onclick="navigateSlide(this, -1)">❮</button>
                    <button class="slide-nav slide-next" onclick="navigateSlide(this, 1)">❯</button>
                    <?php 
                        // Get all images for this property
                        $stmt = $pdo->prepare("SELECT image_url FROM property_images WHERE property_id = ?");
                        $stmt->execute([$property['id']]);
                        $images = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

                        if (empty($images)) {
                            echo '<img src="default-property.jpg" alt="'.htmlspecialchars($property['title']).'" 
                                style="width: 100%; height: 180px; object-fit: cover;">';
                        } else {
                            foreach ($images as $index => $image) {
                                echo '<div class="property-slide '.($index === 0 ? 'active' : '').'">';
                                echo '<img src="'.htmlspecialchars($image).'" alt="'.htmlspecialchars($property['title']).'"
                                    style="width: 100%; height: 180px; object-fit: cover;">';
                                echo '</div>';
                            }
                        }
                    ?>
                </div>
                <div class="property-details">
                    <p><span><i class="fa-solid fa-location-dot"></i></span> <?= htmlspecialchars(str_replace('Ollala', 'Ilala', $property['location'])); ?></p>
                    <p><span><i class="fa-solid fa-bed"></i></span> <?= htmlspecialchars($property['bedrooms']); ?> Bedrooms</p>
                    <p><span><i class="fa-solid fa-sack-dollar"></i></span> TZS <?= number_format($property['price'], 2); ?>/month</p>
                    <p><span><i class="fa-solid fa-circle-info"></i></span><?= htmlspecialchars($property['description']); ?></p>
                </div>
               
                <div class="property-footer">
                    <div class="landlord-info" onclick="window.location.href='landlord_profile_tenant_view.php?id=<?= $property['landlord_id'] ?>'">
                        <?php 
                            $profilePic = getLandlordProfilePic($property['landlord_id']);
                            $landlordName = getLandlordName($property['landlord_id']);
                            if (!empty($profilePic)): ?>
                                <img src="<?= $profilePic ?>" alt="Landlord">
                        <?php else: ?>
                                <div class="avatar-fallback"><?= getInitials($landlordName) ?></div>
                        <?php endif; ?>
                        <span><?= htmlspecialchars($landlordName) ?></span>
                    </div>
                    <div class="property-rating" data-property-id="<?= $property['id'] ?>">
                        <?php 
                            for ($i = 1; $i <= 5; $i++): ?>
                            <span class="star" data-rating="<?= $i ?>" 
                                style="color: <?= $i <= round($avgRating) ? '#' : '#ddd' ?>">
                                ★
                            </span>
                        <?php endfor; ?>
                        <span class="rating-text">(<?= number_format($avgRating, 1) ?>)</span>
                    </div>
                </div>
            <div class="property-actions">
  <div class="property-actions">
    <?php
    // Format phone number for WhatsApp
    $rawPhone = preg_replace('/\D/', '', $property['phone']); // Remove non-digits
    if (strpos($rawPhone, '0') === 0) {
        $waPhone = '255' . substr($rawPhone, 1);
    } else {
        $waPhone = $rawPhone;
    }
?>
<a href="https://wa.me/<?= htmlspecialchars($waPhone) ?>" class="contact-btn" target="_blank">
    Contact Landlord
</a>
</div>
</div>
            </div>
        <?php endforeach;
        }
    } catch (PDOException $e) {
        echo "<p>Error loading properties: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    ?>
</section>

<footer>
    <p>&copy; 2025 NyumbaHub. All rights reserved.</p>
</footer>

<script>
    // Slideshow navigation function
    function navigateSlide(button, direction) {
        const slideshow = button.closest('.property-slideshow');
        const slides = slideshow.querySelectorAll('.property-slide');
        let currentIndex = 0;

        slides.forEach((slide, index) => {
            if (slide.classList.contains('active')) {
                currentIndex = index;
                slide.classList.remove('active');
            }
        });

        let newIndex = currentIndex + direction;
        if (newIndex < 0) newIndex = slides.length - 1;
        if (newIndex >= slides.length) newIndex = 0;

        slides[newIndex].classList.add('active');
    }

    // Auto-advance slideshow every 5 seconds
    function autoAdvanceSlides() {
        document.querySelectorAll('.property-slideshow').forEach(slideshow => {
            const slides = slideshow.querySelectorAll('.property-slide');
            if (slides.length > 1) {
                const activeIndex = Array.from(slides).findIndex(slide => slide.classList.contains('active'));
                const nextIndex = (activeIndex + 1) % slides.length;

                slides[activeIndex].classList.remove('active');
                slides[nextIndex].classList.add('active');
            }
        });
    }

    setInterval(autoAdvanceSlides, 5000);

    // Rating submission logic
    document.querySelectorAll('.property-rating').forEach(ratingContainer => {
        const propertyId = ratingContainer.dataset.propertyId;
        const stars = ratingContainer.querySelectorAll('.star');

        stars.forEach(star => {
            star.addEventListener('click', async () => {
                const rating = star.dataset.rating;

                try {
                    const response = await fetch('rate_property.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            property_id: propertyId,
                            rating: rating,
                            comment: ''
                        })
                    });

                    const result = await response.json();

                    if (result.success) {
                        stars.forEach((s, i) => {
                            s.style.color = i < rating ? '#ffcc00' : '#ddd';
                        });
                        const ratingText = ratingContainer.querySelector('.rating-text');
                        ratingText.textContent = `(${result.average_rating.toFixed(1)})`;

                        alert('Rating submitted successfully!');
                    } else {
                        alert('Error submitting rating: ' + (result.error || 'Unknown error'));
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Failed to submit rating');
                }
            });
        });
    });

    // Price range slider live update
document.addEventListener('DOMContentLoaded', function() {
    const priceRange = document.getElementById('price-range');
    const priceValue = document.getElementById('price-value');
    if (priceRange && priceValue) {
        priceRange.addEventListener('input', function() {
            priceValue.textContent = parseInt(this.value).toLocaleString();
        });
    }
});
</script>
</body>
</html>