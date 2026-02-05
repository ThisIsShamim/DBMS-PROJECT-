<?php
$servername = "localhost";
$username = "root"; // আপনার ডাটাবেস ইউজারনেম (সাধারণত root)
$password = ""; // আপনার ডাটাবেস পাসওয়ার্ড (ফাঁকা থাকলে খালি রাখুন)
$dbname = "crime_alert_map_01"; // আপনার ডাটাবেসের নাম

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>