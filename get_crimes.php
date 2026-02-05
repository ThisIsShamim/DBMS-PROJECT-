<?php
header('Content-Type: application/json');


$host = "localhost";
$user = "root";      
$pass = "";          
$dbname = "crime_alert_map_01"; 

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    echo json_encode(["error" => "Database connection failed: " . $conn->connect_error]);
    exit();
}

$crimeData = [];


$sql = "
    SELECT 
        l.latitude AS lat,
        l.longitude AS lng,
        ct.crime_name,
        'Police Record' AS type
    FROM Crime c
    JOIN Location l ON c.location_id = l.location_id
    JOIN CrimeType ct ON c.crime_type_id = ct.crime_type_id
    WHERE l.latitude IS NOT NULL AND l.longitude IS NOT NULL
";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $crimeData[] = $row;
    }
} else {
    
    echo json_encode(["error" => "Query Failed: " . $conn->error]);
    exit();
}


echo json_encode($crimeData);

$conn->close();
?>