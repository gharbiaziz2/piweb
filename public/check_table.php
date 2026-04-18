<?php
try {
    $conn = new PDO('mysql:host=127.0.0.1;dbname=carthagevoyage', 'root', '');
    $result = $conn->query("SHOW TABLES LIKE 'reservation_chambre'");
    if ($result->fetch()) {
        echo "Table reservation_chambre EXISTS\n";
        
        // Get columns
        $cols = $conn->query("DESCRIBE reservation_chambre");
        echo "\nColumns:\n";
        while ($col = $cols->fetch()) {
            echo "  - " . $col['Field'] . " (" . $col['Type'] . ")\n";
        }
    } else {
        echo "Table reservation_chambre DOES NOT EXIST\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
