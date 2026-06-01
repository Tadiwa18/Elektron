<?php
session_start();
require_once 'database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    if (empty($email)) {
        $error = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Generate secure token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Delete any old tokens for this user
            $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user['id']]);

            // Store new token
            $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$user['id'], $token, $expires]);

            // Build reset link
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
            $host = $_SERVER['HTTP_HOST'];
            $path = dirname($_SERVER['PHP_SELF']);
            $resetLink = $protocol . "://" . $host . $path . "/reset_password.php?token=" . $token;

            // Email content
            $to = $email;
            $subject = "Elektron - Password Reset Request";

            $message = "Hi " . $user['full_name'] . ",\n\n";
            $message .= "You requested a password reset. Click the link below:\n\n";
            $message .= $resetLink . "\n\n";
            $message .= "This link expires in 1 hour.\n\n";
            $message .= "If you didn't request this, please ignore this email.\n";
            $message .= "Elektron Team";

            $headers = "From: noreply@elektron.co.za\r\n";
            $headers .= "Reply-To: noreply@elektron.co.za\r\n";

            mail($to, $subject, $message, $headers);
        }

        // Same message whether email exists or not (prevents email enumeration)
        $success = "If this email is registered, a reset link has been sent. Check your inbox and spam folder.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Elektron</title>
    <link rel="stylesheet" href="auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="../Images/logo.png">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-logo">
                <img src="../Images/logo.png" alt="Elektron Logo" class="logo"> 
                <span class="logo-text">Elektron</span>
            </div>

            <h1 class="auth-title">Reset Password</h1>
            <p class="auth-subtitle">Enter your email and we'll send you a reset link</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form">
                <div class="input-group">
                    <input type="email" name="email" id="email" placeholder=" " required>
                    <label for="email">Email address</label>
                </div>

                <button type="submit" class="btn btn-primary">Send Reset Link</button>
            </form>

            <p class="auth-footer">
                Remember your password? <a href="login.php">Sign in</a>
            </p>
        </div>
    </div>
</body>
</html>
