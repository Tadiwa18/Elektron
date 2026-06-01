<?php
session_start();
require_once '../login/database.php';
require_once 'payfastConfig.php';

// PayFast returns these parameters
$pfData = $_GET;

// Basic validation (full ITN verification happens in paymentNotify.php)
$orderId = intval($pfData['m_payment_id'] ?? ($_SESSION['pending_order']['orderId'] ?? 0));
$paymentStatus = $pfData['payment_status'] ?? 'COMPLETE';

if (!$orderId) {
    header("Location: ../Products/cart.php?error=invalid");
    exit();
}

try {
    // Update order status to paid
    $stmt = $pdo->prepare("
        UPDATE orders 
        SET payment_status = 'paid', 
            status = 'processing',
            delivery_status = 'Being collected from seller',
            updated_at = NOW()
        WHERE id = ? AND buyer_id = ?
    ");
    $stmt->execute([$orderId, $_SESSION['user_id'] ?? 0]);
    
    // Get order details for confirmation
    $stmt = $pdo->prepare("
        SELECT o.*, u.full_name as buyer_name, u.email as buyer_email
        FROM orders o
        JOIN users u ON o.buyer_id = u.id
        WHERE o.id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    
    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.title as product_title, p.image as product_image
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$orderId]);
    $orderItems = $stmt->fetchAll();
    
    // Clear cart and pending order
    unset($_SESSION['cart'], $_SESSION['pending_order']);
    
} catch (PDOException $e) {
    error_log("Payment success error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - Elektron</title>
    <link rel="stylesheet" href="../Main/homeStyles.css">
    <style>
        .success-container {
            max-width: 600px;
            margin: 60px auto;
            text-align: center;
            padding: 0 24px;
        }
        .success-icon {
            width: 80px;
            height: 80px;
            background: #dcfce7;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            font-size: 40px;
        }
        .success-title {
            font-size: 28px;
            font-weight: 700;
            color: #16a34a;
            margin-bottom: 12px;
        }
        .success-message {
            color: #666;
            font-size: 16px;
            margin-bottom: 32px;
        }
        .order-details {
            background: #f8f9fa;
            border-radius: 16px;
            padding: 24px;
            text-align: left;
            margin-bottom: 24px;
        }
        .order-details h3 {
            font-size: 18px;
            margin-bottom: 16px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .detail-row:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 18px;
            color: #2c5aa0;
        }
        .btn-home {
            display: inline-block;
            padding: 14px 32px;
            background: #2c5aa0;
            color: #fff;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-home:hover {
            background: #1e3d6e;
            transform: translateY(-2px);
        }
    </style>
<link rel="icon" type="image/png" href="../Images/logo.png">
</head>
<body>
    <div class="success-container">
        <div class="success-icon">✓</div>
        <h1 class="success-title">Payment Successful!</h1>
        <p class="success-message">Thank you for your order. We've received your payment and will process your order shortly.</p>
        
        <?php if ($order): ?>
        <div class="order-details">
            <h3>Order #<?php echo $order['id']; ?></h3>
            <div class="detail-row">
                <span>Status</span>
                <span style="color: #16a34a; font-weight: 600;"><?php echo ucfirst($order['status']); ?></span>
            </div>
            <div class="detail-row">
                <span>Delivery Method</span>
                <span><?php echo $order['delivery_method'] === 'collection' ? 'Facility Collection' : 'Home Delivery'; ?></span>
            </div>
            <div class="detail-row">
                <span>Delivery Status</span>
                <span><?php echo $order['delivery_status']; ?></span>
            </div>
            <div class="detail-row">
                <span>Total Paid</span>
                <span>R <?php echo number_format($order['total_price'], 2); ?></span>
            </div>
        </div>
        <?php endif; ?>
        
        <a href="../Main/home.php" class="btn-home">Continue Shopping</a>
    </div>
</body>
</html>
