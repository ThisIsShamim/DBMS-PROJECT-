<?php
$conn = new mysqli("localhost","root","","crime_alert_map_01");
if($conn->connect_error) die("DB Error");

// Join: UserCrimeReport + Location + CrimeType
$result = $conn->query("
SELECT 
    ct.crime_name,
    ct.icon,
    ct.severity_level,
    ucr.report_description,
    l.latitude,
    l.longitude
FROM UserCrimeReport ucr
JOIN CrimeType ct 
    ON ucr.crime_type_id = ct.crime_type_id
JOIN Location l
    ON ucr.location_id = l.location_id
 WHERE ucr.report_status IN ('Validated','Unverified')
");

$reports = [];
while($row = $result->fetch_assoc()){
    $reports[] = $row;
}

echo json_encode($reports);
$conn->close();
