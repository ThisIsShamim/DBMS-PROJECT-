<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* Modal/Card Design */
    .profile-card {
        background-color: #e9eef6; /* গুগলের মতো হালকা নীল-ধূসর ব্যাকগ্রাউন্ড */
        width: 380px;
        padding: 20px;
        border-radius: 28px;
        font-family: 'Inter', sans-serif;
        text-align: center;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        position: absolute; /* ম্যাপের উপরে ভাসমান রাখার জন্য */
        top: 60px; /* আপনার প্রয়োজন মতো অ্যাডজাস্ট করুন */
        right: 20px; /* ডান দিকে রাখার জন্য */
        z-index: 1000;
        display: none; /* শুরুতে লুকানো থাকবে, জাভাস্ক্রিপ্ট দিয়ে দেখাতে হবে */
    }

    /* Close Button */
    .close-btn {
        position: absolute;
        top: 15px;
        right: 15px;
        background: none;
        border: none;
        font-size: 20px;
        cursor: pointer;
        color: #444746;
        padding: 5px;
    }

    /* Email Section */
    .user-email {
        font-size: 14px;
        font-weight: 500;
        color: #1f1f1f;
        margin-top: 15px;
    }
    .managed-by {
        font-size: 12px;
        color: #444746;
        margin-bottom: 20px;
    }

    /* Profile Image Section */
    .profile-pic-container {
        position: relative;
        display: inline-block;
        margin-bottom: 10px;
    }
    .profile-pic {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
    }
    .camera-icon {
        position: absolute;
        bottom: 0;
        right: 0;
        background: white;
        border-radius: 50%;
        padding: 5px;
        font-size: 14px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        color: #444746;
        cursor: pointer;
    }

    /* Greeting */
    .greeting {
        font-size: 22px;
        font-weight: 400;
        color: #1f1f1f;
        margin-bottom: 20px;
    }

    /* Manage Account Button */
    .manage-btn {
        background: transparent;
        border: 1px solid #747775;
        border-radius: 100px;
        padding: 10px 24px;
        color: #0b57d0;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        margin-bottom: 25px;
        transition: background 0.2s;
    }
    .manage-btn:hover {
        background: rgba(11, 87, 208, 0.08);
    }

    /* Action Buttons (Add Account / Sign Out) */
    .action-row {
        display: flex;
        justify-content: space-between;
        background: #f7f9fc;
        border-radius: 10px; /* পুরা রো-এর জন্য */
        overflow: hidden;
    }
    
    .action-box {
        background: #ffffff;
        flex: 1;
        margin: 0 5px;
        padding: 15px;
        border-radius: 15px; /* কার্ডের মতো শেপ */
        text-decoration: none;
        color: #1f1f1f;
        font-size: 14px;
        font-weight: 500;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: background 0.2s;
        border: none; /* ডিফল্ট বর্ডার রিমুভ */
    }
    .action-box:hover {
        background-color: #f0f4f8;
    }
    
    /* Footer */
    .card-footer {
        margin-top: 20px;
        font-size: 12px;
        color: #444746;
    }
    .card-footer a {
        color: #444746;
        text-decoration: none;
    }
</style>

<div class="profile-card" id="userProfileCard">
    <button class="close-btn" onclick="toggleProfile()"><i class="fa-solid fa-xmark"></i></button>
    
    <p class="user-email">
        <?= isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email']) : 'user@example.com' ?>
    </p>
    <p class="managed-by">CrimeSafe User</p>

    <div class="profile-pic-container">
        <img src="https://ui-avatars.com/api/?name=<?= isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User' ?>&background=random" class="profile-pic" alt="Profile">
        <div class="camera-icon"><i class="fa-solid fa-camera"></i></div>
    </div>

    <h2 class="greeting">Hi, <?= isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'User' ?>!</h2>

    <button class="manage-btn">Manage your Account</button>

    <div class="action-row">
        <a href="#" class="action-box" style="border-top-left-radius: 20px; border-bottom-left-radius: 20px;">
            <i class="fa-solid fa-plus"></i> Add account
        </a>
        
        <a href="logout.php" class="action-box" style="border-top-right-radius: 20px; border-bottom-right-radius: 20px;">
            <i class="fa-solid fa-arrow-right-from-bracket"></i> Sign out
        </a>
    </div>

    <div class="card-footer">
        <a href="#">Privacy Policy</a> • <a href="#">Terms of Service</a>
    </div>
</div>

<script>
    // এই ফাংশনটি কল করলে কার্ডটি দেখাবে বা লুকাবে
    function toggleProfile() {
        var card = document.getElementById("userProfileCard");
        if (card.style.display === "none" || card.style.display === "") {
            card.style.display = "block";
        } else {
            card.style.display = "none";
        }
    }
</script>