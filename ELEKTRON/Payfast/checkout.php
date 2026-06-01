<?php
session_start();
require_once '../login/database.php';
require_once 'payfastConfig.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php?redirect=payfast/checkout.php");
    exit();
}

if (empty($_SESSION['cart'])) {
    header("Location: ../Products/cart.php?error=empty");
    exit();
}

$userId = $_SESSION['user_id'];
$cart = $_SESSION['cart'];

$stmt = $pdo->prepare("SELECT full_name, email, phone, city FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$subtotal = 0;
$itemsDescription = [];
$orderItems = [];

foreach ($cart as $productId => $item) {
    $subtotal += $item['price'] * ($item['quantity'] ?? 1);
    $itemsDescription[] = $item['title'] . ' (x' . ($item['quantity'] ?? 1) . ')';
    
    $stmt = $pdo->prepare("SELECT user_id, status, title FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    
    $orderItems[] = [
        'productId' => $productId,
        'sellerId' => $product['user_id'] ?? null,
        'quantity' => $item['quantity'] ?? 1,
        'price' => $item['price'],
        'title' => $product['title'] ?? $item['title']
    ];
}

$total = $subtotal;
$itemsDescription = implode(', ', $itemsDescription);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deliveryMethod = $_POST['delivery_method'] ?? 'collection';
    $shippingAddress = trim($_POST['shipping_address'] ?? '');
    
    if ($deliveryMethod === 'delivery' && empty($shippingAddress)) {
        $error = "Please enter a delivery address.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Re-validate: check if any item was sold while in cart
            foreach ($orderItems as $item) {
                $stmt = $pdo->prepare("SELECT status, title FROM products WHERE id = ? FOR UPDATE");
                $stmt->execute([$item['productId']]);
                $product = $stmt->fetch();
                
                if (!$product || $product['status'] !== 'active') {
                    throw new Exception("Sorry, '" . ($product['title'] ?? $item['title']) . "' has been bought by someone else.");
                }
            }
            
            // Create order
            $stmt = $pdo->prepare("
                INSERT INTO orders (buyer_id, total_price, delivery_method, shipping_address, 
                                  status, payment_status, created_at)
                VALUES (?, ?, ?, ?, 'pending', 'pending', NOW())
            ");
            $stmt->execute([
                $userId,
                $total,
                $deliveryMethod,
                $deliveryMethod === 'collection' ? 'Elektron Facility, 123 Main St, Johannesburg' : $shippingAddress
            ]);
            
            $orderId = $pdo->lastInsertId();
            
            // Insert order items
            foreach ($orderItems as $item) {
                $stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, seller_id, quantity, price)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $orderId,
                    $item['productId'],
                    $item['sellerId'],
                    $item['quantity'],
                    $item['price']
                ]);
            }
            
            // MARK PRODUCTS AS SOLD — prevents anyone else from buying
            foreach ($orderItems as $item) {
                $pdo->prepare("UPDATE products SET status = 'sold' WHERE id = ?")
                    ->execute([$item['productId']]);
            }
            
            $pdo->commit();
            
            // Store order info in session for PayFast handlers
            $_SESSION['pending_order'] = [
                'orderId' => $orderId,
                'items' => $orderItems,
                'deliveryMethod' => $deliveryMethod,
                'shippingAddress' => $deliveryMethod === 'collection' ? 'Elektron Facility' : $shippingAddress
            ];
            
            // Generate PayFast URL
            $nameParts = explode(' ', $user['full_name'], 2);
            $orderData = [
                'orderId' => $orderId,
                'buyerFirstName' => $nameParts[0] ?? 'Customer',
                'buyerLastName' => $nameParts[1] ?? '',
                'buyerEmail' => $user['email'],
                'amount' => $total,
                'itemName' => 'Elektron Order #' . $orderId,
                'itemDescription' => substr($itemsDescription, 0, 255),
                'deliveryMethod' => $deliveryMethod,
                'shippingAddress' => $deliveryMethod === 'collection' ? 'Elektron Facility' : $shippingAddress
            ];
            
            $payFastUrl = generatePayFastUrl($orderData);
            header("Location: " . $payFastUrl);
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

$nameParts = explode(' ', $user['full_name'] ?? '', 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Elektron</title>
    <link rel="stylesheet" href="../Main/homeStyles.css">
    <style>
        .checkout-container { max-width: 800px; margin: 40px auto; padding: 0 24px; }
        .checkout-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
        .order-summary { background: #f8f9fa; border-radius: 16px; padding: 24px; }
        .order-summary h2 { font-size: 20px; margin-bottom: 20px; }
        .cart-item { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid #eee; }
        .cart-item img { width: 60px; height: 60px; border-radius: 8px; object-fit: cover; }
        .cart-item-info { flex: 1; }
        .cart-item-title { font-weight: 600; font-size: 14px; }
        .cart-item-price { color: #2c5aa0; font-weight: 700; }
        .total-row { display: flex; justify-content: space-between; padding: 16px 0; font-size: 18px; font-weight: 700; border-top: 2px solid #2c5aa0; margin-top: 12px; }
        .checkout-form { display: flex; flex-direction: column; gap: 20px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group label { font-size: 14px; font-weight: 600; color: #555; }
        .form-group input, .form-group select, .form-group textarea { padding: 12px 16px; border: 2px solid #e8e8e8; border-radius: 10px; font-size: 14px; font-family: inherit; outline: none; transition: border-color 0.2s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: #2c5aa0; }
        .delivery-options { display: flex; flex-direction: column; gap: 12px; }
        .delivery-option { display: flex; align-items: center; gap: 12px; padding: 16px; border: 2px solid #e8e8e8; border-radius: 12px; cursor: pointer; transition: all 0.2s; }
        .delivery-option:hover, .delivery-option.active { border-color: #2c5aa0; background: #f0f7ff; }
        .delivery-option input { width: 20px; height: 20px; accent-color: #2c5aa0; }
        .delivery-option-info h4 { font-size: 15px; font-weight: 600; margin-bottom: 2px; }
        .delivery-option-info p { font-size: 13px; color: #888; }
        .address-field { display: none; }
        .address-field.visible { display: flex; }
        .btn-checkout { padding: 16px; background: #2c5aa0; color: #fff; border: none; border-radius: 12px; font-size: 16px; font-weight: 700; cursor: pointer; transition: all 0.3s; }
        .btn-checkout:hover { background: #1e3d6e; transform: translateY(-2px); }
        .alert-error { background: #fee2e2; color: #dc2626; padding: 12px 16px; border-radius: 8px; font-size: 14px; margin-bottom: 20px; }
        @media (max-width: 768px) { .checkout-grid { grid-template-columns: 1fr; } }
    </style>
<link rel="icon" type="image/png" href="../Images/logo.png">
</head>
<body>
    <div class="checkout-container">
        <h1 style="font-size: 28px; margin-bottom: 24px;">Checkout</h1>
        
        <?php if ($error): ?>
            <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="checkout-grid">
            <div class="order-summary">
                <h2>Order Summary</h2>
                <?php foreach ($cart as $item): ?>
                <div class="cart-item">
                    <img src="../<?php echo htmlspecialchars($item['image'] ?? 'Images/placeholder.png'); ?>" alt="">
                    <div class="cart-item-info">
                        <div class="cart-item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                        <div class="cart-item-price">R <?php echo number_format($item['price'], 2); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="total-row">
                    <span>Total</span>
                    <span>R <?php echo number_format($total, 2); ?></span>
                </div>
            </div>
            
            <form method="POST" class="checkout-form">
                <h2 style="font-size: 20px;">Delivery Details</h2>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" readonly>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" readonly>
                </div>
                <div class="form-group">
                    <label>Delivery Method</label>
                    <div class="delivery-options">
                        <label class="delivery-option active" onclick="selectDelivery('collection')">
                            <input type="radio" name="delivery_method" value="collection" checked onchange="toggleAddress()">
                            <div class="delivery-option-info">
                                <h4><img src="../Images/package.jpg" alt="Total" width="24" height="24" style="vertical-align:middle;margin-right:6px;">Collect at Elektron Facility</h4>
                                <p>3 Osborne Lane, Bedfordview</p>
                            </div>
                        </label>
                        <label class="delivery-option" onclick="selectDelivery('delivery')">
                            <input type="radio" name="delivery_method" value="delivery" onchange="toggleAddress()">
                            <div class="delivery-option-info">
                                <h4><img src="../Images/delivery.jpg" alt="Total" width="24" height="24" style="vertical-align:middle;margin-right:6px;">Deliver to My Address</h4>
                                <p>We'll deliver to your door</p>
                            </div>
                        </label>
                    </div>
                </div>
                <div class="form-group address-field" id="addressField">
                    <label>Delivery Address</label>
                    <textarea name="shipping_address" rows="3" placeholder="Enter your full address..."></textarea>
                </div>
                <button type="submit" class="btn-checkout">
                    Pay R <?php echo number_format($total, 2); ?> with PayFast
                </button>
            </form>
        </div>
    </div>
    
    <script>
        function selectDelivery(method) {
            document.querySelectorAll('.delivery-option').forEach(opt => opt.classList.remove('active'));
            event.currentTarget.classList.add('active');
        }
        function toggleAddress() {
            const isDelivery = document.querySelector('input[name="delivery_method"]:checked').value === 'delivery';
            document.getElementById('addressField').classList.toggle('visible', isDelivery);
        }
    </script>
</body>
</html>
