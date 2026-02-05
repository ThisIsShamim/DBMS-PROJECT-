<?php
$servername = "localhost";
$username = "root";        // আপনার ডাটাবেস ইউজারনেম
$password = "";            // আপনার ডাটাবেস পাসওয়ার্ড
$dbname = "crime_alert_map_01";      // আপনার ডাটাবেসের নাম (যেখানে টেবিলগুলো আছে)

// কানেকশন তৈরি
$conn = new mysqli($servername, $username, $password, $dbname);

// কানেকশন চেক
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>