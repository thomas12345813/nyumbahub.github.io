<?php 
session_start();
if(isset($_POST["recover"])){
    include('db_connection.php');
    $email = $_POST["email"];

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!$user){
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    showNotification('Sorry, no account exists with that email', 'error');
                });
            </script>";
        } else if($user["status"] == 0){
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    showNotification('Account must be verified first', 'error');
                    setTimeout(() => { window.location.replace('index.php'); }, 3000);
                });
            </script>";
        } else {
            $token = bin2hex(random_bytes(50));
            $token_hash = hash("sha256", $token);
            $expires_at = date('Y-m-d H:i:s', time() + 300); // 5 minutes from now
            
            $updateStmt = $pdo->prepare("UPDATE users SET 
                            reset_token_hash = :token_hash,
                            reset_token_expires_at = :expires_at
                            WHERE email = :email");
            $updateStmt->execute([
                'token_hash' => $token_hash,
                'expires_at' => $expires_at,
                'email' => $email
            ]);

            require 'Mail/phpmailer/src/Exception.php';
            require 'Mail/phpmailer/src/PHPMailer.php';
            require 'Mail/phpmailer/src/SMTP.php';
            
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'kisang303@gmail.com';
                $mail->Password = 'oftx qwlw bcjp dlmb';
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom('kisang303@gmail.com', 'NyumbaHub');
                $mail->addAddress($email);
                $reset_link = "http://localhost/hozi/reset_password.php?token=$token";
                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Request';
                $mail->Body = "<p>Please click the following link to reset your password:</p>
                              <p><a href='$reset_link'>Reset Password</a></p>
                              <p>If you didn't request this, please ignore this email.</p>";

                if($mail->send()) {
                    echo "<script>
                        document.addEventListener('DOMContentLoaded', function() {
                            showNotification('Password reset link sent to your email', 'success');
                            document.getElementById('email_address').value = '';
                        });
                    </script>";
                } else {
                    throw new Exception('Mailer Error: ' . $mail->ErrorInfo);
                }
            } catch (Exception $e) {
                error_log("Email sending failed: " . $e->getMessage());
                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        showNotification('Failed to send reset email', 'error');
                    });
                </script>";
            }
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                showNotification('An error occurred. Please try again', 'error');
            });
        </script>";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="forgot_password.css">
</head>
<body>
    <!-- Notification element -->
    <div id="notification" class="notification"></div>

    <div class="login-container">
        <div class="login-header">
            <!-- Padlock with key SVG icon inside a circle -->
            <div style="text-align:center; margin-bottom: 10px;">
                <div class="padlock-circle">
                    <svg width="40" height="40" viewBox="0 0 48 48" fill="none">
                        <rect x="10" y="20" width="28" height="18" rx="4" fill="#ff6600"/>
                        <rect x="18" y="12" width="12" height="12" rx="6" fill="#fff" stroke="#ff6600" stroke-width="2"/>
                        <circle cx="24" cy="29" r="3" fill="#fff" stroke="#ff6600" stroke-width="2"/>
                        <rect x="23" y="32" width="2" height="4" rx="1" fill="#ff6600"/>
                        <path d="M30 34l4 4" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                        <circle cx="34.5" cy="38.5" r="1.5" fill="#fff" stroke="#ff6600" stroke-width="2"/>
                    </svg>
                </div>
            </div>
            <p>Have trouble in logging in?</p>
        </div>
        
        <form action="#" method="POST" name="recover_psw">
            <div class="form-group">
                <label for="email_address">Email Address</label>
                <input type="email" id="email_address" class="form-control" name="email" required autofocus>
            </div>

            <button type="submit" class="btn" name="recover">Reset Password</button>
            
            <div class="footer-links">
                <p>Remember your password? <a href="login.html">Sign In</a></p>
            </div>
        </form>
    </div>

    <script>
        // Function to show notification
        function showNotification(message, type) {
            const notification = document.getElementById('notification');
            notification.textContent = message;
            notification.className = 'notification ' + type;
            notification.style.display = 'block';
            
            // Reset animation
            notification.style.animation = 'none';
            void notification.offsetWidth;
            notification.style.animation = 'slideIn 0.5s, fadeOut 0.5s 2.5s forwards';
            
            setTimeout(() => {
                notification.style.display = 'none';
            }, 3000);
        }
    </script>
</body>
</html>