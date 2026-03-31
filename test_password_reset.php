<?php
/**
 * Password Reset System Test
 * Tests all components of the password reset flow
 */

require_once 'config.php';
require_once 'classes/Database.php';
require_once 'classes/Auth.php';
require_once 'classes/Email.php';

// Initialize database
try {
    Database::getInstance();
    echo "[✓] Database connection successful\n";
} catch (Exception $e) {
    echo "[✗] Database connection failed: " . $e->getMessage() . "\n";
    exit;
}

$db = Database::getInstance();
$auth = new Auth();

echo "\n========== PASSWORD RESET SYSTEM TEST ==========\n\n";

// Test 1: Check password_reset_tokens table exists
echo "Test 1: Checking password_reset_tokens table...\n";
try {
    $result = $db->fetchOne("SELECT COUNT(*) as count FROM password_reset_tokens");
    echo "[✓] password_reset_tokens table exists\n";
    echo "    Current tokens in database: " . $result['count'] . "\n";
} catch (Exception $e) {
    echo "[✗] password_reset_tokens table error: " . $e->getMessage() . "\n";
}

// Test 2: Check Auth methods exist
echo "\nTest 2: Checking Auth class methods...\n";
$authMethods = ['requestPasswordReset', 'resetPasswordWithOTP', 'validateResetToken', 'getResetTokenInfo'];
foreach ($authMethods as $method) {
    if (method_exists($auth, $method)) {
        echo "[✓] Auth::$method() exists\n";
    } else {
        echo "[✗] Auth::$method() missing\n";
    }
}

// Test 3: Check Email class methods
echo "\nTest 3: Checking Email class methods...\n";
$email = new Email();
if (method_exists($email, 'sendPasswordResetOTP')) {
    echo "[✓] Email::sendPasswordResetOTP() exists\n";
} else {
    echo "[✗] Email::sendPasswordResetOTP() missing\n";
}

// Test 4: Test OTP generation and token creation (without sending email)
echo "\nTest 4: Testing OTP generation and token creation...\n";
try {
    // Use admin user's email
    $user = $db->fetchOne("SELECT email FROM users WHERE username = 'admin' LIMIT 1");
    if (!$user) {
        echo "[✗] Admin user not found\n";
    } else {
        echo "[✓] Found admin user with email: " . $user['email'] . "\n";
        
        // Test requestPasswordReset (will try to send email)
        echo "    Requesting password reset for admin user...\n";
        $result = $auth->requestPasswordReset($user['email']);
        
        if ($result && isset($result['token'])) {
            echo "[✓] Password reset token created: " . substr($result['token'], 0, 16) . "...\n";
            $testToken = $result['token'];
            
            // Verify token in database
            $tokenRecord = $db->fetchOne(
                "SELECT * FROM password_reset_tokens WHERE token = ?",
                [$testToken]
            );
            
            if ($tokenRecord) {
                echo "[✓] Token stored in database\n";
                echo "    OTP: " . $tokenRecord['otp'] . " (6 digits)\n";
                echo "    Expires: " . $tokenRecord['expired_at'] . "\n";
                echo "    User ID: " . $tokenRecord['user_id'] . "\n";
            }
        } else {
            echo "[⚠] Password reset initiated but email may not have been sent\n";
        }
    }
} catch (Exception $e) {
    echo "[✗] Test failed: " . $e->getMessage() . "\n";
}

// Test 5: Test token validation
echo "\nTest 5: Testing token validation...\n";
try {
    $latestToken = $db->fetchOne(
        "SELECT token FROM password_reset_tokens WHERE used = 0 ORDER BY created_at DESC LIMIT 1"
    );
    
    if ($latestToken) {
        $isValid = $auth->validateResetToken($latestToken['token']);
        echo "[✓] Token validation: " . ($isValid ? "VALID" : "INVALID") . "\n";
        
        // Test token info
        $tokenInfo = $auth->getResetTokenInfo($latestToken['token']);
        if ($tokenInfo) {
            echo "[✓] Got token info - User ID: " . $tokenInfo['user_id'] . ", Email: " . $tokenInfo['email'] . "\n";
        }
    } else {
        echo "[⚠] No valid tokens found in database\n";
    }
} catch (Exception $e) {
    echo "[✗] Token validation test failed: " . $e->getMessage() . "\n";
}

// Test 6: Check frontend pages exist
echo "\nTest 6: Checking frontend pages...\n";
$pages = [
    'password_reset.php' => 'Root handler page',
    'pages/forgot_password.php' => 'Email submission form',
    'pages/reset_password.php' => 'OTP + password form',
    'pages/password_reset_success.php' => 'Success confirmation page'
];

foreach ($pages as $path => $description) {
    $fullPath = '/Applications/MAMP/htdocs/testing/' . $path;
    if (file_exists($fullPath)) {
        echo "[✓] $path exists ($description)\n";
    } else {
        echo "[✗] $path missing ($description)\n";
    }
}

// Test 7: Check login.php has forgot password link
echo "\nTest 7: Checking login.php integration...\n";
$loginContent = file_get_contents('/Applications/MAMP/htdocs/testing/login.php');
if (strpos($loginContent, 'password_reset.php') !== false && strpos($loginContent, 'Forgot Password') !== false) {
    echo "[✓] Login page has 'Forgot Password' link pointing to password_reset.php\n";
} else {
    echo "[✗] Login page missing 'Forgot Password' link\n";
}

// Test 8: Verify email class has token support
echo "\nTest 8: Checking Email class token support...\n";
$emailContent = file_get_contents('/Applications/MAMP/htdocs/testing/classes/Email.php');
if (strpos($emailContent, '$token') !== false && strpos($emailContent, 'password_reset.php') !== false) {
    echo "[✓] Email class includes token in reset link\n";
} else {
    echo "[✗] Email class missing token support\n";
}

echo "\n========== TEST COMPLETE ==========\n";
echo "\n📋 NEXT STEPS:\n";
echo "1. Access http://localhost:8888/testing/login.php\n";
echo "2. Click 'Forgot Password?' link\n";
echo "3. Enter your email address\n";
echo "4. Check email for OTP code and reset link\n";
echo "5. Click reset link or navigate to: password_reset.php?page=reset_password&token=...\n";
echo "6. Enter OTP + new password\n";
echo "7. Success page shows and redirects to login\n";
echo "8. Login with new password\n\n";
?>
