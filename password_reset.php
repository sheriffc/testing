<?php
session_start();
require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';
require_once 'classes/Email.php';

// Initialize database connection
try {
    Database::getInstance();
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

$auth = new Auth();
$error = '';
$success = '';
$page = isset($_GET['page']) ? $_GET['page'] : 'forgot_password';
$token = isset($_GET['token']) ? $_GET['token'] : '';

// If user is already logged in, redirect to index
if ($auth->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'request_password_reset') {
            $email = $_POST['email'] ?? '';

            if (empty($email)) {
                throw new Exception('Email is required');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Invalid email format');
            }

            // Request password reset
            $result = $auth->requestPasswordReset($email);

            if ($result) {
                $success = 'Password reset code has been sent to your email. Please check your inbox (and spam folder) for further instructions.';
                $page = 'forgot_password';
            } else {
                // For security, don't reveal if email exists or not
                $success = 'If this email is registered with us, you will receive a password reset link shortly. Please check your inbox.';
                $page = 'forgot_password';
            }

        } elseif ($action === 'reset_password') {
            $token = $_POST['token'] ?? '';
            $otp = $_POST['otp'] ?? '';
            $password = $_POST['password'] ?? '';
            $password_confirm = $_POST['password_confirm'] ?? '';

            // Validate inputs
            if (empty($token)) {
                throw new Exception('Invalid reset token');
            }

            if (empty($otp) || !preg_match('/^\d{6}$/', $otp)) {
                throw new Exception('Invalid or missing code');
            }

            if (empty($password)) {
                throw new Exception('Password is required');
            }

            if (strlen($password) < 8) {
                throw new Exception('Password must be at least 8 characters long');
            }

            if ($password !== $password_confirm) {
                throw new Exception('Passwords do not match');
            }

            // Reset password
            $resetResult = $auth->resetPasswordWithOTP($token, $otp, $password);

            if ($resetResult) {
                $success = 'Your password has been reset successfully. You can now login with your new password.';
                $page = 'success';
                header('refresh:5;url=login.php');
            } else {
                throw new Exception('Invalid code or token has expired. Please request a new password reset.');
            }

        }
    } catch (Exception $e) {
        $error = $e->getMessage();
        // Keep current page on error
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset - Mack Pharmacy Stock Inventory System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;500;700&family=Merriweather+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body class="reset-ui">
    <div class="reset-shell">
        <div class="reset-card">
        <?php
        if ($page === 'success') {
            // Success page - redirecting to login
            include 'pages/password_reset_success.php';
        } elseif ($page === 'reset_password' || !empty($token)) {
            // Reset password form with OTP - pass token from URL or form
            $_GET['token'] = $token;
            include 'pages/reset_password.php';
        } else {
            // Default - Forgot password form
            include 'pages/forgot_password.php';
        }
        ?>
        </div>
    </div>
</body>
</html>
