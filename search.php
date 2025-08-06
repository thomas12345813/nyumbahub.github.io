<?php
require 'db_connection.php';

// Get search parameters
$searchTerm = isset($_GET['search']) ? '%' . $_GET['search'] . '%' : '%';
$districtFilter = isset($_GET['district']) && $_GET['district'] != 'all' ? $_GET['district'] . '%' : '%';

try {
    // Query with district filtering
    $query = "SELECT * FROM properties 
              WHERE (title LIKE :searchTerm OR description LIKE :searchTerm)
              AND location LIKE :districtFilter
              AND status = 'available'";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':searchTerm', $searchTerm);
    $stmt->bindParam(':districtFilter', $districtFilter);
    $stmt->execute();
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Display results 
    foreach ($properties as $property): ?>
        <div class="property-card <?php echo $property['status'] === 'unavailable' ? 'unavailable-property' : ''; ?>">
                    <div class="property-header">
                        <h3><?php echo htmlspecialchars($property['title']); ?></h3>
                        <div class="property-status <?php echo strtolower($property['status']); ?>">
                            <?php echo ucfirst($property['status']); ?>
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
                    <p><span><i class="fa-solid fa-location-dot"></i></span> <?php echo htmlspecialchars($property['location']); ?></p>
                        <p><span><i class="fa-solid fa-bed"></i></span> <?php echo htmlspecialchars($property['bedrooms']); ?> Bedrooms</p>
                        <p><span><i class="fa-solid fa-sack-dollar"></i></span> TZS <?php echo number_format($property['price'], 2); ?>/month</p>
                    </div>

                    <div class="property-footer">
                       <div class="landlord-info" onclick="window.location.href='landlord_profile_tenant_view.php?id=<?= $property['landlord_id'] ?>'">
                           <?php 
                                $profilePic = getLandlordProfilePic($property['landlord_id']);
                                if (!empty($profilePic)): ?>
                                    <img src="<?= $profilePic ?>" alt="Landlord">
                           <?php else: ?>
                                    <div class="avatar-fallback"><?= getInitials(getLandlordName($property['landlord_id'])) ?></div>
                           <?php endif; ?>
                           <span><?= getLandlordName($property['landlord_id']) ?></span>
                       </div>
    
                       <div class="property-rating" data-landlord-id="<?= $property['landlord_id'] ?>">
                          <?= displayStarRating(getPropertyAverageRating($property['id'])) ?>
                       </div>
                    </div>
                    <div class="property-actions">
                        <button class="view-btn" onclick="window.location.href='property-details.php?id=<?php echo $property['id']; ?>'">View Details</button>
                        <button class="contact-btn" data-property-id="<?php echo $property['id']; ?>">Contact Landlord</button>
                    </div>
                </div>
    <?php endforeach;
    
} catch (PDOException $e) {
    echo "<p>Error loading properties: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>