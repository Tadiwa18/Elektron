<?php
session_start();
require_once '../login/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

// Fetch user's products
$stmt = $pdo->prepare("
    SELECT p.*, u.profile_complete as seller_verified 
    FROM products p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.user_id = ? 
    ORDER BY p.created_at DESC
");
$stmt->execute([$userId]);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Listings - Elektron</title>
    <link rel="stylesheet" href="listingsStyles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="../Images/logo.png">
</head>
<body>
    <nav class="navbar">
        <a href="../Main/home.php" class="logo-link">
            <img src="../Images/logo.png" alt="Elektron Logo">    
            <h1>Elektron</h1>
        </a>
        <div class="nav-actions">
            <a href="../Main/home.php" class="nav-link">Home</a>
            <a href="Sell.php" class="nav-link btn-small">+ Sell Item</a>
            <a href="../login/login.php" class="nav-link logout">Logout</a>
        </div>
    </nav>

    <div class="listings-container">
        <div class="listings-header">
            <h1>My Listings</h1>
            <p>Manage your products on the marketplace</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($products)): ?>
            <div class="empty-state">
                <p>You haven't listed any products yet.</p>
                <a href="Sell.php" class="btn btn-primary">Start Selling</a>
            </div>
        <?php else: ?>
            <div class="listings-grid">
                <?php foreach ($products as $product): 
                    $badgeClass = match($product['condition_status']) {
                        'New' => 'condition-new',
                        'Like New' => 'condition-likenew',
                        'Good' => 'condition-good',
                        'Fair' => 'condition-fair',
                        default => 'condition-poor'
                    };
                    
                    $statusClass = match($product['status']) {
                        'active' => 'status-active',
                        'sold' => 'status-sold',
                        'deleted' => 'status-deleted',
                        default => 'status-active'
                    };
                    
                    $isSold = $product['status'] === 'sold';
                    $isDeleted = $product['status'] === 'deleted';
                    $cardClass = $isSold ? 'sold' : ($isDeleted ? 'deleted' : '');
                ?>
                <div class="listing-card <?php echo $cardClass; ?>">
                    <div class="listing-image">
                        <?php if (!empty($product['image'])): ?>
                            <img src="../<?php echo htmlspecialchars($product['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['title']); ?>">
                        <?php else: ?>
                            <div class="no-image">No Image</div>
                        <?php endif; ?>
                        
                        <span class="condition-badge <?php echo $badgeClass; ?>">
                            <?php echo htmlspecialchars($product['condition_status']); ?>
                        </span>
                        
                        <?php if ($isSold): ?>
                            <div class="sold-overlay">SOLD</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="listing-info">
                        <h3 class="listing-title"><?php echo htmlspecialchars($product['title']); ?></h3>
                        <p class="listing-price">R <?php echo number_format($product['price'], 2); ?></p>
                        <p class="listing-location"><?php echo htmlspecialchars($product['location'] ?? 'South Africa'); ?></p>
                        
                        <div class="status-row">
                            <span class="status-badge <?php echo $statusClass; ?>">
                                <?php echo ucfirst($product['status']); ?>
                            </span>
                        </div>
                        
                        <div class="listing-actions">
                            <?php if (!$isSold && !$isDeleted): ?>
                                <form action="manage-listings.php" method="POST" class="action-form" onsubmit="return confirm('Mark this item as sold?');">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="hidden" name="action" value="sold">
                                    <button type="submit" class="btn-sold">
                                     Mark as Sold
                                    </button>
                                </form>
                                
                                <form action="manage-listings.php" method="POST" class="action-form" onsubmit="return confirm('Delete this listing?');">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn-delete">
                                     Delete
                                    </button>
                                </form>
                                
                            <?php elseif ($isSold): ?>
                                <form action="manage-listings.php" method="POST" class="action-form" onsubmit="return confirm('Reactivate this listing?');">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="hidden" name="action" value="reactivate">
                                    <button type="submit" class="btn-reactivate">
                                     Reactivate
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div> 
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
