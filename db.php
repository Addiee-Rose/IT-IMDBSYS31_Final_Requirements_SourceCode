<?php
// db.php - connects to MySQL and starts the session.
// Every page includes this file with: require 'db.php';

session_start(); // lets us remember who is logged in

$host = "localhost";
$user = "root";      // XAMPP default
$pass = "";          // XAMPP default is empty
$dbname = "lantawn_db";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
