<?php
session_start();
require_once '../login/database.php';

if (isset($_GET['remove'])) {
    $removeId = $_GET['remove'];
    unset($_SESSION['cart'][$removeId]);
    header("Location: cart.php");
    exit();
}

$cart = $_SESSION['cart'] ?? [];
$total = 0;
$removedItems = [];
$validCart = [];

// Check if any items were sold while in cart
foreach ($cart as $productId => $item) {
    $stmt = $pdo->prepare("SELECT status, title FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    
    if (!$product || $product['status'] !== 'active') {
        $removedItems[] = "'" . htmlspecialchars($product['title'] ?? $item['title']) . "' has been bought by someone else.";
        unset($_SESSION['cart'][$productId]);
        continue;
    }
    
    $validCart[$productId] = $item;
    $total += $item['price'];
}

$_SESSION['cart'] = $validCart;
$cart = $validCart;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Elektron</title>
    <link rel="stylesheet" href="../Main/homeStyles.css">
    <link rel="stylesheet" href="cartStyles.css">
<link rel="icon" type="image/png" href="../Images/logo.png">
</head>
<body>
    <nav class="navbar">
        <a href="../Main/home.php" class="logo-link">
            <img src="../Images/logo.png" alt="Elektron Logo">    
            <h1>Elektron</h1>
        </a>
        <div class="actions">
            <a href="../Main/home.php" class="nav-link">Continue Shopping</a>
        </div>
    </nav>

    <div class="cart-container">
        <h1>Shopping Cart</h1>
        
        <?php if (!empty($removedItems)): ?>
            <div class="alert-error" style="background: #fee2e2; color: #dc2626; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;">
                <?php foreach ($removedItems as $msg): ?>
                    <p style="margin: 0 0 4px 0;"><?php echo $msg; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($cart)): ?>
            <div class="empty-cart">
                <p>Your cart is empty</p>
                <a href="../Main/home.php" class="btn btn-primary">Browse Products</a>
            </div>
        <?php else: ?>
            <div class="cart-items">
                <?php foreach ($cart as $id => $item): ?>
                <div class="cart-item">
                    <img src="../<?php echo htmlspecialchars($item['image'] ?? 'Images/placeholder.jpg'); ?>" 
                         alt="<?php echo htmlspecialchars($item['title']); ?>">
                    
                    <div class="item-details">
                        <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                        <p class="item-seller">Seller: <?php echo htmlspecialchars($item['seller_name']); ?></p>
                        <p class="item-price">R <?php echo number_format($item['price'], 2); ?></p>
                    </div>
                    
                    <div class="item-actions">
                        <span class="single-item-badge">1 item</span>
                        <a href="?remove=<?php echo $id; ?>" 
                           class="remove-btn" 
                           onclick="return confirm('Remove this item from cart?')">
                           Remove
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="cart-summary">
                <div class="summary-row total">
                    <span>Total (<?php echo count($cart); ?> item<?php echo count($cart) > 1 ? 's' : ''; ?>)</span>
                    <span>R <?php echo number_format($total, 2); ?></span>
                </div>
                <a href="../Main/home.php" class="btn btn-outline">Continue Shopping</a>
                <a href="../payfast/checkout.php" class="btn btn-primary">Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
