<?php
session_start();

// ডাটাবেস কানেকশন
$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// চেক করা হচ্ছে ইউজার পুলিশ কিনা (সিকিউরিটি)
// আপনার সেশনে রোলের নাম যা দেওয়া আছে তা ব্যবহার করবেন (যেমন: 'Police' বা 'admin')
if (!isset($_SESSION['user_id']) /* || $_SESSION['role'] != 'Police' */) {
    echo "Unauthorized Access";
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['report_id'])) {
    
    $report_id = intval($_POST['report_id']);
    $new_status = 'Verified';

    // কুয়েরি: নির্দিষ্ট report_id এর স্ট্যাটাস 'Verified' করা
    $stmt = $conn->prepare("UPDATE UserCrimeReport SET report_status = ? WHERE report_id = ?");
    $stmt->bind_param("si", $new_status, $report_id);

    if ($stmt->execute()) {
        echo "Report verified successfully!";
    } else {
        echo "Error updating record: " . $conn->error;
    }

    $stmt->close();
}

$conn->close();
?>