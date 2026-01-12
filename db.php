<?php
// Database configuration
$host = 'localhost';
$db   = 'blog';
$user = 'root';
$pass = ''; // default XAMPP MySQL password is empty
$dsn  = "mysql:host=$host;dbname=$db;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw exceptions on errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // fetch rows as associative arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                  // use native prepared statements
    ]);
} catch (PDOException $e) {
    // Never expose full error details in production
    die('Database connection failed. Please try again later.');
}

// Start session for authentication
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    // Extra security: regenerate session ID on each request
    session_regenerate_id(true);
}
?>