<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "carthagevoyage";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Update voyage 10 with the image that was uploaded
$imagePath = "/uploads/voyages/voyage_69d6676e4e038.jpg";
$sql = "UPDATE voyage SET image = ? WHERE id_voyage = 10";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $imagePath);

if ($stmt->execute()) {
    echo "✓ Voyage 10 updated with image: " . $imagePath . "\n";
    
    // Verify the update
    $verify = $conn->query("SELECT id_voyage, type_voyage, image FROM voyage WHERE id_voyage = 10");
    if ($verify->num_rows > 0) {
        $row = $verify->fetch_assoc();
        echo "✓ Verified - Image path now: " . $row["image"] . "\n";
    }
} else {
    echo "✗ Error updating voyage: " . $stmt->error;
}

$stmt->close();
$conn->close();
