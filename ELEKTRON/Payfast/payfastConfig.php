<?php
// payfast/payfastConfig.php

// Your REAL sandbox credentials
define('PAYFAST_MERCHANT_ID', '10048515');
define('PAYFAST_MERCHANT_KEY', '597uq8nat4uom');
define('PAYFAST_PASSPHRASE', 'Elektron-2026');

// Sandbox gateway URL
define('PAYFAST_GATEWAY_URL', 'https://sandbox.payfast.co.za/eng/process');

// Your site URLs
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$baseUrl = $protocol . '://' . $_SERVER['HTTP_HOST'] . '/ELEKTRON';

define('RETURN_URL', $baseUrl . '/Payfast/paymentSuccess.php');
define('CANCEL_URL', $baseUrl . '/Payfast/paymentCancel.php');
define('NOTIFY_URL', $baseUrl . '/Payfast/paymentNotify.php');

/**
 * Generate PayFast payment URL with signature
 */
function generatePayFastUrl($orderData) {
    $data = [
        'merchant_id' => PAYFAST_MERCHANT_ID,
        'merchant_key' => PAYFAST_MERCHANT_KEY,
        'return_url' => RETURN_URL,
        'cancel_url' => CANCEL_URL,
        'notify_url' => NOTIFY_URL,
        'name_first' => $orderData['buyerFirstName'],
        'name_last' => $orderData['buyerLastName'],
        'email_address' => $orderData['buyerEmail'],
        'm_payment_id' => $orderData['orderId'],
        'amount' => number_format($orderData['amount'], 2, '.', ''),
        'item_name' => $orderData['itemName'],
        'item_description' => $orderData['itemDescription'],
    ];
    
    // Add custom fields for delivery method
    if (!empty($orderData['deliveryMethod'])) {
        $data['custom_str1'] = $orderData['deliveryMethod'];
    }
    if (!empty($orderData['shippingAddress'])) {
        $data['custom_str2'] = $orderData['shippingAddress'];
    }
    
    // Build parameter string for signature
    $pfOutput = '';
    foreach ($data as $key => $val) {
        if (!empty($val)) {
            $pfOutput .= $key . '=' . urlencode(trim($val)) . '&';
        }
    }
    $pfOutput = substr($pfOutput, 0, -1);
    
    // Add passphrase if set
    if (defined('PAYFAST_PASSPHRASE') && !empty(PAYFAST_PASSPHRASE)) {
        $pfOutput .= '&passphrase=' . urlencode(PAYFAST_PASSPHRASE);
    }
    
    // Generate MD5 signature
    $data['signature'] = md5($pfOutput);
    
    // Build final URL
    $url = PAYFAST_GATEWAY_URL . '?' . http_build_query($data);
    return $url;
}

/**
 * Verify PayFast ITN signature
 */
function verifyPayFastSignature($data, $passphrase = null) {
    $signature = $data['signature'] ?? '';
    unset($data['signature']);
    
    $pfOutput = '';
    foreach ($data as $key => $val) {
        if (!empty($val)) {
            $pfOutput .= $key . '=' . urlencode(trim($val)) . '&';
        }
    }
    $pfOutput = substr($pfOutput, 0, -1);
    
    if (!empty($passphrase)) {
        $pfOutput .= '&passphrase=' . urlencode($passphrase);
    }
    
    $expectedSignature = md5($pfOutput);
    return $signature === $expectedSignature;
}