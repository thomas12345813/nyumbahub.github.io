<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = 'localhost';
    $db = 'hozi';
    $user = 'root';
    $pass = '';
    
    $conn = new mysqli($host, $user, $pass, $db);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Validate and sanitize inputs
    $first_name = $conn->real_escape_string(trim($_POST['first_name']));
$middle_name = $conn->real_escape_string(trim($_POST['middle_name'] ?? ''));
$last_name = $conn->real_escape_string(trim($_POST['last_name']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $phone = $conn->real_escape_string(trim($_POST['phone'] ?? ''));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $conn->real_escape_string($_POST['role']);
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: register.html?error=invalid_email");
        exit();
    }
    
    // Validate phone number 
if (!empty($phone)) {
    // Get country code from form
    $country_code = $conn->real_escape_string(trim($_POST['country_code'] ?? '+255'));
    
    // Remove any non-digit characters from phone number
    $phone_digits = preg_replace('/[^0-9]/', '', $phone);
    
    // Remove leading 0 if present (common in some countries)
    if (strlen($phone_digits) > 9 && $phone_digits[0] === '0') {
        $phone_digits = substr($phone_digits, 1);
    }
    
    // Validate phone number length (without country code)
    if (!preg_match('/^[0-9]{9,15}$/', $phone_digits)) {
        header("Location: register.html?error=invalid_phone");
        exit();
    }
    
    // Combine country code with phone number
    $full_phone = $country_code . $phone_digits;
} else {
    $full_phone = null;
}

// Then use $full_phone in your SQL insert
$sql = "INSERT INTO users (first_name, middle_name, last_name, email, password, role, phone) 
        VALUES ('$first_name', " . (!empty($middle_name) ? "'$middle_name'" : "NULL") . ", 
        '$last_name', '$email', '$hashed_password', '$role', " . (!empty($full_phone) ? "'$full_phone'" : "NULL") . ")";
    
    // Check password match
    if ($password !== $confirm_password) {
        header("Location: register.html?error=password_mismatch");
        exit();
    }
    
    // Validate password strength
    if (!isPasswordStrong($password)) {
        header("Location: register.html?error=weak_password");
        exit();
    }
    
    // Check if email already exists
    $check_sql = "SELECT * FROM users WHERE email = '$email'";
    $check_result = $conn->query($check_sql);
    
    if ($check_result->num_rows > 0) {
        header("Location: register.html?error=email_exists");
        exit();
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    
    // Insert new user with phone number
    $sql = "INSERT INTO users (first_name, middle_name, last_name, email, password, role, phone) 
        VALUES ('$first_name', " . (!empty($middle_name) ? "'$middle_name'" : "NULL") . ", 
        '$last_name', '$email', '$hashed_password', '$role', " . (!empty($phone) ? "'$phone'" : "NULL") . ")";
    
    if ($conn->query($sql)) {
        header("Location: login.html?registration=success");
        exit();
    } else {
        header("Location: register.html?error=registration_failed");
        exit();
    }
    
    $conn->close();
}

function isPasswordStrong($password) {
    // Check length (minimum 8 characters)
    if (strlen($password) < 8) {
        return false;
    }
    
    // Check for at least one uppercase letter
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    
    // Check for at least one lowercase letter
    if (!preg_match('/[a-z]/', $password)) {
        return false;
    }
    
    // Check for at least one number
    if (!preg_match('/[0-9]/', $password)) {
        return false;
    }
    
    // Check for at least one special character
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        return false;
    }
    
    return true;
}
?>