<?php
// Database migration script - Add forum management columns

$host = '127.0.0.1';
$user = 'root';
$password = '';
$database = 'carthagevoyage';

try {
    $mysqli = new mysqli($host, $user, $password, $database);
    
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }
    
    echo "Connected to database: $database\n";
    
    // Check if forum table exists and has titre column
    $result = $mysqli->query("DESCRIBE forum");
    if (!$result) {
        die("Forum table not found\n");
    }
    
    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    // Add titre column if it doesn't exist
    if (!in_array('titre', $columns)) {
        echo "Adding titre column...\n";
        if ($mysqli->query("ALTER TABLE forum ADD COLUMN titre VARCHAR(255) NULL")) {
            echo "✓ titre column added\n";
        } else {
            die("Error adding titre: " . $mysqli->error . "\n");
        }
    } else {
        echo "✓ titre column already exists\n";
    }
    
    // Add status column if it doesn't exist
    if (!in_array('status', $columns)) {
        echo "Adding status column...\n";
        if ($mysqli->query("ALTER TABLE forum ADD COLUMN status VARCHAR(50) NOT NULL DEFAULT 'ACTIVE'")) {
            echo "✓ status column added\n";
        } else {
            die("Error adding status: " . $mysqli->error . "\n");
        }
    } else {
        echo "✓ status column already exists\n";
    }
    
    echo "\n✓ Migration completed successfully!\n";
    $mysqli->close();
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
