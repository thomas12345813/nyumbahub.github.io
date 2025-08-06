<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.html");
    exit();
}

// Check if session has expired
if (isset($_SESSION['expire']) && $_SESSION['expire'] < time()) {
    session_unset();
    session_destroy();
    header("Location: login.html?error=session_expired");
    exit();
}

// Update session expiration time on activity
$_SESSION['expire'] = time() + 3600;
?>