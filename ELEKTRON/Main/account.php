<?php
session_start();
require_once '../login/database.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $province = trim($_POST['province']);
    $postalCode = trim($_POST['postal_code']);
    
    // Validation
    if (empty($fullName) || empty($email)) {
        $error = "Name and email are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        // Check if profile is complete (has phone, address, city)
        $isComplete = (!empty($phone) && !empty($address) && !empty($city)) ? 1 : 0;
        
        // Update user
        $stmt = $pdo->prepare("
            UPDATE users 
            SET full_name = ?, email = ?, phone = ?, address = ?, city = ?, province = ?, postal_code = ?, profile_complete = ?
            WHERE id = ?
        ");
        $stmt->execute([$fullName, $email, $phone, $address, $city, $province, $postalCode, $isComplete, $userId]);
        
        // Update session
        $_SESSION['user_name'] = $fullName;
        
        $success = "Profile updated successfully!";
        
        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - Elektron</title>
    <link rel="stylesheet" href="../Main/homeStyles.css">
    <link rel="stylesheet" href="../Main/accountStyles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="../Images/logo.png">
</head>
<body>
    <nav class="navbar">
        <a href="home.php" class="logo-link">
            <img src="../Images/logo.png" alt="Elektron Logo">    
            <h1>Elektron</h1>
        </a>


        <div class="actions">
            <?php if (!empty($_SESSION['is_admin'])): ?>
                <div class="icon-btn settings">
                    <a href="../admin/dashboard.php" title="Admin Panel">
                        <img src="../Images/user-setting.png" alt="Settings">
                    </a>
                </div>
            <?php endif; ?>
            <a href="home.php" class="nav-link active">Home</a>
            <a href="../Products/my-listings.php" class="nav-link">My Listings</a>
            <div class="icon-btn cart">
                <a href="../Products/cart.php"><img src="../Images/shopping-cart.png" alt="Cart"></a>
            </div>
            <a href="../login/logout.php" class="icon-btn logout">
                <img src="../Images/logout.png" alt="Logout">
            </a>
        </div>
    </nav>

    <div class="account-container">
        <div class="account-header">
            <div class="profile-badge">
                <div class="profile-avatar"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                <div class="profile-status">
                    <?php if ($user['profile_complete']): ?>
                        <span class="verified-badge">
                               <img src="../Images/verified.png" alt="Verified">Verified
                            </span>
                    <?php else: ?>
                        <span class="incomplete-badge">
                            <img src="../Images/crisis.png" alt="Warning">Complete Verification
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="profile-title">
                <h1><?php echo htmlspecialchars($user['full_name']); ?></h1>
                <p><?php echo htmlspecialchars($user['email']); ?></p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="account-form">
            <div class="form-section">
                <h3>Personal Information</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+27 82 123 4567">
                </div>
            </div>

            <div class="form-section">
                <h3>Address Information</h3>
                <div class="form-group">
                    <label for="address">Street Address</label>
                    <textarea id="address" name="address" rows="3" placeholder="3 Osborne Lane, Bedforview"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                </div>
                <div class="form-row three-col">
                    <div class="form-group">
                        <label for="city">City</label>
                        <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>" placeholder="Johannesburg">
                    </div>
                    <div class="form-group">
                        <label for="province">Province</label>
                        <input type="text" id="province" name="province" value="<?php echo htmlspecialchars($user['province'] ?? ''); ?>" placeholder="Gauteng">
                    </div>
                    <div class="form-group">
                        <label for="postal_code">Postal Code</label>
                        <input type="text" id="postal_code" name="postal_code" value="<?php echo htmlspecialchars($user['postal_code'] ?? ''); ?>" placeholder="2000">
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-large">Save Changes</button>
                <a href="home.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</body>
</html>
