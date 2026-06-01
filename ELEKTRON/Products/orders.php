<?php
session_start();
require_once '../login/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php?redirect=Products/orders.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Handle refund submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_refund'])) {
    $orderId = intval($_POST['refund_order_id']);
    $productId = intval($_POST['refund_product_id']);
    $reason = trim($_POST['refund_reason']);
    
    if (!empty($reason)) {
        $check = $pdo->prepare("SELECT id FROM refunds WHERE order_id = ? AND product_id = ? AND buyer_id = ?");
        $check->execute([$orderId, $productId, $userId]);
        
        if (!$check->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO refunds (order_id, product_id, buyer_id, reason, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$orderId, $productId, $userId, $reason]);
            $_SESSION['refund_success'] = "Refund request submitted successfully.";
        } else {
            $_SESSION['refund_error'] = "You have already requested a refund for this item.";
        }
    } else {
        $_SESSION['refund_error'] = "Please provide a reason for the refund.";
    }
    
    header("Location: orders.php");
    exit();
}

$refundSuccess = $_SESSION['refund_success'] ?? null;
$refundError = $_SESSION['refund_error'] ?? null;
unset($_SESSION['refund_success'], $_SESSION['refund_error']);

// Fetch user's orders with product details
$orders = $pdo->prepare("
    SELECT o.*, 
           oi.product_id,
           oi.quantity,
           oi.price as item_price,
           p.title as product_title,
           p.image as product_image,
           seller.full_name as seller_name
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    JOIN users seller ON oi.seller_id = seller.id
    WHERE o.buyer_id = ?
    ORDER BY o.created_at DESC
");
$orders->execute([$userId]);
$orders = $orders->fetchAll();

// Group orders by order_id
$groupedOrders = [];
foreach ($orders as $order) {
    $orderId = $order['id'];
    if (!isset($groupedOrders[$orderId])) {
        $groupedOrders[$orderId] = [
            'info' => $order,
            'items' => []
        ];
    }
    $groupedOrders[$orderId]['items'][] = $order;
}

// Fetch all refunds for this user
$refundStmt = $pdo->prepare("SELECT order_id, product_id, status, reason FROM refunds WHERE buyer_id = ?");
$refundStmt->execute([$userId]);
$userRefunds = [];
foreach ($refundStmt->fetchAll() as $r) {
    $userRefunds[$r['order_id'] . '_' . $r['product_id']] = $r;
}

// Status colors
$statusColors = [
    'Being collected from seller' => '#f39c12',
    'In transit to facility for processing and packaging' => '#3498db',
    'On route to client' => '#9b59b6',
    'Delivered' => '#27ae60',
    'Cancelled' => '#e74c3c'
];

$statusIconImages = [
    'Being collected from seller' => 'package.jpg',
    'In transit to facility for processing and packaging' => 'facility.jpg',
    'On route to client' => 'delivery.jpg',
    'Delivered' => 'delivered.jpg',
    'Cancelled' => 'x-circle.png'
];

$progressStepImages = [
    'package.jpg',
    'facility.jpg',
    'delivery.jpg',
    'delivered.jpg'
];

// Refund status colors
$refundStatusColors = [
    'pending' => '#f39c12',
    'approved' => '#27ae60',
    'rejected' => '#e74c3c'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Elektron</title>
    <link rel="stylesheet" href="../Main/homeStyles.css">
    <link rel="stylesheet" href="orderStyles.css">
    <style>
        .refund-section {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed #e0e0e0;
        }
        
        .refund-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            background: #fff3e0;
            color: #e65100;
            border: 1px solid #ffcc80;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
            border: none;
            font-family: inherit;
        }
        
        .refund-btn:hover {
            background: #ffe0b2;
            transform: scale(1.02);
        }
        
        .refund-form {
            display: none;
            margin-top: 10px;
            padding: 12px;
            background: #fafafa;
            border-radius: 10px;
            animation: slideDown 0.2s ease-out;
        }
        
        .refund-form.visible {
            display: block;
        }
        
        .refund-form textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 13px;
            font-family: inherit;
            resize: vertical;
            min-height: 60px;
            margin-bottom: 8px;
        }
        
        .refund-form textarea:focus {
            outline: none;
            border-color: #2c5aa0;
        }
        
        .refund-submit {
            padding: 8px 16px;
            background: #e74c3c;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .refund-submit:hover {
            background: #c0392b;
        }
        
        .refund-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }
        
        .refund-status-badge.pending {
            background: #fff3e0;
            color: #e65100;
        }
        
        .refund-status-badge.approved {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .refund-status-badge.rejected {
            background: #ffebee;
            color: #c62828;
        }
        
        .refund-reason-text {
            font-size: 12px;
            color: #888;
            margin-top: 4px;
            font-style: italic;
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-success {
            background: #dcfce7;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }
        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
    </style>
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
            <a href="orders.php" class="nav-link active">Orders</a>
            <a href="../Main/account.php" class="nav-link">My Account</a>
            <div class="icon-btn cart">
                <a href="cart.php">
                    <img src="../Images/shopping-cart.png" alt="Cart">
                </a>
            </div>
        </div>
    </nav>

    <div class="orders-container">
        <h1>My Orders</h1>
        
        <?php if ($refundSuccess): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($refundSuccess); ?></div>
        <?php endif; ?>
        <?php if ($refundError): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($refundError); ?></div>
        <?php endif; ?>
        
        <?php if (empty($groupedOrders)): ?>
            <div class="empty-orders">
                <p>You haven't placed any orders yet.</p>
                <a href="../Main/home.php" class="btn-shop">Start Shopping</a>
            </div>
        <?php else: ?>
            <?php foreach ($groupedOrders as $orderId => $orderData): 
                $order = $orderData['info'];
                $items = $orderData['items'];
                $status = $order['delivery_status'];
                $statusColor = $statusColors[$status] ?? '#888';
                $statusIconImg = $statusIconImages[$status] ?? 'box.png';
                $date = date('M d, Y', strtotime($order['created_at']));
                
                $allSteps = [
                    'Being collected from seller',
                    'In transit to facility for processing and packaging',
                    'On route to client',
                    'Delivered'
                ];
                
                $currentStepIndex = array_search($status, $allSteps);
                if ($currentStepIndex === false) $currentStepIndex = -1;
            ?>
            <div class="order-card">
                <div class="order-header">
                    <div>
                        <div class="order-id">Order #<?php echo $orderId; ?></div>
                        <div class="order-date">Placed on <?php echo $date; ?></div>
                    </div>
                    <span class="order-status" style="background: <?php echo $statusColor; ?>20; color: <?php echo $statusColor; ?>; border: 1px solid <?php echo $statusColor; ?>40;">
                        <img src="../Images/<?php echo $statusIconImg; ?>" alt="" class="status-icon-img" onerror="this.style.display='none'">
                        <?php echo $status; ?>
                    </span>
                </div>
                
                <?php if ($status !== 'Cancelled'): ?>
                <div class="progress-bar">
                    <?php foreach ($allSteps as $index => $step): 
                        $isCompleted = $index <= $currentStepIndex;
                        $isActive = $index === $currentStepIndex;
                        $stepImg = $progressStepImages[$index] ?? 'package.jpg';
                    ?>
                    <div class="progress-step <?php echo $isCompleted ? 'completed' : ''; ?> <?php echo $isActive ? 'active' : ''; ?>">
                        <div class="step-icon">
                            <img src="../Images/<?php echo $stepImg; ?>" alt="<?php echo $step; ?>" class="step-icon-img" onerror="this.style.display='none'">
                        </div>
                        <span class="step-label"><?php echo $step; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <div class="order-items">
                    <?php foreach ($items as $item): 
                        $refundKey = $orderId . '_' . $item['product_id'];
                        $hasRefund = isset($userRefunds[$refundKey]);
                        $refundData = $userRefunds[$refundKey] ?? null;
                    ?>
                    <div class="order-item">
                        <img src="../<?php echo htmlspecialchars($item['product_image'] ?? 'Images/placeholder.png'); ?>" 
                             alt="<?php echo htmlspecialchars($item['product_title']); ?>"
                             onerror="this.src='../Images/placeholder.png'">
                        <div class="order-item-details">
                            <div class="order-item-title"><?php echo htmlspecialchars($item['product_title']); ?></div>
                            <div class="order-item-meta">
                                Seller: <?php echo htmlspecialchars($item['seller_name']); ?> • 
                                Qty: <?php echo $item['quantity']; ?>
                            </div>
                            
                            <div class="refund-section">
                                <?php if ($hasRefund): ?>
                                    <span class="refund-status-badge <?php echo $refundData['status']; ?>">
                                        Refund <?php echo ucfirst($refundData['status']); ?>
                                    </span>
                                    <div class="refund-reason-text">"<?php echo htmlspecialchars($refundData['reason']); ?>"</div>
                                <?php elseif ($status !== 'Cancelled'): ?>
                                    <button class="refund-btn" onclick="toggleRefundForm(<?php echo $orderId; ?>, <?php echo $item['product_id']; ?>)">
                                        Request Refund
                                    </button>
                                    <form method="POST" class="refund-form" id="refund-form-<?php echo $orderId; ?>-<?php echo $item['product_id']; ?>">
                                        <input type="hidden" name="refund_order_id" value="<?php echo $orderId; ?>">
                                        <input type="hidden" name="refund_product_id" value="<?php echo $item['product_id']; ?>">
                                        <input type="hidden" name="submit_refund" value="1">
                                        <textarea name="refund_reason" placeholder="Why do you want a refund? (e.g. item damaged, wrong description, etc.)" required></textarea>
                                        <button type="submit" class="refund-submit">Submit Refund Request</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="order-item-price">R <?php echo number_format($item['item_price'] * $item['quantity'], 2); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="order-footer">
                    <div class="order-delivery">
                        <?php if ($order['delivery_method'] === 'collection'): ?>
                            <img src="../Images/location.png" alt="" class="delivery-icon" onerror="this.style.display='none'">
                            Collect at Elektron Facility
                        <?php else: ?>
                            <img src="../Images/truck.png" alt="" class="delivery-icon" onerror="this.style.display='none'">
                            Deliver to: <?php echo htmlspecialchars($order['shipping_address']); ?>
                        <?php endif; ?>
                    </div>
                    <div class="order-total">Total: R <?php echo number_format($order['total_price'], 2); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        function toggleRefundForm(orderId, productId) {
            const formId = 'refund-form-' + orderId + '-' + productId;
            const form = document.getElementById(formId);
            form.classList.toggle('visible');
        }
    </script>
</body>
</html>
