<?php
$servername = "localhost";
$username = "root"; 
$password = "";     
$dbname = "crime_alert_map_01";

$conn = new mysqli($servername, $username, $password, $dbname);


if ($conn->connect_error) {
    die(json_encode(array('status' => false, 'message' => 'Database Connection Failed: ' . $conn->connect_error)));
}
?>