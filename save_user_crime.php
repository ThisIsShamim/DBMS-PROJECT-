

<?php
session_start(); 
// ডাটাবেস কানেকশন
$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

// --- দূরত্ব বের করার ফাংশন (Haversine Formula) ---
function getDistance($lat1, $lon1, $lat2, $lon2) {
    if (empty($lat1) || empty($lon1) || empty($lat2) || empty($lon2)) return 999999; 
    
    $earthRadius = 6371000; // মিটারে
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    
    return $earthRadius * $c; 
}

// ইনপুট ডাটা রিসিভ
$user_id = !empty($_POST['user_id']) ? intval($_POST['user_id']) : NULL;
$crime_type_id = $_POST['crime_type_id'] ?? '';
$description   = $_POST['description'] ?? '';
$latitude      = $_POST['latitude'] ?? '';     // ক্রাইম লোকেশন
$longitude     = $_POST['longitude'] ?? '';    // ক্রাইম লোকেশন

// --- নতুন ইনপুট (Area এবং City) ---
$area_name     = $_POST['area'] ?? '';         // ইউজারের ক্লিক করা এরিয়া

$city          = $_POST['city'] ?? '';         // ইউজারের ক্লিক করা সিটি
$block_level_address = $_POST['block'] ?? '';

$reporter_lat  = $_POST['reporter_lat'] ?? ''; // রিপোর্টার জিপিএস
$reporter_lng  = $_POST['reporter_lng'] ?? ''; // রিপোর্টার জিপিএস

// ভ্যালিডেশন
if(!$crime_type_id || !$description || !$latitude || !$longitude){
    die("Missing required fields!");
}

// --- ১. ট্রানজ্যাকশন শুরু ---
$conn->begin_transaction();

try {
    $user_role = 'Public';
    $department_id = NULL;
    $current_trust_score = 0; 
    
    // --- ২. ইউজার ইনফো চেক ---
    if ($user_id) {
        $role_stmt = $conn->prepare("SELECT role, trust_score FROM User WHERE user_id = ?");
        $role_stmt->bind_param("i", $user_id);
        $role_stmt->execute();
        $role_result = $role_stmt->get_result();
        
        if ($row = $role_result->fetch_assoc()) {
            $user_role = $row['role'];
            $current_trust_score = $row['trust_score']; 
        }
        $role_stmt->close();

        if ($user_role == 'Police') {
            $dept_stmt = $conn->prepare("SELECT department_id FROM PoliceOfficer WHERE user_id = ?");
            $dept_stmt->bind_param("i", $user_id);
            $dept_stmt->execute();
            $res = $dept_stmt->get_result();
            if ($d_row = $res->fetch_assoc()) {
                $department_id = $d_row['department_id'];
            }
            $dept_stmt->close();
        }
    }

    // --- ৩. Location টেবিলে ডাটা সেভ (City সহ) ---
    // নোট: আপনার ডাটাবেস টেবিল 'Location' এ 'city' কলামটি থাকতে হবে
    $loc_stmt = $conn->prepare("INSERT INTO Location (latitude, longitude, area_name, city, block_level_address) VALUES (?,?,?,?,?)");
    $loc_stmt->bind_param("ddsss", $latitude, $longitude, $area_name, $city, $block_level_address);
    
    if (!$loc_stmt->execute()) throw new Exception("Location insertion failed: " . $loc_stmt->error);
    $location_id = $conn->insert_id;
    $loc_stmt->close();


    // --- ৪. ক্রেডিবিলিটি স্কোর লজিক (অপরিবর্তিত) ---
    $final_score = 0.0;
    $report_status = 'Pending';

    if ($user_role == 'Police') {
        $final_score = 10.0;
        $report_status = 'Validated';
    } else {
        $score = 1; 
        $distance = getDistance($latitude, $longitude, $reporter_lat, $reporter_lng);
        if ($distance <= 200) $score += 3;
        if ($current_trust_score > 0) $score += 1;

        $has_image = $has_video = false;
        if (isset($_FILES['evidence']) && !empty($_FILES['evidence']['name'][0])) {
            foreach($_FILES['evidence']['tmp_name'] as $tmpName) {
                if (!empty($tmpName)) {
                    $mime = mime_content_type($tmpName);
                    if (strpos($mime, 'image') !== false) $has_image = true;
                    elseif (strpos($mime, 'video') !== false) $has_video = true;
                }
            }
        }
        if ($has_image) $score += 2;
        if ($has_video) $score += 3;
        $final_score = (float)min($score, 10);
    }

    // --- ৫. UserCrimeReport টেবিলে সেভ ---
    $rep_stmt = $conn->prepare("
        INSERT INTO UserCrimeReport
        (user_id, crime_type_id, location_id, report_description, report_status, credibility_score, reporter_lat, reporter_lng, report_time)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $rep_stmt->bind_param("iiissddd", $user_id, $crime_type_id, $location_id, $description, $report_status, $final_score, $reporter_lat, $reporter_lng);
    if (!$rep_stmt->execute()) throw new Exception("User report insertion failed");
    $report_id = $conn->insert_id;
    $rep_stmt->close();


    // --- ৬. Evidence Upload (অপরিবর্তিত) ---
    if (isset($_FILES['evidence']) && !empty($_FILES['evidence']['name'][0])) {
        $uploadDir = 'uploads/evidence/'; 
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $ev_stmt = $conn->prepare("INSERT INTO CrimeEvidence (report_id, file_path, file_type) VALUES (?, ?, ?)");
        for ($i = 0; $i < count($_FILES['evidence']['name']); $i++) {
            if ($_FILES['evidence']['error'][$i] === 0) {
                $fileExt = strtolower(pathinfo($_FILES['evidence']['name'][$i], PATHINFO_EXTENSION));
                $targetPath = $uploadDir . $report_id . '_' . uniqid() . '.' . $fileExt;
                $mimeType = mime_content_type($_FILES['evidence']['tmp_name'][$i]);
                $fileTypeDB = (strpos($mimeType, 'image') !== false) ? 'Image' : ((strpos($mimeType, 'video') !== false) ? 'Video' : 'File');
                if (move_uploaded_file($_FILES['evidence']['tmp_name'][$i], $targetPath)) {
                    $ev_stmt->bind_param("iss", $report_id, $targetPath, $fileTypeDB);
                    $ev_stmt->execute();
                }
            }
        }
        $ev_stmt->close();
    }

    // --- ৭. পুলিশ অফিশিয়াল রেকর্ড (Crime Table) ---
    if ($user_role == 'Police' && $department_id) {
        $crime_stmt = $conn->prepare("INSERT INTO Crime (crime_date, crime_time, description, status, crime_type_id, location_id, department_id) VALUES (CURDATE(), CURTIME(), ?, 'Open', ?, ?, ?)");
        $crime_stmt->bind_param("siii", $description, $crime_type_id, $location_id, $department_id);
        $crime_stmt->execute();
        $crime_stmt->close();
    }

    $conn->commit();
    echo "Report submitted successfully! Credibility Score: " . $final_score . "/10";

} catch (Exception $e) {
    $conn->rollback();
    echo "Error: " . $e->getMessage();
}

$conn->close();
?>