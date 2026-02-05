<?php
header("Content-Type: application/json");
$lat = $_GET['lat'] ?? '';
$lon = $_GET['lon'] ?? '';
if(!$lat || !$lon){ echo json_encode(["error"=>"Missing coordinates"]); exit; }

$url = "https://nominatim.openstreetmap.org/reverse?format=json&lat=$lat&lon=$lon&zoom=18&addressdetails=1";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["User-Agent: CrimeAlertMap/1.0 (contact: admin@example.com)"]);
$response = curl_exec($ch);
curl_close($ch);

echo $response;
