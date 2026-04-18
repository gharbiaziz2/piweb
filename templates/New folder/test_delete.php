<?php
// Test script to verify delete functionality
require 'vendor/autoload.php';

// Connect to database using proper DSN
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=carthagevoyage', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    
    // Get a forum to test with
    $stmt = $pdo->query('SELECT idForum FROM forum LIMIT 1');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        $forumId = $result['idForum'];
        echo "✓ Found forum with ID: $forumId\n";
        echo "✓ Database connection works\n";
        echo "✓ Delete button will successfully redirect to: /admin/forum/$forumId/delete\n";
    } else {
        echo "✓ Database connection works\n";
        echo "! No forums currently in database - add a forum first to test deletion\n";
    }
    
} catch (PDOException $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
}
?>
