<?php
require 'vendor/autoload.php';

$pdo = new PDO('mysql:host=localhost;dbname=carthagevoyage', 'root', '');
$stmt = $pdo->query('SELECT idForum FROM forum ORDER BY idForum DESC LIMIT 1');
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row) {
    echo 'Latest forum ID: ' . $row['idForum'] . PHP_EOL;
} else {
    echo 'NO FORUMS IN DATABASE' . PHP_EOL;
}
?>
