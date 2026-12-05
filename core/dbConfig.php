<?php
// Database configuration settings
$host = 'localhost';
$dbname = 'mosaic_db';
$user = 'root';
$password = ''; // Default XAMPP password is blank

try {
    // Establish a secure PDO connection to the MySQL database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);
    // Set error mode to exception for easier debugging
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Stop the script and show an error if the connection fails
    die("Database connection failed: " . $e->getMessage());
}
?>
