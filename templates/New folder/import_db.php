<?php
// Database import script

$host = '127.0.0.1';
$user = 'root';
$password = '';
$database = 'carthagevoyage';
$sqlFile = 'c:\Users\medio\OneDrive\Desktop\carthageapp\carthagevoyage.sql';

try {
    // Connect to MySQL
    $mysqli = new mysqli($host, $user, $password);
    
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }
    
    echo "Connected successfully\n";
    
    // Drop database if exists
    $mysqli->query("DROP DATABASE IF EXISTS `$database`");
    
    // Create database
    if (!$mysqli->query("CREATE DATABASE `$database`")) {
        die("Failed to create database: " . $mysqli->error);
    }
    
    echo "Database created\n";
    
    // Select database
    $mysqli->select_db($database);
    
    // Read SQL file
    $sql = file_get_contents($sqlFile);
    
    if (!$sql) {
        die("Failed to read SQL file");
    }
    
    // Execute the entire SQL file at once (handles multi-line statements)
    // Use mysqli multi_query for proper handling
    if ($mysqli->multi_query($sql)) {
        $count = 0;
        do {
            if ($result = $mysqli->store_result()) {
                $count++;
                $result->free();
            } else {
                $count++;
            }
        } while ($mysqli->next_result());
        
        echo "Successfully executed SQL statements\n";
        echo "Database imported successfully!\n";
    } else {
        echo "Error: " . $mysqli->error . "\n";
        die("Failed to import database");
    }
    
    $mysqli->close();
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
