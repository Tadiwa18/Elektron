<?php
session_start();
require_once '../login/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../Main/home.php");
    exit();
}

$reporterId = $_SESSION['user_id'];
$productId = $_POST['product_id'] ?? null;
$sellerId = $_POST['seller_id'] ?? null;
$reason = $_POST['reason'] ?? '';
$description = trim($_POST['description'] ?? '');

$validReasons = ['fake', 'scam', 'wrong_description', 'prohibited', 'other'];

if (!$productId || !$sellerId || !in_array($reason, $validReasons)) {
    header("Location: product.php?id=" . $productId . "&report=error");
    exit();
}

// Prevent self-reporting
if ($sellerId == $reporterId) {
    header("Location: product.php?id=" . $productId . "&report=self");
    exit();
}

// Check if already reported by this user
$stmt = $pdo->prepare("SELECT id FROM product_reports WHERE product_id = ? AND reporter_id = ? AND status IN ('pending', 'reviewing')");
$stmt->execute([$productId, $reporterId]);
if ($stmt->fetch()) {
    header("Location: product.php?id=" . $productId . "&report=duplicate");
    exit();
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO product_reports (product_id, reporter_id, seller_id, reason, description)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$productId, $reporterId, $sellerId, $reason, $description]);
    
    header("Location: product.php?id=" . $productId . "&report=success");
    exit();
    
} catch (PDOException $e) {
    header("Location: product.php?id=" . $productId . "&report=error");
    exit();
}
?>