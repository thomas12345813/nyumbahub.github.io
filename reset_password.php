<?php
session_start();

// Check if token exists
if (!isset($_GET["token"]) && !isset($_POST["token"])) {
    header("Location: error.php?message=Token+not+provided");
    exit();
}

$token = isset($_GET["token"]) ? $_GET["token"] : $_POST["token"];
$token_hash = hash("sha256", $token);

try {
    require __DIR__ . "/db_connection.php";
    
    // Verify token and expiration
    $sql = "SELECT * FROM users WHERE reset_token_hash = :token_hash";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":token_hash", $token_hash, PDO::PARAM_STR);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        header("Location: ?error=invalid_token");
        exit();
    }

    if (strtotime($user["reset_token_expires_at"]) <= time()) {
        header("Location: login.php?error=expired_token");
        exit();
    }

    // Handle form submission
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $password = $_POST["password"];
        $password_confirmation = $_POST["password_confirmation"];
        
        if ($password !== $password_confirmation) {
            header("Location: reset_password.php?token=".$token."&error=Passwords+do+not+match");
            exit();
        }
        
        if (strlen($password) < 8) {
            header("Location: reset_password.php?token=".$token."&error=Password+must+be+at+least+8+characters");
            exit();
        }
        
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $updateSql = "UPDATE users 
                      SET password = :password_hash,
                          reset_token_hash = NULL,
                          reset_token_expires_at = NULL
                      WHERE id = :user_id";
        
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->bindParam(":password_hash", $password_hash, PDO::PARAM_STR);
        $updateStmt->bindParam(":user_id", $user["id"], PDO::PARAM_INT);
        
        if ($updateStmt->execute()) {
            header("Location: login.html?reset=success");
            exit();
        } else {
            header("Location: reset_password.php?token=".$token."&error=Failed+to+update+password");
            exit();
        }
    }

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    header("Location: login.html?error=database_error");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            color: #333;
        }
        
        .auth-container {
            background: #ffffff;
            border-radius: 8px;
            padding: 40px;
            width: 300px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        h1 {
            margin: 0 0 25px 0;
            font-size: 24px;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        
        label {
            display: block;
            color: #333;
            font-size: 14px;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        input[type="password"],
input[type="text"] {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 16px;
    background: #f9f9f9;
    color: #333;
    outline: none;
    transition: all 0.3s ease;
}

input[type="password"]:focus,
input[type="text"]:focus {
    border-color: #ff6600;
    box-shadow: 0 0 0 2px rgba(255, 102, 0, 0.2);
}
        
        button {
            width: 100%;
            padding: 12px;
            background-color: #ff6600;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        button:hover {
            background-color: #e55c00;
        }
        
        .error {
            color: #dc3545;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .success {
            color: #28a745;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .footer-links {
            margin-top: 20px;
            font-size: 14px;
        }
        
        .footer-links a {
            color: #ff6600;
            text-decoration: none;
        }
        
        .footer-links a:hover {
            text-decoration: underline;
        }

       
.password-toggle {
    position: relative;
}

.password-toggle input {
    padding-right: 0px;
    width: 100%;
}

.toggle-password {
    position: absolute;
    right: 15px;
    top: 50%;
   transform: translateY(-50%);
    cursor: pointer;
    color: #999;
    font-size: 18px;
    user-select: none;
}

.toggle-password:hover {
    color: #666;
}
    </style>
</head>
<body>
    <div class="auth-container">
        <h1>Reset Password</h1>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="error"><?= htmlspecialchars(urldecode($_GET['error'])) ?></div>
        <?php endif; ?>
        
        <form method="post" action="reset_password.php">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            
        <div class="form-group">
    <label for="password">New password</label>
    <div class="password-toggle">
        <input type="password" id="password" name="password" required minlength="8" placeholder="Enter new password">
        <span class="toggle-password" onclick="togglePassword('password')">🙈</span>
    </div>
</div>

<div class="form-group">
    <label for="password_confirmation">Repeat password</label>
    <div class="password-toggle">
        <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" placeholder="Confirm new password">
        <span class="toggle-password" onclick="togglePassword('password_confirmation')">🙈</span>
    </div>
</div>
            
            <button type="submit">Reset Password</button>
            
            <div class="footer-links">
                <a href="login.html">Back to Sign In</a>
            </div>
        </form>
    </div>

    <script>
        // Check for success/error messages in URL parameters
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const error = urlParams.get('error');
            
          
        });

   
    function togglePassword(fieldId) {
        const passwordField = document.getElementById(fieldId);
        const toggleIcon = passwordField.nextElementSibling;
        
        if (passwordField.type === "password") {
            passwordField.type = "text";
            toggleIcon.textContent = "👁️";
        } else {
            passwordField.type = "password";
            toggleIcon.textContent = "🙈";
        }
    }

    // Check for success/error messages in URL parameters
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const error = urlParams.get('error');
        
        if (error) {
            // Error messages are already displayed in PHP
        }
    });

    </script>
</body>
</html>