<?php
// ITN = Instant Transaction Notification
// PayFast sends this server-to-server, user never sees this page

require_once '../login/database.php';
require_once 'payfastConfig.php';

// Log all ITN data for debugging
$logFile = fopen('itn_log.txt', 'a');
fwrite($logFile, date('Y-m-d H:i:s') . " - ITN Received\n");

// Get POST data
$pfData = $_POST;

fwrite($logFile, "Data: " . print_r($pfData, true) . "\n");

// Verify signature
if (!verifyPayFastSignature($pfData, PAYFAST_PASSPHRASE)) {
    fwrite($logFile, "ERROR: Invalid signature\n");
    fclose($logFile);
    header('HTTP/1.0 400 Bad Request');
    exit();
}

// Verify payment status
$paymentStatus = $pfData['payment_status'] ?? '';
$orderId = intval($pfData['m_payment_id'] ?? 0);

if ($paymentStatus === 'COMPLETE' && $orderId) {
    try {
        // Update order to paid
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET payment_status = 'paid',
                status = 'processing',
                delivery_status = 'Being collected from seller',
                updated_at = NOW()
            WHERE id = ? AND payment_status = 'pending'
        ");
        $stmt->execute([$orderId]);
        
        // Products are already marked 'sold' from checkout.php
        // No need to change product status here
        
        fwrite($logFile, "SUCCESS: Order $orderId updated to paid\n");
    } catch (PDOException $e) {
        fwrite($logFile, "ERROR: " . $e->getMessage() . "\n");
    }
}

fclose($logFile);

// Return 200 OK to PayFast
header('HTTP/1.0 200 OK');
echo 'OK';
?>