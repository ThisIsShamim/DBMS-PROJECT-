<?php
header('Content-Type: application/json');


$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");

if ($conn->connect_error) {
    die(json_encode(['error' => 'Database connection failed']));
}

$data = json_decode(file_get_contents('php://input'), true);
$points = $data['points'] ?? [];

$all_found_ids = []; 
$radius = 0.0008; 

if (!empty($points)) {
    foreach ($points as $p) {
        $lat = (float)$p['lat'];
        $lng = (float)$p['lng'];

        
        $sql = "SELECT c.crime_id 
                FROM Crime c 
                JOIN Location l ON c.location_id = l.location_id
                WHERE l.latitude BETWEEN ($lat - $radius) AND ($lat + $radius)
                  AND l.longitude BETWEEN ($lng - $radius) AND ($lng + $radius)";
        
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $all_found_ids[] = $row['crime_id']; 
            }
        }
    }
}


$unique_crime_ids = array_unique($all_found_ids);
$final_count = count($unique_crime_ids); 


$risk_cost = $final_count;

$status = "Safe Path";
if ($risk_cost > 10) {
    $status = "High Risk Area";
} elseif ($risk_cost > 0) {
    $status = "Moderate Risk";
}

echo json_encode([
    'total_crimes' => $final_count,
    'risk_cost' => $risk_cost,
    'status' => $status,
    'detected_ids' => array_values($unique_crime_ids) 
]);

$conn->close();
?>