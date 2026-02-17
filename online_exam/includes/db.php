<?php
// Use environment variables (set on Render) or default to local for XAMPP
$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$name = getenv('DB_NAME') ?: 'online_exam';
$port = getenv('DB_PORT') ?: '3306';

$conn = new mysqli($host, $user, $pass, $name, $port);

if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error);
    die("System connectivity issue. Please try again later.");
}
?>