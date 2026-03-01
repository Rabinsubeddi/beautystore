<?php
$host     = "localhost";
$username = "root";      // change if your MySQL user is different
$password = "";          // put your MySQL password if you have one
$dbname   = "beauty_store"; // the database name you created

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
