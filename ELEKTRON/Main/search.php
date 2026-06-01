<?php
session_start();
require_once '../login/database.php';

$isLoggedIn = isset($_SESSION['user_id']);

$search = trim($_GET['q'] ?? '');
$products = [];

if (!empty($search)) {
    $stmt = $pdo->prepare("
        SELECT p.*, u.full_name as seller_name, u.profile_complete as seller_verified
        FROM products p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.status = 'active' 
        AND (
            p.title LIKE ? 
            OR p.description LIKE ? 
            OR p.category LIKE ? 
            OR p.location LIKE ?
            OR u.full_name LIKE ?
        )
        ORDER BY p.created_at DESC
    ");
    $like = "%{$search}%";
    $stmt->execute([$like, $like, $like, $like, $like]);
    $products = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - Elektron</title>
    <link rel="stylesheet" href="../Main/homeStyles.css">
<link rel="icon" type="image/png" href="../Images/logo.png">
</head>
<body>
    <nav class="navbar">
        <a href="home.php" class="logo-link">
            <img src="../Images/logo.png" alt="Elektron Logo">    
            <h1>Elektron</h1>
        </a>

        <div class="search-container">
            <form action="search.php" method="GET" style="display: flex; align-items: center; width: 100%; gap: 8px;">
                <img src="../Images/search-interface-symbol.png" alt="Search">
                <input type="text" name="q" placeholder="Search for electronics..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="search-btn">Search</button>
            </form>
        </div>

        <div class="actions">
            <?php if ($isLoggedIn): ?>
                <?php if (!empty($_SESSION['is_admin'])): ?>
                    <div class="icon-btn settings">
                        <a href="../admin/dashboard.php" title="Admin Panel">
                            <img src="../Images/user-setting.png" alt="Settings">
                        </a>
                    </div>
                <?php endif; ?>

                <a href="../Products/orders.php" class="nav-link">Orders</a>
                <a href="../Main/account.php" class="nav-link">My Account</a>

                <div class="icon-btn cart">
                    <a href="../Products/cart.php">
                        <img src="../Images/shopping-cart.png" alt="Cart">
                    </a>
                </div>

                <a href="../login/logout.php" class="icon-btn logout" title="Logout">
                    <img src="../Images/logout.png" alt="Logout">
                </a>

            <?php else: ?>
                <a href="../login/login.php" class="nav-link login-register">
                    <img src="../Images/login.png" alt="Login">
                    <span>Login / Register</span>
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="search-results">
        <h1>Search Results</h1>
        <p><?php echo empty($search) ? 'Enter a search term' : 'Found ' . count($products) . ' results for "' . htmlspecialchars($search) . '"'; ?></p>

        <div class="product-grid">
            <?php if (empty($products)): ?>
                <div class="no-products">No products found. <a href="home.php">Browse all products</a></div>
            <?php else: ?>
                <?php foreach ($products as $product): 
                    $badgeClass = match($product['condition_status']) {
                        'New' => 'condition-new',
                        'Like New' => 'condition-likenew',
                        'Good' => 'condition-good',
                        'Fair' => 'condition-fair',
                        default => 'condition-poor'
                    };
                    
                    $imagePath = '../Images/placeholder.jpg';
                    if (!empty($product['image'])) {
                        $serverPath = __DIR__ . '/../' . $product['image'];
                        if (file_exists($serverPath)) {
                            $imagePath = '../' . $product['image'];
                        }
                    }
                ?>
                <a href="../Products/product.php?id=<?php echo (int)($product['id'] ?? 0); ?>" class="product-card-link">
                    <div class="product-card">
                        <div class="product-image">
                            <img src="<?php echo htmlspecialchars($imagePath); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>">
                            <span class="condition-badge <?php echo $badgeClass; ?>">
                                <?php echo htmlspecialchars(strtoupper($product['condition_status'])); ?>
                            </span>
                        </div>
                        <h3><?php echo htmlspecialchars($product['title']); ?></h3>
                        <p class="price">R <?php echo number_format($product['price'], 2); ?></p>
                        <div class="seller-info">
                            <span class="seller-name"><?php echo htmlspecialchars($product['seller_name']); ?></span>
                            <?php if (!empty($product['seller_verified'])): ?>
                                <span class="verified" title="Verified Seller">
                                    <img src="../Images/verified.png" alt="Verified">
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="location">
                            <img src="../Images/location.png" alt="Location" class="location-icon">
                            <span class="location-text">
                                <?php echo htmlspecialchars($product['location'] ?? 'South Africa'); ?>
                            </span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
