<?php
session_start();
require_once '../login/database.php';

if (empty($_SESSION['is_admin'])) {
    header("Location: ../home.php");
    exit();
}

// Handle admin toggle via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_admin'], $_POST['user_id'])) {
    $userId = intval($_POST['user_id']);
    $newStatus = intval($_POST['toggle_admin']);
    
    if ($userId === $_SESSION['user_id'] && $newStatus === 0) {
        $_SESSION['admin_error'] = "Cannot remove your own admin access";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET is_admin = ? WHERE id = ?");
        if ($stmt->execute([$newStatus, $userId])) {
            $action = $newStatus ? 'made admin' : 'removed as admin';
            $_SESSION['admin_success'] = "User successfully {$action}";
        }
    }
    header("Location: dashboard.php?page=users");
    exit();
}

// Handle report actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_action'], $_POST['report_id'])) {
    $reportId = intval($_POST['report_id']);
    $action = $_POST['report_action'];
    $success = '';
    
    try {
        switch ($action) {
            case 'approve':
                $stmt = $pdo->prepare("UPDATE product_reports SET status = 'resolved', resolved_at = NOW(), resolved_by = ? WHERE id = ?");
                $stmt->execute([$_SESSION['user_id'], $reportId]);
                $success = "Product approved. Report resolved.";
                break;
                
            case 'ban':
                $stmt = $pdo->prepare("UPDATE product_reports SET status = 'resolved', resolved_at = NOW(), resolved_by = ? WHERE id = ?");
                $stmt->execute([$_SESSION['user_id'], $reportId]);
                
                $stmt = $pdo->prepare("UPDATE products SET status = 'banned' WHERE id = (SELECT product_id FROM product_reports WHERE id = ?)");
                $stmt->execute([$reportId]);
                $success = "Product banned and report resolved.";
                break;
                
            case 'review':
                $stmt = $pdo->prepare("UPDATE product_reports SET status = 'reviewing' WHERE id = ?");
                $stmt->execute([$reportId]);
                $success = "Report marked for review.";
                break;
                
            case 'dismiss':
                $stmt = $pdo->prepare("UPDATE product_reports SET status = 'dismissed', resolved_at = NOW(), resolved_by = ? WHERE id = ?");
                $stmt->execute([$_SESSION['user_id'], $reportId]);
                $success = "Report dismissed.";
                break;
        }
        
        $_SESSION['report_success'] = $success;
    } catch (PDOException $e) {
        $_SESSION['report_error'] = "Database error: " . $e->getMessage();
    }
    
    header("Location: dashboard.php?page=reports");
    exit();
}

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'], $_POST['order_id'], $_POST['new_status'])) {
    $orderId = intval($_POST['order_id']);
    $newStatus = $_POST['new_status'];
    $allowedStatuses = [
        'Being collected from seller',
        'In transit to facility for processing and packaging',
        'On route to client',
        'Delivered',
        'Cancelled'
    ];
    
    if (in_array($newStatus, $allowedStatuses)) {
        $stmt = $pdo->prepare("UPDATE orders SET delivery_status = ? WHERE id = ?");
        if ($stmt->execute([$newStatus, $orderId])) {
            $_SESSION['order_success'] = "Order #$orderId status updated to: " . $newStatus;
        } else {
            $_SESSION['order_error'] = "Failed to update order status";
        }
    } else {
        $_SESSION['order_error'] = "Invalid status selected";
    }
    header("Location: dashboard.php?page=orders");
    exit();
}

// ============================================
// NEW: Handle refund actions
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['refund_action'], $_POST['refund_id'])) {
    $refundId = intval($_POST['refund_id']);
    $action = $_POST['refund_action'];
    $success = '';
    
    try {
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE refunds SET status = 'approved', resolved_at = NOW(), resolved_by = ? WHERE id = ?");
            $stmt->execute([$_SESSION['user_id'], $refundId]);
            $success = "Refund approved.";
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("UPDATE refunds SET status = 'rejected', resolved_at = NOW(), resolved_by = ? WHERE id = ?");
            $stmt->execute([$_SESSION['user_id'], $refundId]);
            $success = "Refund rejected.";
        }
        
        $_SESSION['refund_success'] = $success;
    } catch (PDOException $e) {
        $_SESSION['refund_error'] = "Database error: " . $e->getMessage();
    }
    
    header("Location: dashboard.php?page=refunds");
    exit();
}

// ============================================
// NEW: Handle user soft delete
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'], $_POST['user_id'])) {
    $userId = intval($_POST['user_id']);
    
    if ($userId === $_SESSION['user_id']) {
        $_SESSION['admin_error'] = "You cannot delete your own account.";
    } else {
        $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ? AND (status != 'deleted' OR status IS NULL)");
        $stmt->execute([$userId]);
        $targetUser = $stmt->fetch();
        
        if ($targetUser && $targetUser['is_admin'] == 1) {
            $adminCount = $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 1 AND (status != 'deleted' OR status IS NULL)")->fetchColumn();
            if ($adminCount <= 1) {
                $_SESSION['admin_error'] = "Cannot delete the last remaining admin.";
            } else {
                $stmt = $pdo->prepare("UPDATE users SET status = 'deleted' WHERE id = ?");
                $stmt->execute([$userId]);
                $_SESSION['admin_success'] = "User has been deleted successfully.";
            }
        } else {
            $stmt = $pdo->prepare("UPDATE users SET status = 'deleted' WHERE id = ?");
            $stmt->execute([$userId]);
            $_SESSION['admin_success'] = "User has been deleted successfully.";
        }
    }
    header("Location: dashboard.php?page=users");
    exit();
}

$currentPage = $_GET['page'] ?? 'dashboard';

// Retrieve session messages
$adminSuccess = $_SESSION['admin_success'] ?? null;
$adminError = $_SESSION['admin_error'] ?? null;
$reportSuccess = $_SESSION['report_success'] ?? null;
$reportError = $_SESSION['report_error'] ?? null;
$orderSuccess = $_SESSION['order_success'] ?? null;
$orderError = $_SESSION['order_error'] ?? null;
$refundSuccess = $_SESSION['refund_success'] ?? null;
$refundError = $_SESSION['refund_error'] ?? null;
unset($_SESSION['admin_success'], $_SESSION['admin_error'], $_SESSION['report_success'], $_SESSION['report_error'], 
      $_SESSION['order_success'], $_SESSION['order_error'], $_SESSION['refund_success'], $_SESSION['refund_error']);

// Fetch users (excluding soft-deleted)
$users = $pdo->query("SELECT id, full_name, email, is_admin, created_at, status FROM users WHERE status != 'deleted' OR status IS NULL ORDER BY created_at DESC")->fetchAll();
$totalUsers = count($users);
$adminUsers = count(array_filter($users, fn($u) => $u['is_admin'] == 1));
$regularUsers = $totalUsers - $adminUsers;

// Fetch reports with product and reporter info
$reports = $pdo->query("
    SELECT r.*, 
           p.title as product_title, p.image as product_image, p.status as product_status,
           reporter.full_name as reporter_name,
           seller.full_name as seller_name
    FROM product_reports r
    JOIN products p ON r.product_id = p.id
    JOIN users reporter ON r.reporter_id = reporter.id
    JOIN users seller ON r.seller_id = seller.id
    ORDER BY r.created_at DESC
")->fetchAll();

$pendingReports = array_filter($reports, fn($r) => $r['status'] === 'pending');
$reviewingReports = array_filter($reports, fn($r) => $r['status'] === 'reviewing');
$resolvedReports = array_filter($reports, fn($r) => $r['status'] === 'resolved' || $r['status'] === 'dismissed');

// Fetch recent pending reports for dashboard
$recentReports = array_slice($pendingReports, 0, 5);

// Fetch active products count
$activeProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();

// Fetch all orders for admin
$allOrders = $pdo->query("
    SELECT o.*, 
           oi.product_id,
           oi.quantity,
           oi.price as item_price,
           oi.seller_id,
           p.title as product_title,
           p.image as product_image,
           buyer.full_name as buyer_name,
           buyer.email as buyer_email,
           seller.full_name as seller_name
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    JOIN users buyer ON o.buyer_id = buyer.id
    JOIN users seller ON oi.seller_id = seller.id
    ORDER BY o.created_at DESC
")->fetchAll();

// Group orders by order_id
$groupedAdminOrders = [];
foreach ($allOrders as $order) {
    $orderId = $order['id'];
    if (!isset($groupedAdminOrders[$orderId])) {
        $groupedAdminOrders[$orderId] = [
            'info' => $order,
            'items' => []
        ];
    }
    $groupedAdminOrders[$orderId]['items'][] = $order;
}

$totalOrders = count($groupedAdminOrders);
$pendingOrders = count(array_filter($groupedAdminOrders, fn($o) => $o['info']['delivery_status'] === 'Being collected from seller'));
$inTransitOrders = count(array_filter($groupedAdminOrders, fn($o) => in_array($o['info']['delivery_status'], ['In transit to facility for processing and packaging', 'On route to client'])));
$deliveredOrders = count(array_filter($groupedAdminOrders, fn($o) => $o['info']['delivery_status'] === 'Delivered'));
$cancelledOrders = count(array_filter($groupedAdminOrders, fn($o) => $o['info']['delivery_status'] === 'Cancelled'));

// Fetch all refunds for admin
$refunds = $pdo->query("
    SELECT r.*, 
           p.title as product_title, p.image as product_image,
           buyer.full_name as buyer_name, buyer.email as buyer_email,
           o.total_price, o.delivery_status
    FROM refunds r
    JOIN products p ON r.product_id = p.id
    JOIN users buyer ON r.buyer_id = buyer.id
    JOIN orders o ON r.order_id = o.id
    ORDER BY r.created_at DESC
")->fetchAll();

$pendingRefunds = array_filter($refunds, fn($r) => $r['status'] === 'pending');
$approvedRefunds = array_filter($refunds, fn($r) => $r['status'] === 'approved');
$rejectedRefunds = array_filter($refunds, fn($r) => $r['status'] === 'rejected');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Elektron</title>
    <link rel="stylesheet" href="adminStyles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="../Images/logo.png">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="../Images/logo.png" alt="Elektron" class="sidebar-logo-img">
                <div class="sidebar-brand">
                    <h2>Elektron</h2>
                    <span>Admin Panel</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="?page=dashboard" class="nav-item <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">
                    <span class="nav-icon">
                        <img src="../Images/menu.png" alt="Menu" class="nav-icon-img">
                    </span>
                    <span>Dashboard</span>
                </a>
                <a href="?page=users" class="nav-item <?php echo $currentPage === 'users' ? 'active' : ''; ?>">
                    <span class="nav-icon">
                        <img src="../Images/group.png" alt="Users" class="nav-icon-img">
                    </span>
                    <span>Users</span>
                </a>
                
                <a href="?page=orders" class="nav-item <?php echo $currentPage === 'orders' ? 'active' : ''; ?>">
                    <span class="nav-icon">
                        <img src="../Images/box.png" alt="Orders" class="nav-icon-img">
                    </span>
                    <span>Orders</span>
                    <?php if ($pendingOrders > 0): ?>
                        <span class="nav-badge"><?php echo $pendingOrders; ?></span>
                    <?php endif; ?>
                </a>
                
                <a href="?page=refunds" class="nav-item <?php echo $currentPage === 'refunds' ? 'active' : ''; ?>">
                    <span class="nav-icon">
                        <img src="../Images/money-back.png" alt="Refunds" class="nav-icon-img">
                    </span>
                    <span>Refunds</span>
                    <?php if (count($pendingRefunds) > 0): ?>
                        <span class="nav-badge"><?php echo count($pendingRefunds); ?></span>
                    <?php endif; ?>
                </a>
                
                <a href="?page=reports" class="nav-item <?php echo $currentPage === 'reports' ? 'active' : ''; ?>">
                    <span class="nav-icon">
                        <img src="../Images/crisis.png" alt="Reports" class="nav-icon-img">
                    </span>
                    <span>Reports</span>
                    <?php if (count($pendingReports) > 0): ?>
                        <span class="nav-badge"><?php echo count($pendingReports); ?></span>
                    <?php endif; ?>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="admin-profile">
                    <div class="admin-avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
                    <div class="admin-info">
                        <p class="admin-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                        <p class="admin-role">Admin</p>
                    </div>
                </div>
                <a href="../login/logout.php" class="back-link">
                    <span>
                        <img src="../Images/logout.png" alt="Sign Out" class="back-icon" style="width: 16px; height: 16px;">
                    </span> Sign Out
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            
            <?php if ($reportSuccess): ?>
                <div class="alert alert-success" style="margin-bottom: 24px;"><?php echo htmlspecialchars($reportSuccess); ?></div>
            <?php endif; ?>
            <?php if ($reportError): ?>
                <div class="alert alert-error" style="margin-bottom: 24px;"><?php echo htmlspecialchars($reportError); ?></div>
            <?php endif; ?>
            <?php if ($refundSuccess): ?>
                <div class="alert alert-success" style="margin-bottom: 24px;"><?php echo htmlspecialchars($refundSuccess); ?></div>
            <?php endif; ?>
            <?php if ($refundError): ?>
                <div class="alert alert-error" style="margin-bottom: 24px;"><?php echo htmlspecialchars($refundError); ?></div>
            <?php endif; ?>

            <?php if ($currentPage === 'dashboard'): ?>
            <!-- Dashboard Page -->
            <div class="page active">
                <div class="content-header">
                    <h1>Dashboard</h1>
                    <p>Overview of your marketplace performance</p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #e3f2fd;">
                            <img src="../Images/group.png" alt="Users">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Total Users</p>
                            <h3 class="stat-value"><?php echo $totalUsers; ?></h3>
                            <p class="stat-change positive">Active now</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: #e8f5e9;">
                            <img src="../Images/box.png" alt="Products">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Active Products</p>
                            <h3 class="stat-value"><?php echo $activeProducts; ?></h3>
                            <p class="stat-change positive">Live listings</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: #fff3e0;">
                            <img src="../Images/crisis.png" alt="Reports">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Pending Reports</p>
                            <h3 class="stat-value"><?php echo count($pendingReports); ?></h3>
                            <p class="stat-change <?php echo count($pendingReports) > 0 ? 'negative' : 'neutral'; ?>">
                                <?php echo count($pendingReports) > 0 ? 'Needs attention' : 'All clear'; ?>
                            </p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: #f3e5f5;">
                            <img src="../Images/package.jpg" alt="Orders">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Total Orders</p>
                            <h3 class="stat-value"><?php echo $totalOrders; ?></h3>
                            <p class="stat-change neutral">All orders</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #ffebee;">
                            <img src="../Images/money-back.png" alt="Refunds">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Pending Refunds</p>
                            <h3 class="stat-value"><?php echo count($pendingRefunds); ?></h3>
                            <p class="stat-change <?php echo count($pendingRefunds) > 0 ? 'negative' : 'neutral'; ?>">
                                <?php echo count($pendingRefunds) > 0 ? 'Needs review' : 'All clear'; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flagged-section">
                    <div class="flagged-header">
                        <h2><img src="../Images/crisis.png" alt="Reports" class="header-icon"> Flagged Items</h2>
                        <a href="?page=reports" class="view-all">View All</a>
                    </div>
                    
                    <?php if (empty($recentReports)): ?>
                        <div class="empty-state">
                            <p>No pending reports. All clear!</p>
                        </div>
                    <?php else: ?>
                        <div class="flagged-list">
                            <?php foreach ($recentReports as $report): 
                                $reasonLabels = [
                                    'fake' => 'Fake/Counterfeit',
                                    'scam' => 'Scam/Fraud',
                                    'wrong_description' => 'Wrong Description',
                                    'prohibited' => 'Prohibited Item',
                                    'other' => 'Other'
                                ];
                                $reasonLabel = $reasonLabels[$report['reason']] ?? $report['reason'];
                            ?>
                            <div class="flagged-item">
                                <div onclick="openReviewModal(<?php echo $report['id']; ?>, '<?php echo htmlspecialchars(addslashes($report['product_title'])); ?>', '../<?php echo htmlspecialchars($report['product_image'] ?? 'Images/placeholder.png'); ?>', '<?php echo htmlspecialchars(addslashes($report['reporter_name'])); ?>', '<?php echo htmlspecialchars(addslashes($reasonLabel)); ?>', '<?php echo htmlspecialchars(addslashes($report['description'] ?? '')); ?>')" style="display: flex; align-items: center; gap: 12px; cursor: pointer; flex: 1;">
                                    <img src="../<?php echo htmlspecialchars($report['product_image'] ?? 'Images/placeholder.png'); ?>" 
                                         alt="Item" class="flagged-img"
                                         onerror="this.src='../Images/placeholder.png'">
                                    <div class="flagged-info">
                                        <span class="flagged-title"><?php echo htmlspecialchars($report['product_title']); ?></span>
                                        <span class="flagged-meta">
                                            Reported by <?php echo htmlspecialchars($report['reporter_name']); ?> • 
                                            <?php echo $reasonLabel; ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="flagged-actions">
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Approve this product?')">
                                        <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                        <input type="hidden" name="report_action" value="approve">
                                        <button type="submit" class="flagged-action approve">Approve</button>
                                    </form>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Ban this product?')">
                                        <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                        <input type="hidden" name="report_action" value="ban">
                                        <button type="submit" class="flagged-action ban">Ban</button>
                                    </form>
                                    <a href="?page=reports&highlight=<?php echo $report['id']; ?>" class="flagged-action review">Review</a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php elseif ($currentPage === 'users'): ?>
            <!-- Users Page -->
            <div class="page active">
                <div class="content-header">
                    <h1>Users</h1>
                    <p>Manage user accounts and admin access</p>
                </div>

                <?php if (!empty($adminSuccess)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($adminSuccess); ?></div>
                <?php endif; ?>
                <?php if (!empty($adminError)): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($adminError); ?></div>
                <?php endif; ?>

                <div class="users-controls">
                    <div class="search-box">
                        <input type="text" id="userSearch" placeholder="Search users..." onkeyup="filterUsers()">
                    </div>
                    <div class="filter-tabs">
                        <button class="tab active" onclick="filterByRole('all', this)">All</button>
                        <button class="tab" onclick="filterByRole('admin', this)">Admins</button>
                        <button class="tab" onclick="filterByRole('user', this)">Users</button>
                    </div>
                </div>

                <div class="users-table-container">
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <?php foreach ($users as $user): 
                                $isAdmin = $user['is_admin'] == 1;
                                $isSelf = $user['id'] == $_SESSION['user_id'];
                                $initial = strtoupper(substr($user['full_name'], 0, 1));
                                $date = date('M d, Y', strtotime($user['created_at']));
                            ?>
                            <tr data-role="<?php echo $isAdmin ? 'admin' : 'user'; ?>" data-name="<?php echo strtolower(htmlspecialchars($user['full_name'])); ?>" data-email="<?php echo strtolower(htmlspecialchars($user['email'])); ?>">
                                <td class="user-name">
                                    <div class="user-avatar-sm"><?php echo $initial; ?></div>
                                    <span><?php echo htmlspecialchars($user['full_name']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="badge <?php echo $isAdmin ? 'badge-admin' : 'badge-user'; ?>">
                                        <?php echo $isAdmin ? 'Admin' : 'User'; ?>
                                    </span>
                                </td>
                                <td><?php echo $date; ?></td>
                                <td>
                                    <?php if ($isSelf): ?>
                                        <span class="text-muted">You</span>
                                    <?php else: ?>
                                        <div style="display: flex; gap: 8px; align-items: center;">
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to <?php echo $isAdmin ? 'remove admin from' : 'make admin'; ?> <?php echo htmlspecialchars($user['full_name']); ?>?')">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="toggle_admin" value="<?php echo $isAdmin ? '0' : '1'; ?>">
                                                <button type="submit" class="btn-toggle <?php echo $isAdmin ? 'btn-danger' : 'btn-success'; ?>">
                                                    <?php echo $isAdmin ? 'Remove Admin' : 'Make Admin'; ?>
                                                </button>
                                            </form>
                                            
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('WARNING: This will soft-delete <?php echo htmlspecialchars($user['full_name']); ?>. Their data is preserved but they can no longer log in. Continue?')">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="delete_user" value="1">
                                                <button type="submit" class="btn-toggle btn-delete">Delete</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php elseif ($currentPage === 'reports'): ?>
            <!-- Reports Page -->
            <div class="page active">
                <div class="content-header">
                    <h1>Product Reports</h1>
                    <p>Review and manage reported products</p>
                </div>

                <div class="users-controls">
                    <div class="search-box">
                        <input type="text" id="reportSearch" placeholder="Search reports..." onkeyup="filterReports()">
                    </div>
                    <div class="filter-tabs">
                        <button class="tab active" onclick="filterByStatus('all', this)">All</button>
                        <button class="tab" onclick="filterByStatus('pending', this)">Pending</button>
                        <button class="tab" onclick="filterByStatus('reviewing', this)">Reviewing</button>
                        <button class="tab" onclick="filterByStatus('resolved', this)">Resolved</button>
                    </div>
                </div>

                <div class="users-table-container">
                    <table class="users-table reports-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Reason</th>
                                <th>Reported By</th>
                                <th>Seller</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="reportsTableBody">
                            <?php 
                            $reasonLabels = [
                                'fake' => 'Fake/Counterfeit',
                                'scam' => 'Scam/Fraud',
                                'wrong_description' => 'Wrong Description',
                                'prohibited' => 'Prohibited Item',
                                'other' => 'Other'
                            ];
                            $statusBadges = [
                                'pending' => 'badge-warning',
                                'reviewing' => 'badge-info',
                                'resolved' => 'badge-success',
                                'dismissed' => 'badge-muted'
                            ];
                            
                            foreach ($reports as $report): 
                                $reasonLabel = $reasonLabels[$report['reason']] ?? $report['reason'];
                                $statusBadge = $statusBadges[$report['status']] ?? 'badge-user';
                                $date = date('M d, Y', strtotime($report['created_at']));
                                $isHighlighted = isset($_GET['highlight']) && $_GET['highlight'] == $report['id'];
                            ?>
                            <tr data-status="<?php echo $report['status']; ?>" 
                                data-product="<?php echo strtolower(htmlspecialchars($report['product_title'])); ?>"
                                class="<?php echo $isHighlighted ? 'highlighted-row' : ''; ?>">
                                <td class="user-name">
                                    <div onclick="openReviewModal(<?php echo $report['id']; ?>, '<?php echo htmlspecialchars(addslashes($report['product_title'])); ?>', '../<?php echo htmlspecialchars($report['product_image'] ?? 'Images/placeholder.png'); ?>', '<?php echo htmlspecialchars(addslashes($report['reporter_name'])); ?>', '<?php echo htmlspecialchars(addslashes($reasonLabel)); ?>', '<?php echo htmlspecialchars(addslashes($report['description'] ?? '')); ?>')" style="display: flex; align-items: center; gap: 12px; cursor: pointer;">
                                        <img src="../<?php echo htmlspecialchars($report['product_image'] ?? 'Images/placeholder.png'); ?>" 
                                             alt="" class="product-thumb"
                                             onerror="this.src='../Images/placeholder.png'">
                                        <div>
                                            <span class="product-title"><?php echo htmlspecialchars($report['product_title']); ?></span>
                                            <?php if (!empty($report['description'])): ?>
                                                <span class="report-desc"><?php echo htmlspecialchars(substr($report['description'], 0, 50)) . (strlen($report['description']) > 50 ? '...' : ''); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-reason"><?php echo $reasonLabel; ?></span></td>
                                <td><?php echo htmlspecialchars($report['reporter_name']); ?></td>
                                <td><?php echo htmlspecialchars($report['seller_name']); ?></td>
                                <td><?php echo $date; ?></td>
                                <td><span class="badge <?php echo $statusBadge; ?>"><?php echo ucfirst($report['status']); ?></span></td>
                                <td>
                                    <?php if ($report['status'] === 'pending' || $report['status'] === 'reviewing'): ?>
                                        <div class="action-group">
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Approve this product?')">
                                                <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                                <input type="hidden" name="report_action" value="approve">
                                                <button type="submit" class="btn-icon btn-approve" title="Approve">✓</button>
                                            </form>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Ban this product?')">
                                                <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                                <input type="hidden" name="report_action" value="ban">
                                                <button type="submit" class="btn-icon btn-ban" title="Ban">✕</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">Resolved</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php elseif ($currentPage === 'orders'): ?>
            <!-- Orders Page -->
            <div class="page active">
                <div class="content-header">
                    <h1>Orders</h1>
                    <p>Manage and track all customer orders</p>
                </div>

                <?php if (!empty($orderSuccess)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($orderSuccess); ?></div>
                <?php endif; ?>
                <?php if (!empty($orderError)): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($orderError); ?></div>
                <?php endif; ?>

                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #e3f2fd;">
                            <img src="../Images/box.png" alt="Total">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Total Orders</p>
                            <h3 class="stat-value"><?php echo $totalOrders; ?></h3>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #fff3e0;">
                            <img src="../Images/package.jpg" alt="Pending">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Pending</p>
                            <h3 class="stat-value"><?php echo $pendingOrders; ?></h3>
                            <p class="stat-change <?php echo $pendingOrders > 0 ? 'negative' : 'neutral'; ?>">
                                <?php echo $pendingOrders > 0 ? 'Needs action' : 'All clear'; ?>
                            </p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #e8f5e9;">
                            <img src="../Images/delivery.jpg" alt="Transit">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">In Transit</p>
                            <h3 class="stat-value"><?php echo $inTransitOrders; ?></h3>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #f3e5f5;">
                            <img src="../Images/delivered.jpg" alt="Delivered">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Delivered</p>
                            <h3 class="stat-value"><?php echo $deliveredOrders; ?></h3>
                        </div>
                    </div>
                </div>

                <div class="users-controls">
                    <div class="search-box">
                        <input type="text" id="orderSearch" placeholder="Search by buyer or order #..." onkeyup="filterOrders()">
                    </div>
                    <div class="filter-tabs">
                        <button class="tab active" onclick="filterByOrderStatus('all', this)">All</button>
                        <button class="tab" onclick="filterByOrderStatus('pending', this)">Pending</button>
                        <button class="tab" onclick="filterByOrderStatus('transit', this)">In Transit</button>
                        <button class="tab" onclick="filterByOrderStatus('delivered', this)">Delivered</button>
                        <button class="tab" onclick="filterByOrderStatus('cancelled', this)">Cancelled</button>
                    </div>
                </div>

                <div class="users-table-container">
                    <table class="users-table orders-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Buyer</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Update Status</th>
                            </tr>
                        </thead>
                        <tbody id="ordersTableBody">
                            <?php 
                            $statusColors = [
                                'Being collected from seller' => '#f39c12',
                                'In transit to facility for processing and packaging' => '#3498db',
                                'On route to client' => '#9b59b6',
                                'Delivered' => '#27ae60',
                                'Cancelled' => '#e74c3c'
                            ];
                            $statusClasses = [
                                'Being collected from seller' => 'badge-warning',
                                'In transit to facility for processing and packaging' => 'badge-info',
                                'On route to client' => 'badge-purple',
                                'Delivered' => 'badge-success',
                                'Cancelled' => 'badge-danger'
                            ];
                            $allStatuses = [
                                'Being collected from seller',
                                'In transit to facility for processing and packaging',
                                'On route to client',
                                'Delivered',
                                'Cancelled'
                            ];
                            
                            foreach ($groupedAdminOrders as $orderId => $orderData): 
                                $order = $orderData['info'];
                                $items = $orderData['items'];
                                $status = $order['delivery_status'];
                                $statusColor = $statusColors[$status] ?? '#888';
                                $statusClass = $statusClasses[$status] ?? 'badge-user';
                                $date = date('M d, Y', strtotime($order['created_at']));
                                $itemCount = count($items);
                                
                                $filterStatus = 'all';
                                if ($status === 'Being collected from seller') $filterStatus = 'pending';
                                elseif (in_array($status, ['In transit to facility for processing and packaging', 'On route to client'])) $filterStatus = 'transit';
                                elseif ($status === 'Delivered') $filterStatus = 'delivered';
                                elseif ($status === 'Cancelled') $filterStatus = 'cancelled';
                            ?>
                            <tr data-status="<?php echo $filterStatus; ?>" 
                                data-buyer="<?php echo strtolower(htmlspecialchars($order['buyer_name'])); ?>"
                                data-order-id="<?php echo $orderId; ?>">
                                <td class="order-id-cell">
                                    <span class="order-number">#<?php echo $orderId; ?></span>
                                </td>
                                <td>
                                    <div class="user-name">
                                        <div class="user-avatar-sm"><?php echo strtoupper(substr($order['buyer_name'], 0, 1)); ?></div>
                                        <div>
                                            <span class="buyer-name"><?php echo htmlspecialchars($order['buyer_name']); ?></span>
                                            <span class="buyer-email"><?php echo htmlspecialchars($order['buyer_email']); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="order-items-preview">
                                        <?php foreach (array_slice($items, 0, 2) as $item): ?>
                                        <div class="item-preview">
                                            <img src="../<?php echo htmlspecialchars($item['product_image'] ?? 'Images/placeholder.png'); ?>" 
                                                 alt="" class="item-thumb" onerror="this.src='../Images/placeholder.png'">
                                            <span class="item-title"><?php echo htmlspecialchars($item['product_title']); ?></span>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php if ($itemCount > 2): ?>
                                            <span class="more-items">+<?php echo $itemCount - 2; ?> more</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="order-total-cell">R <?php echo number_format($order['total_price'], 2); ?></td>
                                <td>
                                    <span class="badge <?php echo $statusClass; ?>" style="background: <?php echo $statusColor; ?>20; color: <?php echo $statusColor; ?>; border: 1px solid <?php echo $statusColor; ?>40;">
                                        <?php echo $status; ?>
                                    </span>
                                </td>
                                <td><?php echo $date; ?></td>
                                <td>
                                    <form method="POST" class="status-update-form" onsubmit="return confirm('Update Order #<?php echo $orderId; ?> status?')">
                                        <input type="hidden" name="order_id" value="<?php echo $orderId; ?>">
                                        <input type="hidden" name="update_order_status" value="1">
                                        <select name="new_status" class="status-select" onchange="this.form.submit()">
                                            <?php foreach ($allStatuses as $s): ?>
                                                <option value="<?php echo $s; ?>" <?php echo $s === $status ? 'selected' : ''; ?>>
                                                    <?php echo $s; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php elseif ($currentPage === 'refunds'): ?>
            <div class="page active">
                <div class="content-header">
                    <h1>Refund Requests</h1>
                    <p>Review and manage customer refund requests</p>
                </div>

                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #fff3e0;">
                            <img src="../Images/returns.jpg" alt="Pending">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Pending</p>
                            <h3 class="stat-value"><?php echo count($pendingRefunds); ?></h3>
                            <p class="stat-change <?php echo count($pendingRefunds) > 0 ? 'negative' : 'neutral'; ?>">
                                <?php echo count($pendingRefunds) > 0 ? 'Needs review' : 'All clear'; ?>
                            </p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #e8f5e9;">
                            <img src="../Images/approved.png" alt="Approved">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Approved</p>
                            <h3 class="stat-value"><?php echo count($approvedRefunds); ?></h3>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #fee2e2;">
                            <img src="../Images/remove.png" alt="Rejected">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Rejected</p>
                            <h3 class="stat-value"><?php echo count($rejectedRefunds); ?></h3>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #e3f2fd;">
                            <img src="../Images/box.png" alt="Total">
                        </div>
                        <div class="stat-info">
                            <p class="stat-label">Total Refunds</p>
                            <h3 class="stat-value"><?php echo count($refunds); ?></h3>
                        </div>
                    </div>
                </div>

                <div class="users-controls">
                    <div class="search-box">
                        <input type="text" id="refundSearch" placeholder="Search by buyer or product..." onkeyup="filterRefunds()">
                    </div>
                    <div class="filter-tabs">
                        <button class="tab active" onclick="filterByRefundStatus('all', this)">All</button>
                        <button class="tab" onclick="filterByRefundStatus('pending', this)">Pending</button>
                        <button class="tab" onclick="filterByRefundStatus('approved', this)">Approved</button>
                        <button class="tab" onclick="filterByRefundStatus('rejected', this)">Rejected</button>
                    </div>
                </div>

                <div class="users-table-container">
                    <table class="users-table refunds-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Buyer</th>
                                <th>Reason</th>
                                <th>Order Status</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="refundsTableBody">
                            <?php 
                            $refundStatusBadges = [
                                'pending' => 'badge-warning',
                                'approved' => 'badge-success',
                                'rejected' => 'badge-danger'
                            ];
                            $refundStatusColors = [
                                'pending' => '#f39c12',
                                'approved' => '#27ae60',
                                'rejected' => '#e74c3c'
                            ];
                            
                            foreach ($refunds as $refund): 
                                $statusBadge = $refundStatusBadges[$refund['status']] ?? 'badge-user';
                                $statusColor = $refundStatusColors[$refund['status']] ?? '#888';
                                $date = date('M d, Y', strtotime($refund['created_at']));
                            ?>
                            <tr data-status="<?php echo $refund['status']; ?>" 
                                data-buyer="<?php echo strtolower(htmlspecialchars($refund['buyer_name'])); ?>"
                                data-product="<?php echo strtolower(htmlspecialchars($refund['product_title'])); ?>">
                                <td class="user-name">
                                    <img src="../<?php echo htmlspecialchars($refund['product_image'] ?? 'Images/returns.jpg'); ?>" 
                                         alt="" class="product-thumb"
                                         onerror="this.src='../Images/placeholder.png'">
                                    <div>
                                        <span class="product-title"><?php echo htmlspecialchars($refund['product_title']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-name">
                                        <div class="user-avatar-sm"><?php echo strtoupper(substr($refund['buyer_name'], 0, 1)); ?></div>
                                        <span><?php echo htmlspecialchars($refund['buyer_name']); ?></span>
                                    </div>
                                </td>
                                <td style="max-width: 250px;">
                                    <span class="report-desc"><?php echo htmlspecialchars($refund['reason']); ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?php echo htmlspecialchars($refund['delivery_status']); ?></span>
                                </td>
                                <td><?php echo $date; ?></td>
                                <td>
                                    <span class="badge <?php echo $statusBadge; ?>" style="background: <?php echo $statusColor; ?>20; color: <?php echo $statusColor; ?>; border: 1px solid <?php echo $statusColor; ?>40;">
                                        <?php echo ucfirst($refund['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($refund['status'] === 'pending'): ?>
                                        <div class="action-group">
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Approve this refund?')">
                                                <input type="hidden" name="refund_id" value="<?php echo $refund['id']; ?>">
                                                <input type="hidden" name="refund_action" value="approve">
                                                <button type="submit" class="btn-icon btn-approve" title="Approve">✓</button>
                                            </form>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Reject this refund?')">
                                                <input type="hidden" name="refund_id" value="<?php echo $refund['id']; ?>">
                                                <input type="hidden" name="refund_action" value="reject">
                                                <button type="submit" class="btn-icon btn-ban" title="Reject">✕</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">Resolved</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

        </main>
    </div>

    <script>
        function filterUsers() {
            const search = document.getElementById('userSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#usersTableBody tr');
            rows.forEach(row => {
                const name = row.getAttribute('data-name');
                const email = row.getAttribute('data-email');
                row.style.display = (name.includes(search) || email.includes(search)) ? '' : 'none';
            });
        }

        function filterByRole(role, btn) {
            document.querySelectorAll('.filter-tabs .tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
            const search = document.getElementById('userSearch').value.toLowerCase();
            document.querySelectorAll('#usersTableBody tr').forEach(row => {
                const rowRole = row.getAttribute('data-role');
                const name = row.getAttribute('data-name');
                const email = row.getAttribute('data-email');
                const searchMatch = name.includes(search) || email.includes(search);
                const roleMatch = role === 'all' || rowRole === role;
                row.style.display = (searchMatch && roleMatch) ? '' : 'none';
            });
        }

        function filterReports() {
            const search = document.getElementById('reportSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#reportsTableBody tr');
            rows.forEach(row => {
                const product = row.getAttribute('data-product');
                row.style.display = product.includes(search) ? '' : 'none';
            });
        }

        function filterByStatus(status, btn) {
            document.querySelectorAll('.filter-tabs .tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
            const search = document.getElementById('reportSearch').value.toLowerCase();
            document.querySelectorAll('#reportsTableBody tr').forEach(row => {
                const rowStatus = row.getAttribute('data-status');
                const product = row.getAttribute('data-product');
                const searchMatch = product.includes(search);
                const statusMatch = status === 'all' || rowStatus === status;
                row.style.display = (searchMatch && statusMatch) ? '' : 'none';
            });
        }

        function filterOrders() {
            const search = document.getElementById('orderSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#ordersTableBody tr');
            rows.forEach(row => {
                const buyer = row.getAttribute('data-buyer');
                const orderId = row.getAttribute('data-order-id');
                row.style.display = (buyer.includes(search) || orderId.includes(search)) ? '' : 'none';
            });
        }

        function filterByOrderStatus(status, btn) {
            document.querySelectorAll('.filter-tabs .tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
            const search = document.getElementById('orderSearch').value.toLowerCase();
            document.querySelectorAll('#ordersTableBody tr').forEach(row => {
                const rowStatus = row.getAttribute('data-status');
                const buyer = row.getAttribute('data-buyer');
                const orderId = row.getAttribute('data-order-id');
                const searchMatch = buyer.includes(search) || orderId.includes(search);
                const statusMatch = status === 'all' || rowStatus === status;
                row.style.display = (searchMatch && statusMatch) ? '' : 'none';
            });
        }

        function filterRefunds() {
            const search = document.getElementById('refundSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#refundsTableBody tr');
            rows.forEach(row => {
                const buyer = row.getAttribute('data-buyer');
                const product = row.getAttribute('data-product');
                row.style.display = (buyer.includes(search) || product.includes(search)) ? '' : 'none';
            });
        }

        function filterByRefundStatus(status, btn) {
            document.querySelectorAll('.filter-tabs .tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
            const search = document.getElementById('refundSearch').value.toLowerCase();
            document.querySelectorAll('#refundsTableBody tr').forEach(row => {
                const rowStatus = row.getAttribute('data-status');
                const buyer = row.getAttribute('data-buyer');
                const product = row.getAttribute('data-product');
                const searchMatch = buyer.includes(search) || product.includes(search);
                const statusMatch = status === 'all' || rowStatus === status;
                row.style.display = (searchMatch && statusMatch) ? '' : 'none';
            });
        }

        function openReviewModal(reportId, title, image, reporter, reason, description) {
            document.getElementById('reviewModal').style.display = 'flex';
            document.getElementById('modalProductTitle').innerText = title;
            document.getElementById('modalProductImage').src = image;
            document.getElementById('modalReporter').innerText = reporter;
            document.getElementById('modalReason').innerText = reason;
            document.getElementById('modalDescription').innerText = description || 'No description provided.';
            
            document.getElementById('approveReportId').value = reportId;
            document.getElementById('banReportId').value = reportId;
        }

        function closeReviewModal() {
            document.getElementById('reviewModal').style.display = 'none';
        }
    </script>

    <div id="reviewModal" class="modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="modal-content" style="background: #fff; padding: 24px; border-radius: 12px; max-width: 500px; width: 90%; position: relative;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">Review Reported Product</h2>
                <button type="button" onclick="closeReviewModal()" style="background: none; border: none; font-size: 20px; cursor: pointer; color: #888;">✕</button>
            </div>
            <div style="display: flex; gap: 20px; margin-bottom: 24px;">
                <img id="modalProductImage" src="" alt="Product" style="width: 200px; height: 200px; object-fit: cover; border-radius: 8px; flex-shrink: 0;">
                <div>
                    <h3 id="modalProductTitle" style="margin: 0 0 8px 0; font-size: 18px;"></h3>
                    <p style="margin: 0 0 4px 0; color: #555;"><strong>Reported by:</strong> <span id="modalReporter"></span></p>
                    <p style="margin: 0 0 12px 0; color: #555;"><strong>Reason:</strong> <span class="badge badge-reason" id="modalReason"></span></p>
                    <p style="margin: 0; color: #666; font-size: 14px; background: #f9f9f9; padding: 10px; border-radius: 6px;"><strong style="display: block; margin-bottom: 4px;">Description:</strong> <span id="modalDescription"></span></p>
                </div>
            </div>
            <div style="display: flex; gap: 12px; border-top: 1px solid #eee; padding-top: 20px;">
                <form method="POST" style="flex: 1;" onsubmit="return confirm('Approve this product and dismiss report?')">
                    <input type="hidden" name="report_id" id="approveReportId" value="">
                    <input type="hidden" name="report_action" value="approve">
                    <button type="submit" class="btn" style="width: 100%; padding: 12px; background: #27ae60; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;">Approve Product</button>
                </form>
                <form method="POST" style="flex: 1;" onsubmit="return confirm('Ban this product and resolve report?')">
                    <input type="hidden" name="report_id" id="banReportId" value="">
                    <input type="hidden" name="report_action" value="ban">
                    <button type="submit" class="btn" style="width: 100%; padding: 12px; background: #e74c3c; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;">Ban Product</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
