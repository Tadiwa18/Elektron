<?php
session_start();
require_once '../login/database.php';

// Get order ID from session or query
$orderId = intval($_SESSION['pending_order']['orderId'] ?? $_GET['m_payment_id'] ?? 0);

if ($orderId) {
    try {
        // RESTORE products to active so someone else can buy them
        $items = $pdo->prepare("SELECT product_id FROM order_items WHERE order_id = ?");
        $items->execute([$orderId]);
        
        foreach ($items->fetchAll() as $item) {
            $pdo->prepare("UPDATE products SET status = 'active' WHERE id = ?")
                ->execute([$item['product_id']]);
        }
        
        // Mark order as cancelled
        $pdo->prepare("
            UPDATE orders 
            SET payment_status = 'cancelled', 
                status = 'cancelled', 
                delivery_status = 'Cancelled',
                updated_at = NOW()
            WHERE id = ?
        ")->execute([$orderId]);
        
    } catch (PDOException $e) {
        error_log("Payment cancel error: " . $e->getMessage());
    }
}

// Clear session
unset($_SESSION['pending_order']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Cancelled - Elektron</title>
    <link rel="stylesheet" href="../Main/homeStyles.css">
    <style>
        .cancel-container {
            max-width: 500px;
            margin: 60px auto;
            text-align: center;
            padding: 0 24px;
        }
        .cancel-icon {
            width: 80px;
            height: 80px;
            background: #fee2e2;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            font-size: 40px;
        }
        .cancel-title {
            font-size: 24px;
            font-weight: 700;
            color: #dc2626;
            margin-bottom: 12px;
        }
        .cancel-message {
            color: #666;
            margin-bottom: 32px;
        }
        .btn-retry {
            display: inline-block;
            padding: 14px 32px;
            background: #2c5aa0;
            color: #fff;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            margin-right: 12px;
        }
        .btn-cart {
            display: inline-block;
            padding: 14px 32px;
            background: #f5f5f5;
            color: #333;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
        }
    </style>
<link rel="icon" type="image/png" href="../Images/logo.png">
</head>
<body>
    <div class="cancel-container">
        <div class="cancel-icon">✕</div>
        <h1 class="cancel-title">Payment Cancelled</h1>
        <p class="cancel-message">Your payment was not completed. The items have been returned to the marketplace.</p>
        <a href="checkout.php" class="btn-retry">Try Again</a>
        <a href="../Main/home.php" class="btn-cart">Browse Products</a>
    </div>
</body>
</html>
