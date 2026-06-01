<?php
session_start();
require_once '../login/database.php';

$isLoggedIn = isset($_SESSION['user_id']);

$productId = $_GET['id'] ?? null;

if (!$productId) {
    header("Location: ../Main/home.php");
    exit();
}

$stmt = $pdo->prepare("
    SELECT p.*, u.full_name as seller_name, u.profile_complete as seller_verified, 
           u.city as seller_city, u.phone as seller_phone, u.id as seller_id
    FROM products p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.id = ? AND p.status = 'active' 
");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: ../Main/home.php?error=Product not found");
    exit();
}

$inCart = false;
if (isset($_SESSION['cart']) && isset($_SESSION['cart'][$productId])) {
    $inCart = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login/login.php?redirect=product.php?id=" . $productId);
        exit();
    }
    
    if (isset($_SESSION['cart'][$productId])) {
        header("Location: product.php?id=" . $productId . "&already=1");
        exit();
    }
    
    $_SESSION['cart'][$productId] = [
        'id' => $productId,
        'title' => $product['title'],
        'price' => $product['price'],
        'image' => $product['image'],
        'quantity' => 1,
        'seller_name' => $product['seller_name']
    ];
    
    header("Location: product.php?id=" . $productId . "&added=1");
    exit();
}

$added = isset($_GET['added']) ? true : false;
$already = isset($_GET['already']) ? true : false;

$reportStatus = $_GET['report'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['title']); ?> - Elektron</title>
    <link rel="stylesheet" href="../Main/homeStyles.css">
    <link rel="stylesheet" href="productStyles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="../Images/logo.png">
</head>
<body>
    <nav class="navbar">
        <a href="../Main/home.php" class="logo-link">
            <img src="../Images/logo.png" alt="Elektron Logo">    
            <h1>Elektron</h1>
        </a>

        <div class="actions">
            <a href="../Main/home.php" class="nav-link">Home</a>
            
            <?php if ($isLoggedIn): ?>
                <a href="../Products/my-listings.php" class="nav-link">My Listings</a>
                <a href="../Main/account.php" class="nav-link">My Account</a>
                
                <div class="icon-btn cart">
                    <a href="cart.php">
                        <img src="../Images/shopping-cart.png" alt="Cart">
                        <?php if (!empty($_SESSION['cart'])): ?>
                            <span class="cart-count"><?php echo count($_SESSION['cart']); ?></span>
                        <?php endif; ?>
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

    <div class="product-detail-container">
        <div class="product-detail-grid">
            
            <div class="product-gallery">
                <div class="main-image">
                    <?php if (!empty($product['image'])): ?>
                        <img src="../<?php echo htmlspecialchars($product['image']); ?>" 
                             alt="<?php echo htmlspecialchars($product['title']); ?>">
                    <?php else: ?>
                        <div class="no-image-large">No Image Available</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="product-info-section">
                <div class="product-header">
                    <span class="condition-badge-large <?php echo 'condition-' . strtolower(str_replace(' ', '', $product['condition_status'])); ?>">
                        <?php echo htmlspecialchars($product['condition_status']); ?>
                    </span>
                    <h1 class="product-title-large"><?php echo htmlspecialchars($product['title']); ?></h1>
                    <p class="product-price-large">R <?php echo number_format($product['price'], 2); ?></p>
                </div>

                <?php if ($added): ?>
                    <div class="alert alert-success">Added to cart successfully!</div>
                <?php endif; ?>
                <?php if ($already): ?>
                    <div class="alert alert-info">This item is already in your cart.</div>
                <?php endif; ?>
                
                <?php if ($reportStatus): ?>
                    <?php switch ($reportStatus):
                        case 'success': ?>
                            <div class="alert alert-success">Thank you. Your report has been submitted for review.</div>
                        <?php break; ?>
                        <?php case 'error': ?>
                            <div class="alert alert-error">There was an error submitting your report. Please try again.</div>
                        <?php break; ?>
                        <?php case 'self': ?>
                            <div class="alert alert-error">You cannot report your own product.</div>
                        <?php break; ?>
                        <?php case 'duplicate': ?>
                            <div class="alert alert-info">You have already reported this product. It is under review.</div>
                        <?php break; ?>
                    <?php endswitch; ?>
                <?php endif; ?>

                <div class="product-description">
                    <h3>Description</h3>
                    <p><?php echo nl2br(htmlspecialchars($product['description'] ?? 'No description available.')); ?></p>
                </div>

                <div class="product-meta">
                    <div class="meta-item">
                        <span class="meta-label">Location</span>
                        <span class="meta-value"> <?php echo htmlspecialchars($product['location'] ?? 'South Africa'); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Posted</span>
                        <span class="meta-value"><?php echo date('M j, Y', strtotime($product['created_at'])); ?></span>
                    </div>
                </div>

                <div class="seller-card">
                    <div class="seller-avatar-large">
                        <?php echo strtoupper(substr($product['seller_name'], 0, 1)); ?>
                    </div>
                    <div class="seller-details">
                        <h4>
                            <?php echo htmlspecialchars($product['seller_name']); ?>
                            <?php if ($product['seller_verified']): ?>
                                <span class="verified-badge-inline" title="Verified Seller">
                                    <img src="../Images/verified.png" alt="Verified">
                                </span>
                            <?php endif; ?>
                        </h4>
                        <p><?php echo htmlspecialchars($product['seller_city'] ?? 'South Africa'); ?></p>
                    </div>
                </div>

                <div class="report-section">
                    <button type="button" class="btn-report" onclick="toggleReportForm()">
                        Report Product
                    </button>
                    
                    <div id="reportForm" class="report-form" style="display: none;">
                        <form method="POST" action="report-product.php" onsubmit="return confirm('Submit this report?')">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <input type="hidden" name="seller_id" value="<?php echo $product['seller_id']; ?>">
                            
                            <h4>Why are you reporting this?</h4>
                            
                            <label class="report-reason">
                                <input type="radio" name="reason" value="fake" required>
                                <span>Fake or counterfeit item</span>
                            </label>
                            
                            <label class="report-reason">
                                <input type="radio" name="reason" value="scam">
                                <span>Potential scam or fraud</span>
                            </label>
                            
                            <label class="report-reason">
                                <input type="radio" name="reason" value="wrong_description">
                                <span>Wrong description or photos</span>
                            </label>
                            
                            <label class="report-reason">
                                <input type="radio" name="reason" value="prohibited">
                                <span>Prohibited item</span>
                            </label>
                            
                            <label class="report-reason">
                                <input type="radio" name="reason" value="other">
                                <span>Other reason</span>
                            </label>
                            
                            <textarea name="description" rows="3" placeholder="Tell us more (optional)"></textarea>
                            
                            <div class="report-actions">
                                <button type="submit" class="btn btn-danger btn-small">Submit Report</button>
                                <button type="button" class="btn btn-outline btn-small" onclick="toggleReportForm()">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="product-actions">
                    <?php if ($inCart): ?>
                        <a href="cart.php" class="btn btn-secondary btn-large">
                            <img src="../Images/cart.png" alt="Cart"> View in Cart
                        </a>
                    <?php else: ?>
                        <?php if ($isLoggedIn): ?>
                            <form method="POST" action="" style="display: contents;">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" name="add_to_cart" class="btn btn-primary btn-large">
                                    <img src="../Images/cart.png" alt="Cart"> Add to Cart
                                </button>
                            </form>
                        <?php else: ?>
                            <a href="../login/login.php?redirect=product.php?id=<?php echo (int)$productId; ?>" class="btn btn-primary btn-large">
                                <img src="../Images/cart.png" alt="Cart"> Login to Buy
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <a href="https://wa.me/<?php echo htmlspecialchars(preg_replace('/[^0-9]/', '', $product['seller_phone'] ?? '')); ?>" target="_blank" class="btn btn-outline btn-large">
                        <img src="../Images/contact.png" alt="Contact"> Contact Seller
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleReportForm() {
            const form = document.getElementById('reportForm');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
        }
    </script>
</body>
</html>
