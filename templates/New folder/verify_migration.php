<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "carthagevoyage";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "✓ MIGRATION VERIFICATION\n";
echo "========================\n\n";

// Check hotel_chambre table structure
echo "1. hotel_chambre table structure:\n";
$result = $conn->query("DESCRIBE hotel_chambre");
while($row = $result->fetch_assoc()) {
    echo "   - " . $row['Field'] . " (" . $row['Type'] . ") " . ($row['Null'] === 'NO' ? 'NOT NULL' : 'NULL') . "\n";
}

echo "\n";

// Check reservation_chambre table structure
echo "2. reservation_chambre table structure:\n";
$result = $conn->query("DESCRIBE reservation_chambre");
while($row = $result->fetch_assoc()) {
    echo "   - " . $row['Field'] . " (" . $row['Type'] . ") " . ($row['Null'] === 'NO' ? 'NOT NULL' : 'NULL') . "\n";
}

echo "\n";

// Check if reservationhotel table was dropped
echo "3. Verify reservationhotel table was dropped:\n";
$result = $conn->query("SHOW TABLES LIKE 'reservationhotel'");
if ($result->num_rows === 0) {
    echo "   ✓ reservationhotel table successfully dropped\n";
} else {
    echo "   ✗ reservationhotel table still exists\n";
}

echo "\n";

// Check foreign keys
echo "4. Foreign key relationships:\n";
$result = $conn->query("SELECT CONSTRAINT_NAME, TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME 
                         FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                         WHERE TABLE_NAME IN ('hotel_chambre', 'reservation_chambre') AND REFERENCED_TABLE_NAME IS NOT NULL");
while($row = $result->fetch_assoc()) {
    echo "   " . $row['TABLE_NAME'] . " -> " . $row['REFERENCED_TABLE_NAME'] . "\n";
    echo "     (" . $row['COLUMN_NAME'] . " -> " . $row['REFERENCED_COLUMN_NAME'] . ")\n";
}

$conn->close();
