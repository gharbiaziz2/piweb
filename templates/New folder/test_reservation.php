<?php
// Test if the form is being processed
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['_token'] = '';
$_POST['date_checkin'] = '2026-04-15';
$_POST['date_checkout'] = '2026-04-20';

// Check variable values
echo "POST Data received:\n";
echo "  date_checkin: " . ($_POST['date_checkin'] ?? 'NOT SET') . "\n";
echo "  date_checkout: " . ($_POST['date_checkout'] ?? 'NOT SET') . "\n";
echo "  _token: " . ($_POST['_token'] ?? 'NOT SET') . "\n";

// Test DateTime conversion
try {
    $dateCheckin = new \DateTime($_POST['date_checkin']);
    echo "\nDatetime successful: " . $dateCheckin->format('Y-m-d') . "\n";
    
    $dateCheckout = new \DateTime($_POST['date_checkout']);
    echo "Checkout successful: " . $dateCheckout->format('Y-m-d') . "\n";
    
    // Test date comparison
    if ($dateCheckin >= $dateCheckout) {
        echo "ERROR: Check-in >= checkout\n";
    } elseif ($dateCheckin < new \DateTime('today')) {
        echo "ERROR: Check-in in past\n";
    } else {
        echo "OK: Dates are valid\n";
        
        $nights = $dateCheckout->diff($dateCheckin)->days;
        echo "Nights: " . $nights . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
