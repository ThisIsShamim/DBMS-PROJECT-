<?php
session_start();
require 'db_connection.php'; // আপনার ডাটাবেস কানেকশন ফাইল

// ইউজার লগইন আছে কিনা চেক করা
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// যদি ইউজার "Complete Verification" বাটনে ক্লিক করে
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['finish_verification'])) {

    // Transaction শুরু করা (যাতে দুটি টেবিল একসাথে আপডেট হয়, অথবা কোনোটাই না হয়)
    $conn->begin_transaction();

    try {
        // ১. UserVerification টেবিলে স্ট্যাটাস আপডেট করা (Pending হিসেবে সাবমিট হবে)
        $sql_verify = "UPDATE UserVerification 
                       SET verification_status = 'Pending', 
                           current_step = 5 
                       WHERE user_id = ?";
        $stmt1 = $conn->prepare($sql_verify);
        $stmt1->bind_param("i", $user_id);
        $stmt1->execute();
        $stmt1->close();

        // ২. User টেবিলে Trust Score আপডেট করা (১০ পয়েন্ট যোগ করা)
        // এখানে আমরা ১০ সেট করছি। আপনি চাইলে আগের স্কোরের সাথে যোগ করতে পারেন: trust_score = trust_score + 10
        $sql_user = "UPDATE User 
                     SET trust_score = 10 
                     WHERE user_id = ?";
        $stmt2 = $conn->prepare($sql_user);
        $stmt2->bind_param("i", $user_id);
        $stmt2->execute();
        $stmt2->close();

        // সব ঠিক থাকলে ডাটাবেসে সেভ করা
        $conn->commit();

        // সফল হওয়ার পর ড্যাশবোর্ডে রিডাইরেক্ট
        echo "<script>
                alert('Verification Submitted Successfully! Your Trust Score is now 10.');
                window.location.href = 'index.php';
              </script>";
        exit();

    } catch (Exception $e) {
        // কোনো সমস্যা হলে রোলব্যাক করা (আগের অবস্থায় ফিরে যাওয়া)
        $conn->rollback();
        echo "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Profile Verification</title>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        :root {
            --primary-green: #10b981;
            --primary-dark: #059669;
            --primary-blue: #3b82f6;
            --bg-page: #f0fdf4;
            --bg-card: #ffffff;
            --text-dark: #1f2937;
            --text-gray: #6b7280;
            --border-color: #e5e7eb;
            --input-bg: #f3f4f6;
            --radius: 12px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background-color: var(--bg-page); padding: 20px; color: var(--text-dark); min-height: 100vh; display: flex; flex-direction: column; align-items: center; }

        /* Top Nav */
        .top-nav { width: 100%; max-width: 800px; display: flex; justify-content: space-between; margin-bottom: 20px; font-size: 14px; color: var(--text-gray); }
        .top-nav a { text-decoration: none; color: var(--text-gray); display: flex; align-items: center; gap: 5px; cursor: pointer;}
        .top-nav .secure-badge { color: var(--text-dark); font-weight: 600; display: flex; align-items: center; gap: 5px; }

        /* Main Card */
        .main-card { background: var(--bg-card); width: 100%; max-width: 800px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.04); padding: 30px; margin-bottom: 20px; transition: height 0.3s ease; }

        /* Header & Status */
        .header-flex { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; }
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; display: flex; align-items: center; gap: 5px; background: #f3f4f6; color: var(--text-gray); }
        .status-verified { background: #eff6ff; color: #2563eb; border: 1px solid #dbeafe; }

        /* Progress Bar */
        .progress-container { margin-bottom: 25px; }
        .progress-label { display: flex; justify-content: space-between; font-size: 12px; color: var(--text-gray); margin-bottom: 8px; }
        .progress-bar-bg { height: 8px; background: #e5e7eb; border-radius: 4px; width: 100%; overflow: hidden; }
        .progress-fill { height: 100%; background: var(--text-dark); width: 0%; border-radius: 4px; transition: width 0.5s ease; }
        .progress-fill.green { background: var(--primary-green); }

        /* Steps Tabs */
        .steps-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 30px; }
        .step-box { border: 1px solid var(--border-color); border-radius: var(--radius); padding: 15px; display: flex; flex-direction: column; gap: 5px; cursor: default; transition: 0.3s; position: relative; overflow: hidden; }
        .step-box i { font-size: 20px; color: var(--text-gray); margin-bottom: 5px; }
        .step-box span { font-size: 13px; font-weight: 600; color: var(--text-dark); }
        .step-check { position: absolute; top: 10px; right: 10px; color: var(--primary-green); display: none; }

        .step-box.active { border-color: var(--primary-blue); background: #eff6ff; }
        .step-box.active i { color: var(--primary-blue); }
        .step-box.active-green { border-color: var(--primary-green); background: #f0fdf4; }
        .step-box.active-green i { color: var(--primary-green); }
        
        .step-box.completed { border-color: var(--primary-green); background: #f0fdf4; }
        .step-box.completed i { color: var(--primary-green); }
        .step-box.completed .step-check { display: block; }

        /* Sections */
        .section-content { display: none; animation: fadeIn 0.4s ease; }
        .section-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        /* Forms */
        .form-section-title { display: flex; align-items: center; gap: 12px; margin-bottom: 5px; }
        .icon-circle { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .icon-circle.green { background: #dcfce7; color: var(--primary-green); }

        .form-group { margin-bottom: 15px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: var(--text-dark); }
        .form-input, .form-select { width: 100%; padding: 12px; background: var(--input-bg); border: 1px solid transparent; border-radius: var(--radius); font-size: 14px; color: var(--text-dark); outline: none; transition: 0.2s; }
        .form-input:focus, .form-select:focus { background: white; border-color: var(--primary-green); }

        /* ID Radio Grid */
        .id-type-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 20px; }
        .id-radio { display: none; }
        .id-card-label { border: 1px solid var(--border-color); border-radius: var(--radius); padding: 15px; text-align: center; cursor: pointer; transition: 0.2s; background: white; display: block; }
        .id-card-label i { font-size: 24px; color: var(--text-gray); margin-bottom: 5px; display: block;}
        .id-card-label span { font-size: 13px; font-weight: 600; }
        .id-radio:checked + .id-card-label { border-color: var(--primary-green); background: #f0fdf4; color: var(--primary-green); }
        .id-radio:checked + .id-card-label i { color: var(--primary-green); }

        /* Upload */
        .upload-area { border: 2px dashed var(--border-color); border-radius: var(--radius); padding: 30px; text-align: center; cursor: pointer; margin-bottom: 20px; transition: 0.2s; display: block; }
        .upload-area:hover { border-color: var(--primary-green); background: #f9fafb; }
        .upload-text { font-size: 14px; color: var(--text-dark); font-weight: 600; margin-top: 10px; }

        /* Buttons */
        .input-group { display: flex; gap: 10px; }
        .btn-action { padding: 14px 20px; border-radius: var(--radius); font-size: 14px; font-weight: 600; cursor: pointer; border: none; transition: 0.2s; width: 100%; }
        .btn-green { background: var(--primary-green); color: white; }
        .btn-green:hover { background: var(--primary-dark); }
        .btn-disabled { background: #9ca3af; color: white; cursor: not-allowed; width: auto; }

        /* OTP */
        .otp-container { display: flex; gap: 10px; justify-content: center; margin: 20px 0; }
        .otp-input { width: 50px; height: 50px; text-align: center; font-size: 20px; border: 1px solid #d1d5db; border-radius: 8px; background: #f9fafb; outline: none; }
        .otp-input:focus { border-color: var(--primary-green); background: white; }

        /* Photo */
        .photo-area { text-align: center; padding: 20px; }
        .camera-circle { width: 80px; height: 80px; background: #dcfce7; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 20px; color: var(--primary-green); font-size: 32px; }
        #preview-container { display: none; margin-top: 20px; }
        #preview-image { width: 100%; border-radius: 12px; max-height: 300px; object-fit: cover; border: 1px solid #e5e7eb; }

        /* Toast */
        .toast { position: fixed; bottom: 30px; right: 30px; background: white; padding: 15px 20px; border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 10px; transform: translateY(100px); opacity: 0; transition: 0.3s; z-index: 1000; border-left: 4px solid var(--primary-green); }
        .toast.show { transform: translateY(0); opacity: 1; }
        .toast i { color: var(--primary-green); font-size: 18px; }

        .security-footer { background: #ecfdf5; border: 1px solid #d1fae5; padding: 15px; border-radius: 12px; display: flex; gap: 12px; width: 100%; max-width: 800px; margin-top: auto; }
    </style>
</head>

<form id="completion-form" method="POST" action="">
    <input type="hidden" name="finish_verification" value="1">
</form>

<body>

    <div class="top-nav">
    <a href="index.php" style="cursor: pointer; text-decoration: none;">
        <i class="ph ph-arrow-left"></i> Back to Dashboard
    </a>
    <div class="secure-badge"><i class="ph ph-shield-check"></i> Profile Verification</div>
</div>
    <div class="main-card">
        
        <div class="header-flex">
            <div>
                <h2 style="font-size: 18px; margin-bottom: 5px;">Verification Status</h2>
                <p style="font-size: 13px; color: var(--text-gray);">Complete all steps to become verified</p>
            </div>
            <div class="status-badge" id="status-badge">
                <i class="ph ph-warning-circle"></i> Not Verified
            </div>
        </div>

        <div class="progress-container">
            <div class="progress-label">
                <span>Verification Progress</span>
                <span id="progress-text" style="color: var(--primary-green); font-weight:bold;">0%</span>
            </div>
            <div class="progress-bar-bg">
                <div class="progress-fill" id="progress-bar"></div>
            </div>
        </div>

        <div class="steps-grid">
            <div class="step-box active" id="tab-1"><i class="ph ph-user"></i><span>Personal</span><i class="ph ph-check-circle step-check"></i></div>
            <div class="step-box" id="tab-2"><i class="ph ph-device-mobile"></i><span>Mobile</span><i class="ph ph-check-circle step-check"></i></div>
            <div class="step-box" id="tab-3"><i class="ph ph-envelope"></i><span>Email</span><i class="ph ph-check-circle step-check"></i></div>
            <div class="step-box" id="tab-4"><i class="ph ph-camera"></i><span>Photo</span><i class="ph ph-check-circle step-check"></i></div>
        </div>

        <div id="section-personal" class="section-content active">
            <div class="form-section-title">
                <div class="icon-circle green"><i class="ph ph-user"></i></div>
                <div><h3>Personal Information</h3><p style="font-size: 12px; color: var(--text-gray);">Verify your identity</p></div>
            </div>
            <hr style="border: 0; border-top: 1px solid #eee; margin: 15px 0 20px 0;">

            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input type="text" id="input_full_name" class="form-input" placeholder="Full name as per ID">
            </div>

            <div class="form-group">
                <label class="form-label">Address & District *</label>
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px;">
                    <input type="text" id="input_address" class="form-input" placeholder="House, Road, Area">
                    <select id="input_district" class="form-select">
                        <option value="Dhaka">Dhaka</option>
                        <option value="Chittagong">Chittagong</option>
                        <option value="Sylhet">Sylhet</option>
                        <option value="Rajshahi">Rajshahi</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Select ID Type *</label>
                <div class="id-type-grid">
                    <label>
                        <input type="radio" name="id_type" value="nid" checked class="id-radio">
                        <div class="id-card-label"><i class="ph ph-identification-card"></i> <span>NID Card</span></div>
                    </label>
                    <label>
                        <input type="radio" name="id_type" value="student" class="id-radio">
                        <div class="id-card-label"><i class="ph ph-student"></i> <span>Student ID</span></div>
                    </label>
                    <label>
                        <input type="radio" name="id_type" value="job" class="id-radio">
                        <div class="id-card-label"><i class="ph ph-briefcase"></i> <span>Job ID</span></div>
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">ID Number *</label>
                <input type="text" id="input_id_number" class="form-input" placeholder="Enter ID number">
            </div>

            <label class="form-label">Upload ID Card *</label>
            <label class="upload-area">
                <i class="ph ph-upload-simple" style="font-size: 32px; color: #9ca3af;"></i>
                <div class="upload-text">Click to upload ID Card</div>
                <div style="font-size: 12px; color: #9ca3af;">JPG/PNG (Max 5MB)</div>
                <input type="file" id="input_id_file" style="display: none;">
            </label>

            <button class="btn-action btn-green" onclick="submitPersonalInfo()">Continue to Mobile Verification</button>
        </div>

        <div id="section-mobile" class="section-content">
            <div class="form-section-title">
                <div class="icon-circle green"><i class="ph ph-device-mobile"></i></div>
                <div><h3>Mobile Verification</h3><p style="font-size: 12px; color: var(--text-gray);">Verify mobile number</p></div>
            </div>
            <hr style="border: 0; border-top: 1px solid #eee; margin: 15px 0 20px 0;">

            <div id="mobile-step-input">
                <div class="form-group">
                    <label class="form-label">Mobile Number *</label>
                    <div class="input-group">
                        <input type="text" id="mobile-input" class="form-input" placeholder="01XXXXXXXXX">
                        <button class="btn-action btn-green" style="width: auto;" onclick="sendMobileOTP()">Send OTP</button>
                    </div>
                </div>
            </div>

            <div id="mobile-step-otp" style="display: none;">
                <p style="font-size: 13px; font-weight: 600; text-align: center;">Enter 6-Digit OTP</p>
                <div class="otp-container">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                </div>
                <button class="btn-action btn-green" onclick="verifyMobile()">Verify Mobile Number</button>
            </div>
        </div>

        <div id="section-email" class="section-content">
            <div class="form-section-title">
                <div class="icon-circle green"><i class="ph ph-envelope-simple"></i></div>
                <div><h3>Email Verification</h3><p style="font-size: 12px; color: var(--text-gray);">Verify email address</p></div>
            </div>
            <hr style="border: 0; border-top: 1px solid #eee; margin: 15px 0 20px 0;">

             <div id="email-step-input">
                <div class="form-group">
                    <label class="form-label">Email Address *</label>
                    <div class="input-group">
                        <input type="email" id="email-input" class="form-input" placeholder="your.email@example.com">
                        <button class="btn-action btn-green" style="width: auto;" onclick="sendEmailOTP()">Send Code</button>
                    </div>
                </div>
            </div>

            <div id="email-step-otp" style="display: none;">
                <p style="font-size: 13px; font-weight: 600; text-align: center;">Enter 6-Digit Code</p>
                <div class="otp-container">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                    <input type="text" class="otp-input" maxlength="1" oninput="focusNext(this)">
                </div>
                <button class="btn-action btn-green" onclick="verifyEmail()">Verify Email Address</button>
            </div>
        </div>

        <div id="section-photo" class="section-content">
            <div class="form-section-title">
                <div class="icon-circle green"><i class="ph ph-camera"></i></div>
                <div><h3>Photo Verification</h3><p style="font-size: 12px; color: var(--text-gray);">Verify with a photo</p></div>
            </div>
            <hr style="border: 0; border-top: 1px solid #eee; margin: 15px 0 20px 0;">

            <div class="photo-area">
                <div id="photo-actions">
                    <div class="camera-circle"><i class="ph ph-camera"></i></div>
                    <label class="upload-area" for="photo-upload">
                        <i class="ph ph-upload-simple" style="font-size: 24px; color: #9ca3af;"></i>
                        <div style="font-weight: 600; font-size: 14px; margin-top: 10px;">Click to upload your photo</div>
                        <input type="file" id="photo-upload" accept="image/*" style="display: none;" onchange="previewPhoto(this)">
                    </label>
                </div>

                <div id="preview-container">
                    <img id="preview-image" src="" alt="Preview">
                    <button class="btn-action btn-green" style="margin-top: 15px;" onclick="completeAll()">
                        <i class="ph ph-check-circle"></i> Complete Verification
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="security-footer">
        <i class="ph ph-lock-key"></i>
        <div class="security-text"><h4>Secure</h4><p>Data encrypted & stored securely.</p></div>
    </div>

    <div class="toast" id="toast"><i class="ph ph-check-circle-fill"></i><span id="toast-msg">Success!</span></div>



    <script>

        
       async function sendData(formData) {
    try {
        const response = await fetch('process_verification.php', {
            method: 'POST',
            body: formData
        });

        // রেসপন্স টেক্সট আকারে আগে নিবো
        const text = await response.text();
        
        // এখন জেসন পার্স করার চেষ্টা করবো
        try {
            const json = JSON.parse(text);
            return json;
        } catch (err) {
            // যদি জেসন না হয় (মানে পিএইচপি এরর দিয়েছে), তাহলে কনসোলে দেখাবে
            console.error("Server Error (Not JSON):", text);
            return { status: false, message: "Server Error. Check Console (F12)." };
        }

    } catch (error) {
        console.error('Network Error:', error);
        return { status: false, message: "Network error occurred" };
    }
}
        function showToast(msg) {
            const t = document.getElementById('toast');
            document.getElementById('toast-msg').innerText = msg;
            t.classList.add('show');
            setTimeout(() => t.classList.remove('show'), 3000);
        }
        function updateProgress(p) {
            document.getElementById('progress-bar').style.width = p + '%';
            document.getElementById('progress-text').innerText = p + '%';
            if(p===100) document.getElementById('progress-bar').classList.add('green');
        }
        function markTab(id) { document.getElementById(id).classList.add('completed'); document.getElementById(id).classList.remove('active', 'active-green'); }
        function switchSec(id) { document.querySelectorAll('.section-content').forEach(el => el.classList.remove('active')); document.getElementById(id).classList.add('active'); }
        function focusNext(el) { if (el.value.length === 1 && el.nextElementSibling) el.nextElementSibling.focus(); }

        // --- STEP 1: Personal ---
        async function submitPersonalInfo() {
            let fd = new FormData();
            fd.append('action', 'save_personal_info');
            fd.append('full_name', document.getElementById('input_full_name').value);
            fd.append('address', document.getElementById('input_address').value);
            fd.append('district', document.getElementById('input_district').value);
            fd.append('id_type', document.querySelector('input[name="id_type"]:checked').value);
            fd.append('id_number', document.getElementById('input_id_number').value);
            
            const file = document.getElementById('input_id_file').files[0];
            if(file) fd.append('id_file', file);
            else { showToast('Please upload ID file'); return; }

            const res = await sendData(fd);
            if(res.status) {
                showToast('Saved!');
                markTab('tab-1'); document.getElementById('tab-2').classList.add('active-green');
                updateProgress(25); switchSec('section-mobile');
                document.getElementById('status-badge').innerHTML = '<i class="ph ph-dots-three-circle"></i> In Progress';
            } else { showToast(res.message); }
        }

        // --- STEP 2: Mobile ---
        async function sendMobileOTP() {
            let val = document.getElementById('mobile-input').value;
            if(!val) return showToast('Enter Mobile Number');
            let fd = new FormData(); fd.append('action', 'send_otp'); fd.append('type', 'mobile'); fd.append('value', val);
            const res = await sendData(fd);
            if(res.status) {
                console.log("MOBILE OTP:", res.debug_otp); // Check Console
                showToast('OTP Sent! Check Console');
                document.getElementById('mobile-step-input').style.display='none';
                document.getElementById('mobile-step-otp').style.display='block';
            }
        }
        async function verifyMobile() {
            let otp = ""; document.querySelectorAll('#mobile-step-otp .otp-input').forEach(i => otp += i.value);
            let fd = new FormData(); fd.append('action', 'verify_otp'); fd.append('type', 'mobile'); fd.append('otp_code', otp);
            const res = await sendData(fd);
            if(res.status) {
                showToast('Mobile Verified!');
                markTab('tab-2'); document.getElementById('tab-3').classList.add('active');
                updateProgress(50); switchSec('section-email');
            } else { showToast(res.message); }
        }

        // --- STEP 3: Email ---
        async function sendEmailOTP() {
            let val = document.getElementById('email-input').value;
            if(!val) return showToast('Enter Email');
            let fd = new FormData(); fd.append('action', 'send_otp'); fd.append('type', 'email'); fd.append('value', val);
            const res = await sendData(fd);
            if(res.status) {
                console.log("EMAIL OTP:", res.debug_otp); // Check Console
                showToast('Code Sent! Check Console');
                document.getElementById('email-step-input').style.display='none';
                document.getElementById('email-step-otp').style.display='block';
            }
        }
        async function verifyEmail() {
            let otp = ""; document.querySelectorAll('#email-step-otp .otp-input').forEach(i => otp += i.value);
            let fd = new FormData(); fd.append('action', 'verify_otp'); fd.append('type', 'email'); fd.append('otp_code', otp);
            const res = await sendData(fd);
            if(res.status) {
                showToast('Email Verified!');
                markTab('tab-3'); document.getElementById('tab-4').classList.add('active');
                updateProgress(75); switchSec('section-photo');
            } else { showToast(res.message); }
        }

        // --- STEP 4: Photo ---
        function previewPhoto(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview-image').src = e.target.result;
                    document.getElementById('photo-actions').style.display = 'none';
                    document.getElementById('preview-container').style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    async function completeAll() {
    const file = document.getElementById('photo-upload').files[0];
    
    // ছবি সিলেক্ট না করলে অ্যালার্ট দিবে
    if(!file) return showToast('Please select a photo first');

    // ১. প্রথমে ছবি আপলোড করার জন্য AJAX রিকোয়েস্ট
    let fd = new FormData(); 
    fd.append('action', 'save_photo'); 
    fd.append('photo', file);

    // লোডিং দেখানোর জন্য বাটন ডিসএবল করতে পারেন (অপশনাল)
    showToast('Uploading and Verifying...');

    const res = await sendData(fd); // process_verification.php তে পাঠাবে

    if(res.status) {
        // ২. যদি ছবি আপলোড সফল হয়, তখন ডাটাবেস আপডেট করার জন্য ফর্ম সাবমিট হবে
        updateProgress(100); 
        markTab('tab-4'); 
        
        // এখানে উপরের PHP কোডটি ট্রিগার করা হচ্ছে
        document.getElementById('completion-form').submit();
        
    } else { 
        showToast('Upload failed: ' + res.message); 
    }
}
    </script>
</body>
</html>