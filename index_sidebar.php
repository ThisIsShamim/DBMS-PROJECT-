<?php
// ডাটাবেস কানেকশন চেক করা (যদি index.php তে না থাকে)
if (!isset($conn)) {
    $conn = new mysqli("localhost", "root", "", "crime_alert_map_01");
    if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);
}

// সেশন স্টার্ট না থাকলে করে নেওয়া
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$curr_user_id = $_SESSION['user_id'] ?? "";
$display_name = "Guest User";
$user_role = "Public";

// যদি ইউজার লগইন করা থাকে
if (!empty($curr_user_id)) {
    // ১. সাধারণ ইউজারের নাম এবং রোল আনা
    $stmt = $conn->prepare("SELECT name, role FROM User WHERE user_id = ?");
    $stmt->bind_param("i", $curr_user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $db_name = $row['name'];
        $user_role = $row['role'];

        // ২. যদি পুলিশ হয়, তাহলে ডিপার্টমেন্টের নামও নিয়ে আসা
        if ($user_role === 'Police') {
            $pol_stmt = $conn->prepare("
                SELECT pd.department_name 
                FROM PoliceOfficer po
                JOIN PoliceDepartment pd ON po.department_id = pd.department_id
                WHERE po.user_id = ?
            ");
            $pol_stmt->bind_param("i", $curr_user_id);
            $pol_stmt->execute();
            $pol_res = $pol_stmt->get_result();

            if ($pol_row = $pol_res->fetch_assoc()) {
                $display_name = htmlspecialchars($db_name) . " <br><small style='color:#666; font-size:12px;'>(" . htmlspecialchars($pol_row['department_name']) . ")</small>";
            } else {
                $display_name = htmlspecialchars($db_name) . " (Police)";
            }
        } else {
            $display_name = htmlspecialchars($db_name);
        }
    }
}

// ✅ লজিক: পুলিশ হলে ম্যানেজমেন্ট পেজ, পাবলিক হলে ভিউ পেজ
$wanted_link = ($user_role === 'Police' || $user_role === 'Admin') ? 'wanted_list.php' : 'public_wanted_list.php';
?>

<style>
    /* --- SIDEBAR CSS --- */
    .menu-btn {
        position: absolute; top: 15px; left: 15px; z-index: 1000;
        background: white; width: 48px; height: 48px; border-radius: 8px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center;
        cursor: pointer; font-size: 20px; color: #5f6368; transition: background 0.2s;
    }
    .menu-btn:hover { background: #f1f3f4; }

    .left-sidebar {
        position: fixed; top: 0; left: -320px; width: 280px; height: 100%;
        background: white; z-index: 2100; box-shadow: 4px 0 15px rgba(0,0,0,0.15);
        transition: left 0.3s cubic-bezier(0.4, 0.0, 0.2, 1); display: flex; flex-direction: column;
    }
    .left-sidebar.active { left: 0; }

    .ls-header { background-color: white; padding: 20px; border-bottom: 1px solid #ddd; }
    .ls-brand { font-size: 22px; font-weight: bold; color: #1a73e8; display: flex; align-items: center; gap: 10px; }
    .ls-user { margin-top: 5px; font-size: 15px; font-weight: 500; color: #333; line-height: 1.4; }
    .ls-close { position: absolute; top: 15px; right: 15px; font-size: 24px; cursor: pointer; color: #5f6368; }

    .ls-menu { list-style: none; padding: 10px 0; margin: 0; }
    .ls-menu li a {
        display: flex; align-items: center; gap: 20px; padding: 12px 25px;
        color: #3c4043; text-decoration: none; font-size: 15px; font-weight: 500; transition: background 0.2s;
    }
    .ls-menu li a:hover { background: #f5f8fd; color: #1a73e8; }
    .ls-menu li a i { width: 24px; text-align: center; font-size: 18px; color: #70757a; }
    .ls-menu li a:hover i { color: #1a73e8; }

    .overlay {
        display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.4); z-index: 2050;
    }
    .overlay.active { display: block; }
</style>

<div id="overlay" class="overlay"></div>

<div id="menuToggle" class="menu-btn" title="Menu">
    <i class="fa-solid fa-bars"></i>
</div>

<div id="leftSidebar" class="left-sidebar">
    <div class="ls-header">
        <span id="closeLeftSidebar" class="ls-close">&times;</span>
        <div class="ls-brand">
            <i class="fa-solid fa-shield-halved" style="color: #d93025;"></i> CrimeSafe
        </div>
        
        <div class="ls-user">
            <?php if(!empty($curr_user_id)): ?>
                Hello, <br>
                <?= $display_name ?>
            <?php else: ?>
                Guest User
            <?php endif; ?>
        </div>
    </div>

    <ul class="ls-menu">
       <li><a href="safest_route/index.html"><i class="fa-solid fa-diamond-turn-right"></i> Safest Route</a></li>
        <li><a href="verification.php"><i class="fa-regular fa-user"></i> Verify Profile</a></li>
        
        <li><a href="Crime_feed.php"><i class="fa-solid fa-layer-group"></i> Crime Feed</a></li>

        <li>
            <a href="<?= $wanted_link ?>" style="color: #d93025; font-weight: bold;">
                <i class="fa-solid fa-user-secret"></i> Wanted List
            </a>
        </li>
        <?php if($user_role === 'Police' || $user_role === 'Admin'): ?>
            <li><a href="police_dashboard.php"><i class="fa-solid fa-user-shield"></i> Dashboard</a></li>
        <?php endif; ?>

        <li style="border-top: 1px solid #eee; margin-top: 5px; padding-top: 5px;">
            <a href="#" onclick="alert('Settings page coming soon!')"><i class="fa-solid fa-gear"></i> Settings</a>
        </li>
        <li>
    <a href="filter_index.php" id="checkAreaSafetyBtn">
        <i class="fa-solid fa-shield-virus"></i> filter 
    </a>
</li>
        <li><a href="#" onclick="alert('Help & Feedback')"><i class="fa-regular fa-circle-question"></i> Help & Feedback</a></li>

        <?php if(!empty($curr_user_id)): ?>
            <li>
                <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');" style="color: #d93025;">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </li>
        <?php else: ?>
            <li>
                <a href="login_page.php" style="color: #1a73e8;">
                    <i class="fa-solid fa-right-to-bracket"></i> Login
                </a>
            </li>
        <?php endif; ?>
    </ul>
</div>

<script>
    // --- SIDEBAR JS LOGIC ---
    document.addEventListener("DOMContentLoaded", function() {
        const leftSidebar = document.getElementById('leftSidebar');
        const menuToggle = document.getElementById('menuToggle');
        const closeLeftSidebar = document.getElementById('closeLeftSidebar');
        const overlay = document.getElementById('overlay');

        function openLeftMenu() {
            leftSidebar.classList.add('active');
            overlay.classList.add('active');
        }
        function closeLeftMenu() {
            leftSidebar.classList.remove('active');
            overlay.classList.remove('active');
        }

        if(menuToggle) menuToggle.addEventListener('click', openLeftMenu);
        if(closeLeftSidebar) closeLeftSidebar.addEventListener('click', closeLeftMenu);
        if(overlay) overlay.addEventListener('click', closeLeftMenu);
    });
</script>