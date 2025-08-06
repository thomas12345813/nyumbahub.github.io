<?php
session_start();
require 'db_connection.php';

// Check if user is landlord
if ($_SESSION['role'] !== 'landlord') {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

// Database connection
$host = 'localhost';
$db = 'hozi';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Form validation
        $required = ['title', 'description', 'location', 'price', 'type', 'bedrooms', 'bathrooms'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $error = "Please fill in all required fields";
                break;
            }
        }

        if (!$error) {
            // Insert property first to get the ID
            $stmt = $pdo->prepare("
                INSERT INTO properties 
                (landlord_id, title, description, location, price, bedrooms, bathrooms, type, status, created_at)
                VALUES 
                (:landlord_id, :title, :description, :location, :price, :bedrooms, :bathrooms, :type, 'available', NOW())
            ");

            $stmt->execute([
                ':landlord_id' => $_SESSION['user_id'],
                ':title' => $_POST['title'],
                ':description' => $_POST['description'],
                ':location' => $_POST['district'] . ', ' . $_POST['specific_location'],
                ':price' => $_POST['price'],
                ':bedrooms' => $_POST['bedrooms'],
                ':bathrooms' => $_POST['bathrooms'],
                ':type' => $_POST['type']
            ]);

            $propertyId = $pdo->lastInsertId();
            $image_path = '';

            // Handle file upload
            if (!empty($_FILES['images']['name'][0])) {
                $target_dir = "uploads/properties/";
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }

                foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                    $file_ext = pathinfo($_FILES['images']['name'][$key], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $file_ext;
                    $target_file = $target_dir . $filename;

                    if (move_uploaded_file($tmp_name, $target_file)) {
                        $is_primary = ($key === 0) ? 1 : 0;
                        $stmt = $pdo->prepare("INSERT INTO property_images (property_id, image_url, is_primary) VALUES (?, ?, ?)");
                        $stmt->execute([$propertyId, $target_file, $is_primary]);

                        // Set the first image as the main image path
                        if ($key === 0) {
                            $image_path = $target_file;
                            // Update property with main image path
                            $stmt = $pdo->prepare("UPDATE properties SET image_path = ? WHERE id = ?");
                            $stmt->execute([$image_path, $propertyId]);
                        }
                    }
                }
            }

            $success = "Property added successfully!";
        }
    }
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="../SHUSHI/PICS/Untitled-1.jpg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NyumbaHub</title>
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
        .form-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            background: var(--light);
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        textarea {
            min-height: 120px;
        }
        .btn {
            display: inline-block;
            padding: 12px 25px;
            background: var(--primary);
            color: var(--light);
            text-decoration: none;
            border-radius: 30px;
            font-size: 16px;
            font-weight: bold;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        .btn:hover {
            background: #e65c00;
        }
        .error {
            color: #e74c3c;
            margin-bottom: 20px;
        }
        .success {
            color: #2ecc71;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h1>Add New Property</h1>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="bedrooms">Bedrooms*</label>
                <input type="number" id="bedrooms" name="bedrooms" min="1" required>
            </div>
            <div class="form-group">
                <label for="bathrooms">Bathrooms*</label>
                <input type="number" id="bathrooms" name="bathrooms" min="1" required>
            </div>
            <div class="form-group">
                <label for="title">Property Title*</label>
                <input type="text" id="title" name="title" required>
            </div>
            <div class="form-group">
                <label for="description">Description*</label>
                <textarea id="description" name="description" required></textarea>
            </div>
            <div class="form-group">
                <label for="district">District*</label>
                <select id="district" name="district" required onchange="updateLocation()">
                    <option value="">Select District</option>
                    <option value="Ilala">Ilala</option>
                    <option value="Kinondoni">Kinondoni</option>
                    <option value="Temeke">Temeke</option>
                    <option value="Ubungo">Ubungo</option>
                    <option value="Kigamboni">Kigamboni</option>
                </select>
            </div>
            <div class="form-group">
                <label for="specific_location">Specific Location (Street/Ward)*</label>
                <input type="text" id="specific_location" name="specific_location" required>
            </div>
            <input type="hidden" id="location" name="location">
            <div class="form-group">
                <label for="price">Price (TZS)*</label>
                <input type="number" id="price" name="price" min="0" step="1000" required>
            </div>
            <div class="form-group">
                <label for="type">Property Type*</label>
                <select id="type" name="type" required>
                    <option value="">Select Type</option>
                    <option value="house">House</option>
                    <option value="apartment">Apartment</option>
                </select>
            </div>
            <div class="form-group">
                <label for="images">Property Images (Multiple)</label>
                <input type="file" id="images" name="images[]" accept="image/*" multiple>
            </div>
            <button type="submit" class="btn">Add Property</button>
            <a href="landlord_dashboard.php" class="btn" style="background: var(--dark); margin-left: 10px;">Cancel</a>
        </form>
    </div>

    <script>
        function updateLocation() {
            const district = document.getElementById('district').value;
            const specific = document.getElementById('specific_location').value;
            if (district && specific) {
                document.getElementById('location').value = district + ', ' + specific;
            }
        }
        // Update location when either field changes
        document.getElementById('specific_location').addEventListener('input', updateLocation);
    </script>
</body>
</html>