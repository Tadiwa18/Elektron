<?php
session_start();

require_once '../login/database.php';
$stmt = $pdo->query("
    SELECT p.*, u.full_name as seller_name, u.profile_complete as seller_verified
    FROM products p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.status = 'active' 
    ORDER BY p.created_at DESC 
    LIMIT 8
");
$dbProducts = $stmt->fetchAll();

$fallbackProducts = [
    ['id' => 1, 'title' => 'iPhone 12', 'price' => 7800, 'condition_status' => 'Good', 'seller_name' => 'John', 'location' => 'Sandton', 'image' => '../Images/phone.jpg'],
    ['id' => 2, 'title' => 'Dell Precision 7520', 'price' => 5300, 'condition_status' => 'Like New', 'seller_name' => 'Zee', 'location' => 'Midrand', 'image' => '../Images/laptop.jpg'],
    ['id' => 3, 'title' => 'Hisense Smart TV', 'price' => 9100, 'condition_status' => 'Fair', 'seller_name' => 'Steve', 'location' => 'Johannesburg', 'image' => '../Images/tv.jpg'],
    ['id' => 4, 'title' => 'T500 Smartwatch', 'price' => 400, 'condition_status' => 'New', 'seller_name' => 'Jakes', 'location' => 'Sandton', 'image' => '../Images/watch.jpg']
];

$products = !empty($dbProducts) ? $dbProducts : $fallbackProducts;
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elektron</title>
    <link rel="stylesheet" href="../Main/homeStyles.css?v=<?php echo time(); ?>">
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
                <input type="text" name="q" placeholder="Search for electronics..." value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>">
                <button type="submit" class="search-btn">
                    <img src="../Images/searchArrow.png" alt="Search"> 
                </button>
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
    
    <section class="hero">
        <div class="hero-container">
            <div class="hero-content">
                <h1>Buy & Sell Electronics Easily on Elektron</h1>
                <p>Join the marketplace to buy and sell your electronics hassle-free.</p>
                <div class="hero-btns">
                    <?php if ($isLoggedIn): ?>
                        <a href="../Products/Sell.php" class="btn btn-primary">Start Selling</a>
                    <?php else: ?>
                        <a href="../login/login.php?redirect=<?php echo urlencode('../Products/Sell.php'); ?>" class="btn btn-primary">Start Selling</a>
                    <?php endif; ?>
                    <a href="#products" class="btn btn-secondary">Browse Products</a>
                </div>
            </div>

            <div class="hero-image">
                <img src="../Images/heroSection.jpg" alt="Electronic devices on a desk">
            </div>
        </div>
    </section>   
    
    <section class="products" id="products">
        <h2>Featured Electronics</h2>

        <div class="product-grid">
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
                    $urlPath = '../' . $product['image'];
                    if (file_exists($serverPath)) {
                        $imagePath = $urlPath;
                    }
                }
            ?>
            <a href="../Products/product.php?id=<?php echo (int)($product['id'] ?? 0); ?>" class="product-card-link">
                <div class="product-card">
                    <div class="product-image">
                        <img src="<?php echo htmlspecialchars($imagePath); ?>" 
                             alt="<?php echo htmlspecialchars($product['title']); ?>">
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
        </div>
    </section>

    <nav class="bottom-nav">
        <a href="home.php" class="bottom-nav-link active">
            <img src="../Images/logo.png" alt="Home">
            <span>Home</span>
        </a>
        <a href="../Products/orders.php" class="bottom-nav-link">
            <img src="../Images/package.jpg" alt="Explore">
            <span>Orders</span>
        </a>
        <a href="../Products/cart.php" class="bottom-nav-link">
            <img src="../Images/shopping-cart.png" alt="Cart">
            <span>Cart</span>
        </a>
        <?php if ($isLoggedIn): ?>
            <a href="../Main/account.php" class="bottom-nav-link">
                <img src="../Images/profile.png" alt="Account">
                <span>Account</span>
            </a>
        <?php else: ?>
            <a href="../login/login.php" class="bottom-nav-link">
                <img src="../Images/login.png" alt="Login">
                <span>Login</span>
            </a>
        <?php endif; ?>
    </nav>
<?php include_once __DIR__ . '/../Main/footer.php'; ?>
</body>
</html>
