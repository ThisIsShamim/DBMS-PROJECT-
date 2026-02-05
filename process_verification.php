<?php
date_default_timezone_set('Asia/Dhaka'); // বাংলাদেশের সময় সেট করা হলো

// ১. সব ধরনের এরর ডিসপ্লে অফ করা (যাতে JSON নষ্ট না হয়)
ini_set('display_errors', 0);
error_reporting(0);

// ২. হেডার সেট করা যাতে ব্রাউজার বোঝে এটি JSON
header('Content-Type: application/json; charset=utf-8');

session_start();
include 'db_connect.php'; // আপনার ডাটাবেস কানেকশন ফাইল

$user_id = $_SESSION['user_id'] ?? 1; 
$response = array('status' => false, 'message' => 'Unknown error');

try {
    // ফোল্ডার না থাকলে তৈরি করার চেষ্টা
    if (!file_exists('uploads/ids')) { mkdir('uploads/ids', 0777, true); }
    if (!file_exists('uploads/photos')) { mkdir('uploads/photos', 0777, true); }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        $action = $_POST['action'] ?? '';

        // --- STEP 1: PERSONAL INFO ---
        if ($action == 'save_personal_info') {
            if (empty($_FILES['id_file']['name'])) {
                throw new Exception("Please upload an ID card image.");
            }

            $full_name = $_POST['full_name'] ?? '';
            $address = $_POST['address'] ?? '';
            $district = $_POST['district'] ?? '';
            $id_type = $_POST['id_type'] ?? 'nid';
            $id_number = $_POST['id_number'] ?? '';

            $ext = pathinfo($_FILES['id_file']['name'], PATHINFO_EXTENSION);
            $filename = "nid_" . $user_id . "_" . time() . "." . $ext;
            $target_path = "uploads/ids/" . $filename;

            if (move_uploaded_file($_FILES['id_file']['tmp_name'], $target_path)) {
                $sql = "INSERT INTO UserVerification (user_id, full_name, address, district, id_type, id_number, document_image_path, current_step) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 2)
                        ON DUPLICATE KEY UPDATE 
                        full_name=?, address=?, district=?, id_type=?, id_number=?, document_image_path=?, current_step=2";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("issssssssssss", $user_id, $full_name, $address, $district, $id_type, $id_number, $target_path, $full_name, $address, $district, $id_type, $id_number, $target_path);
                
                if ($stmt->execute()) {
                    $response['status'] = true;
                    $response['message'] = 'Personal info saved successfully';
                } else {
                    throw new Exception("Database Error: " . $stmt->error);
                }
            } else {
                throw new Exception("Failed to move uploaded file. Check folder permissions.");
            }
        }

        // --- STEP 2 & 3: SEND OTP & SAVE NUMBER/EMAIL ---
        elseif ($action == 'send_otp') {
            $type = $_POST['type'];
            $value = $_POST['value']; // মোবাইল নম্বর বা ইমেইল
            $otp = rand(100000, 999999);
            $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

            // ১. OTP টেবিলে কোড সেভ করা
            $stmt = $conn->prepare("INSERT INTO verification_otps (user_id, otp_type, otp_code, expires_at) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $user_id, $type, $otp, $expiry);
            $stmt->execute();

            // ২. [নতুন অংশ] মোবাইল বা ইমেইল মেইন টেবিলে সেভ করা
            if ($type == 'mobile') {
                // মোবাইল নম্বর আপডেট করা হচ্ছে
                $updateStmt = $conn->prepare("UPDATE UserVerification SET mobile_number=? WHERE user_id=?");
                $updateStmt->bind_param("si", $value, $user_id);
                $updateStmt->execute();
            } 
            elseif ($type == 'email') {
                // ইমেইল আপডেট করা হচ্ছে
                $updateStmt = $conn->prepare("UPDATE UserVerification SET email_address=? WHERE user_id=?");
                $updateStmt->bind_param("si", $value, $user_id);
                $updateStmt->execute();
            }

            // Debugging OTP in Console (Production এ মুছে দেবেন)
            $response['status'] = true;
            $response['message'] = 'OTP Sent!';
            $response['debug_otp'] = $otp; 
        }

        // --- VERIFY OTP ---
        elseif ($action == 'verify_otp') {
            $type = $_POST['type'];
            $code = trim($_POST['otp_code']); 
            $current_time = date("Y-m-d H:i:s");

            $stmt = $conn->prepare("SELECT * FROM verification_otps WHERE user_id=? AND otp_type=? AND otp_code=? AND is_used=0 AND expires_at > ? ORDER BY otp_id DESC LIMIT 1");
            $stmt->bind_param("isss", $user_id, $type, $code, $current_time);
            
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                
                // OTP used মার্ক করা
                $conn->query("UPDATE verification_otps SET is_used=1 WHERE otp_id=" . $row['otp_id']);
                
                // ভেরিফাইড স্ট্যাটাস আপডেট করা
                if ($type == 'mobile') {
                    $conn->query("UPDATE UserVerification SET is_mobile_verified=1, current_step=3 WHERE user_id=$user_id");
                } else {
                    $conn->query("UPDATE UserVerification SET is_email_verified=1, current_step=4 WHERE user_id=$user_id");
                }
                $response['status'] = true; 
                $response['message'] = 'Verified Successfully';
            } else {
                // এরর ডিবাগিং
                $debug_check = $conn->query("SELECT * FROM verification_otps WHERE user_id=$user_id AND otp_type='$type' ORDER BY otp_id DESC LIMIT 1")->fetch_assoc();
                
                if (!$debug_check) {
                    throw new Exception("No OTP found for this user.");
                } elseif ($debug_check['otp_code'] !== $code) {
                    throw new Exception("Wrong Code entered.");
                } elseif ($debug_check['expires_at'] <= $current_time) {
                    throw new Exception("OTP Expired.");
                } elseif ($debug_check['is_used'] == 1) {
                    throw new Exception("OTP already used.");
                } else {
                    throw new Exception("Invalid OTP");
                }
            }
        }

        // --- STEP 4: SAVE PHOTO ---
        elseif ($action == 'save_photo') {
            if (empty($_FILES['photo']['name'])) throw new Exception("No photo uploaded");

            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $filename = "live_" . $user_id . "_" . time() . "." . $ext;
            $target_path = "uploads/photos/" . $filename;

            if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_path)) {
                $stmt = $conn->prepare("UPDATE UserVerification SET live_photo_path=?, verification_status='Pending', current_step=5 WHERE user_id=?");
                $stmt->bind_param("si", $target_path, $user_id);
                $stmt->execute();

                $response['status'] = true;
                $response['message'] = 'Verification Completed!';
            } else {
                throw new Exception("Photo upload failed");
            }
        }
    }
} catch (Exception $e) {
    $response['status'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
exit;
?>