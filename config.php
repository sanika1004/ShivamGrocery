<?php
// Auto-detect: local XAMPP or InfinityFree live server
if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1') {
    // Local XAMPP
    $servername = "localhost";
    $username   = "root";
    $password   = "";
    $dbname     = "shivamgrocery";
    $port       = 3307;
} else {
    // InfinityFree live server
    $servername = "";
    $username   = "";
    $password   = "";
    $dbname     = "";
    $port       = 3306;
}

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
