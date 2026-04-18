<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "carthagevoyage";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get all tables
$result = $conn->query("SHOW TABLES");

echo "Current database tables:\n";
echo "========================\n";
while($row = $result->fetch_array()) {
    echo "- " . $row[0] . "\n";
}

// Check if reservationhotel exists
$result = $conn->query("SHOW TABLES LIKE 'reservationhotel'");
if ($result->num_rows > 0) {
    echo "\n✓ reservationhotel table exists\n";
    // Show structure
    $result = $conn->query("DESCRIBE reservationhotel");
    echo "\nreservationhotel structure:\n";
    while($row = $result->fetch_assoc()) {
        echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
}

// Check if hotel table exists
$result = $conn->query("SHOW TABLES LIKE 'hotel'");
if ($result->num_rows > 0) {
    echo "\n✓ hotel table exists\n";
}

$conn->close();
