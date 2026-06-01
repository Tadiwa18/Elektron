<?php
session_start();
require_once '../login/database.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$productId = $_POST['product_id'] ?? null;
$action = $_POST['action'] ?? '';

if (!$productId || !in_array($action, ['sold', 'delete', 'reactivate'])) {
    header("Location: my-listings.php?error=Invalid request");
    exit();
}

// Verify the product belongs to the current user
$stmt = $pdo->prepare("SELECT user_id, status FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product || $product['user_id'] != $userId) {
    header("Location: my-listings.php?error=Unauthorized access");
    exit();
}

try {
    switch ($action) {
        case 'sold':
            // Mark as sold
            $stmt = $pdo->prepare("UPDATE products SET status = 'sold', updated_at = NOW() WHERE id = ? AND user_id = ?");
            $stmt->execute([$productId, $userId]);
            header("Location: my-listings.php?success=Item marked as sold");
            break;
            
        case 'delete':
            // Soft delete (keeps record but hides from marketplace)
            $stmt = $pdo->prepare("UPDATE products SET status = 'deleted', updated_at = NOW() WHERE id = ? AND user_id = ?");
            $stmt->execute([$productId, $userId]);
            header("Location: my-listings.php?success=Listing deleted successfully");
            break;
            
        case 'reactivate':
            // Bring back to active
            $stmt = $pdo->prepare("UPDATE products SET status = 'active', updated_at = NOW() WHERE id = ? AND user_id = ?");
            $stmt->execute([$productId, $userId]);
            header("Location: my-listings.php?success=Listing reactivated");
            break;
    }
} catch (PDOException $e) {
    header("Location: my-listings.php?error=Database error: " . urlencode($e->getMessage()));
}

exit();
?>