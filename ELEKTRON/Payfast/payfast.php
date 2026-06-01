<?php


// Your REAL sandbox credentials
define('PAYFAST_MERCHANT_ID', '10048515');
define('PAYFAST_MERCHANT_KEY', '597uq8nat4uom');
define('PAYFAST_PASSPHRASE', 'Elektron-2026'); 

// Sandbox gateway URL
define('PAYFAST_GATEWAY_URL', 'https://sandbox.payfast.co.za/eng/process');

// Your site URLs (adjust to your actual path)
$baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/ELEKTRON';
define('RETURN_URL', $baseUrl . '/paymentSuccess.php');
define('CANCEL_URL', $baseUrl . '/paymentCancel.php');    
define('NOTIFY_URL', $baseUrl . '/paymentNotify.php');