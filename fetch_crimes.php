<?php
header('Content-Type: application/json');
$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");

$query = "SELECT l.latitude, l.longitude, ct.crime_name, ct.severity_level 
          FROM Crime c
          JOIN Location l ON c.location_id = l.location_id
          JOIN CrimeType ct ON c.crime_type_id = ct.crime_type_id";

$result = $conn->query($query);
$crimes = [];

while($row = $result->fetch_assoc()) {
    $crimes[] = $row;
}

echo json_encode($crimes);
?>