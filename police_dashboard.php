<?php
session_start();

// ১. ডাটাবেস কানেকশন
$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ২. সিকিউরিটি চেক (লগিন করা না থাকলে বের করে দিবে)
if (!isset($_SESSION['user_id'])) {
    header("Location: login_page.php"); 
    exit();
}

// মেসেজ দেখানোর জন্য ভেরিয়েবল
$msg = "";
$msg_type = "";
if (isset($_GET['msg']) && $_GET['msg'] == 'success') {
    $msg = "Action completed successfully!";
    $msg_type = "success";
}

// ৩. অ্যাকশন হ্যান্ডলিং (Verify বা Reject বাটনে চাপ দিলে)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    
    $report_id = intval($_POST['report_id']);
    $new_status = $_POST['action']; // 'Verified' or 'Rejected'
    $admin_user_id = $_SESSION['user_id'];

    // ট্রানজেকশন শুরু (যাতে সব কাজ একসাথে হয়, ভুল হলে কিছুই হবে না)
    $conn->begin_transaction();

    try {
        // ক. পুলিশ অফিসারের ডিপার্টমেন্ট আইডি বের করা
        $dept_stmt = $conn->prepare("SELECT department_id FROM PoliceOfficer WHERE user_id = ?");
        $dept_stmt->bind_param("i", $admin_user_id);
        $dept_stmt->execute();
        $dept_result = $dept_stmt->get_result();
        
        $department_id = 1; // ডিফল্ট ১ ধরে নিলাম যদি না পাওয়া যায়
        if ($dept_row = $dept_result->fetch_assoc()) {
            $department_id = $dept_row['department_id'];
        }
        $dept_stmt->close();

        // খ. যদি স্ট্যাটাস 'Verified' হয়
        if ($new_status === 'Verified') {
            
            // ১. UserCrimeReport আপডেট (Score = 10 করে দেওয়া হচ্ছে)
            $update_stmt = $conn->prepare("UPDATE UserCrimeReport 
                                           SET report_status = 'Verified', 
                                               verified_by_dept_id = ?, 
                                               credibility_score = 10 
                                           WHERE report_id = ?");
            $update_stmt->bind_param("ii", $department_id, $report_id);
            $update_stmt->execute();
            $update_stmt->close();

            // ২. রিপোর্ট থেকে তথ্য আনা (Crime টেবিলে পাঠানোর জন্য)
            $fetch_stmt = $conn->prepare("SELECT report_description, report_time, crime_type_id, location_id FROM UserCrimeReport WHERE report_id = ?");
            $fetch_stmt->bind_param("i", $report_id);
            $fetch_stmt->execute();
            $report_data = $fetch_stmt->get_result()->fetch_assoc();
            $fetch_stmt->close();
            
            if ($report_data) {
                // তারিখ এবং সময় আলাদা করা
                $dt = new DateTime($report_data['report_time']);
                $d = $dt->format('Y-m-d'); 
                $t = $dt->format('H:i:s');

                // ৩. মেইন Crime টেবিলে ইনসার্ট করা
                $insert_crime = $conn->prepare("INSERT INTO Crime (crime_date, crime_time, description, status, crime_type_id, location_id, department_id) VALUES (?, ?, ?, 'Open', ?, ?, ?)");
                $insert_crime->bind_param("sssiii", $d, $t, $report_data['report_description'], $report_data['crime_type_id'], $report_data['location_id'], $department_id);
                $insert_crime->execute();
                $insert_crime->close();
            }

        } else {
            // গ. যদি Rejected হয় (শুধুমাত্র স্ট্যাটাস চেঞ্জ, স্কোর বা ক্রাইম টেবিলে যাবে না)
            $update_stmt = $conn->prepare("UPDATE UserCrimeReport SET report_status = ? WHERE report_id = ?");
            $update_stmt->bind_param("si", $new_status, $report_id);
            $update_stmt->execute();
            $update_stmt->close();
        }

        // ঘ. লগ রাখা (অডিট এর জন্য)
        $log_stmt = $conn->prepare("INSERT INTO ReportValidationLog (report_id, validated_by, validation_reason, validator_id) VALUES (?, 'Police', ?, ?)");
        $reason = "Report " . strtolower($new_status) . " by officer ID: " . $admin_user_id;
        $log_stmt->bind_param("isi", $report_id, $reason, $admin_user_id);
        $log_stmt->execute();
        $log_stmt->close();

        // সব ঠিক থাকলে ডাটাবেসে সেভ (Commit)
        $conn->commit();
        
        // পেজ রিফ্রেশ (মেসেজ সহ)
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=success");
        exit();

    } catch (Exception $e) {
        $conn->rollback(); // ভুল হলে আগের অবস্থায় ফিরে যাবে
        $msg = "Error: " . $e->getMessage();
        $msg_type = "error";
    }
}

// ৪. এজেন্সির এরিয়া অনুযায়ী ডাটা ফেচ করা
$admin_user_id = $_SESSION['user_id'];

// ক. লগইন করা অফিসারের ডিপার্টমেন্টের এরিয়া (Jurisdiction) বের করা
$dept_stmt = $conn->prepare("
    SELECT pd.jurisdiction_area 
    FROM PoliceOfficer po
    JOIN PoliceDepartment pd ON po.department_id = pd.department_id 
    WHERE po.user_id = ?
");
$dept_stmt->bind_param("i", $admin_user_id);
$dept_stmt->execute();
$dept_res = $dept_stmt->get_result();
$officer_area = ($row = $dept_res->fetch_assoc()) ? $row['jurisdiction_area'] : "";
$dept_stmt->close();

// খ. এজেন্সির এরিয়া অনুযায়ী ডাটা ফেচ করা
$reports = [];
$pending_count = 0; 
$verified_count = 0;

if (!empty($officer_area)) {
    // jurisdiction_area থেকে এলাকাগুলো আলাদা করা (Bhatara, Satarkul...)
    $area_array = explode(',', $officer_area);
    $area_array = array_map('trim', $area_array); 

    $conditions = [];
    $params = [];
    $types = "";

    foreach ($area_array as $area) {
        if(empty($area)) continue;
        
        // area_name অথবা block_level_address এ ওই নাম আছে কি না চেক করা
        $conditions[] = "(l.area_name LIKE ? OR l.block_level_address LIKE ? OR l.city LIKE ?)";
        
        $search = "%$area%";
        $params[] = $search; 
        $params[] = $search;
        $params[] = $search;
        $types .= "sss";
    }
    
    if (!empty($conditions)) {
        $where_sql = implode(" OR ", $conditions);

        // এখানে আমরা department_id চেক করছি না, শুধু এরিয়া নাম চেক করছি
        $sql = "SELECT r.*, c.crime_name, c.severity_level, l.area_name, l.block_level_address, u.name as reporter_name
                FROM UserCrimeReport r
                INNER JOIN Location l ON r.location_id = l.location_id
                LEFT JOIN CrimeType c ON r.crime_type_id = c.crime_type_id
                LEFT JOIN User u ON r.user_id = u.user_id
                WHERE ($where_sql)
                ORDER BY r.report_time DESC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $reports[] = $row;
            if ($row['report_status'] == 'Pending' || $row['report_status'] == 'Unverified') $pending_count++;
            if ($row['report_status'] == 'Verified') $verified_count++;
        }
        $stmt->close();
    }
}
// Intelligence Count
$intel_res = $conn->query("SELECT COUNT(*) as total FROM WantedTips");
$total_intel = ($intel_res) ? $intel_res->fetch_assoc()['total'] : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Police Dashboard - CrimeSafe</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --sidebar-width: 260px; --primary-color: #0f172a; --accent-color: #22c55e; --bg-color: #f1f5f9; --text-color: #334155; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { display: flex; background-color: var(--bg-color); height: 100vh; overflow: hidden; }
        
        /* Sidebar Styling */
        .sidebar { width: var(--sidebar-width); background-color: var(--primary-color); color: white; display: flex; flex-direction: column; padding: 20px; }
        .logo { font-size: 20px; font-weight: 700; margin-bottom: 40px; display: flex; align-items: center; gap: 10px; }
        .logo i { color: var(--accent-color); }
        .menu-item { text-decoration: none; color: #94a3b8; padding: 12px 15px; border-radius: 8px; margin-bottom: 5px; display: flex; align-items: center; gap: 12px; font-weight: 500; transition: 0.3s; }
        .menu-item:hover, .menu-item.active { background-color: rgba(255,255,255,0.1); color: white; }
        .logout-btn { margin-top: auto; color: #ef4444; }

        /* Main Content Styling */
        .main-content { flex: 1; padding: 30px; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        /* Stats Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); display: flex; align-items: center; justify-content: space-between; transition: 0.3s; cursor: pointer; }
        .card:hover { transform: translateY(-3px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .card-info h3 { font-size: 28px; color: var(--primary-color); }
        .card-icon { width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        
        .bg-blue { background-color: #e0f2fe; color: #0284c7; }
        .bg-yellow { background-color: #fef9c3; color: #ca8a04; }
        .bg-green { background-color: #dcfce7; color: #16a34a; }
        .bg-purple { background-color: #f3e8ff; color: #7e22ce; }

        /* Table Styling */
        .table-container { background: white; border-radius: 12px; padding: 20px; overflow-x: auto; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        th { background-color: #f8fafc; color: #64748b; font-weight: 600; }
        
        /* Badges & Buttons */
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-pending { background: #fef9c3; color: #854d0e; }
        .badge-verified { background: #dcfce7; color: #166534; }
        .badge-rejected { background: #fee2e2; color: #991b1b; }
        
        .btn-action { padding: 6px 12px; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; margin-right: 5px; transition: 0.2s; }
        .btn-verify { background-color: #dcfce7; color: #166534; }
        .btn-verify:hover { background-color: #bbf7d0; }
        .btn-reject { background-color: #fee2e2; color: #991b1b; }
        .btn-reject:hover { background-color: #fecaca; }
        
        .score-badge { font-weight: bold; padding: 4px 8px; border-radius: 4px; display: inline-block; min-width: 40px; text-align: center;}
        
        .alert-box { padding: 15px; margin-bottom: 20px; border-radius: 8px; background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="logo"><i class="fa-solid fa-shield-halved"></i> CrimeSafe Police</div>
        
        <a href="police_dashboard.php" class="menu-item active"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="index.php" class="menu-item"><i class="fa-solid fa-map"></i> Live Map</a>
        <a href="view_wanted_tips.php" class="menu-item"><i class="fa-solid fa-brain"></i> Intelligence Intel</a>
        <a href="wanted_list.php" class="menu-item"><i class="fa-solid fa-user-secret"></i> Wanted Criminals</a>
        <a href="logout.php" class="menu-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h2>Command Center Overview</h2>
            <div class="user-info">
                Officer ID: <?= htmlspecialchars($_SESSION['user_id']) ?> 
                <i class="fa-solid fa-user-shield" style="margin-left: 8px;"></i>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert-box">
                <i class="fa-solid fa-check-circle"></i> <?= $msg ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="card">
                <div class="card-info"><h3><?= $pending_count ?></h3><p>Pending Reports</p></div>
                <div class="card-icon bg-yellow"><i class="fa-solid fa-clock"></i></div>
            </div>
            
            <div class="card" onclick="window.location.href='view_wanted_tips.php'">
                <div class="card-info"><h3><?= $total_intel ?></h3><p>Intelligence Intel</p></div>
                <div class="card-icon bg-purple"><i class="fa-solid fa-bolt"></i></div>
            </div>

            <div class="card">
                <div class="card-info"><h3><?= $verified_count ?></h3><p>Verified Cases</p></div>
                <div class="card-icon bg-green"><i class="fa-solid fa-check-double"></i></div>
            </div>
            
            <div class="card">
                <div class="card-info"><h3><?= count($reports) ?></h3><p>Total Activity</p></div>
                <div class="card-icon bg-blue"><i class="fa-solid fa-list-ul"></i></div>
            </div>
        </div>

        <div class="table-container">
            <div style="font-weight:700; margin-bottom:15px; color:var(--text-color); display:flex; justify-content:space-between;">
                <span>Recent Incident Reports</span>
                <span style="font-size: 12px; color: #64748b;">(Ordered by latest)</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Score</th>
                        <th>Crime Type</th>
                        <th>Description</th>
                        <th>Location</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($reports) > 0): ?>
                        <?php foreach ($reports as $row): ?>
                        <tr>
                            <td>#<?= $row['report_id'] ?></td>
                            <td>
                                <?php $s = floatval($row['credibility_score']); ?>
                                <span class="score-badge" style="background:<?= $s>=10?'#16a34a':($s>=5?'#fef08a':'#fecaca') ?>; color: <?= $s>=10?'#fff':'#000' ?>;">
                                    <?= $s ?>
                                </span>
                            </td>
                            <td>
                                <i class="fa-solid fa-triangle-exclamation" style="color: <?= ($row['severity_level'] >= 4) ? '#ef4444' : '#f59e0b' ?>"></i>
                                <b><?= htmlspecialchars($row['crime_name']) ?></b>
                            </td>
                            <td><?= htmlspecialchars(substr($row['report_description'], 0, 35)) ?>...</td>
                            <td><?= htmlspecialchars($row['area_name']) ?></td>
                            <td><?= date('d M, H:i', strtotime($row['report_time'])) ?></td>
                            <td>
                                <?php 
                                    $statusClass = 'badge-pending';
                                    if($row['report_status'] == 'Verified') $statusClass = 'badge-verified';
                                    elseif($row['report_status'] == 'Rejected') $statusClass = 'badge-rejected';
                                ?>
                                <span class="badge <?= $statusClass ?>"><?= $row['report_status'] ?></span>
                            </td>
                            <td>
                                <?php if($row['report_status'] == 'Pending' || $row['report_status'] == 'Unverified'): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to verify? Score will become 10 and added to Crime DB.');">
                                        <input type="hidden" name="report_id" value="<?= $row['report_id'] ?>">
                                        <button type="submit" name="action" value="Verified" class="btn-action btn-verify" title="Verify & Add to Records">
                                            <i class="fa-solid fa-check"></i> Verify
                                        </button>
                                    </form>
                                    
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Reject this report?');">
                                        <input type="hidden" name="report_id" value="<?= $row['report_id'] ?>">
                                        <button type="submit" name="action" value="Rejected" class="btn-action btn-reject" title="Reject Report">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <small style="color:#94a3b8; font-style: italic;">
                                        <i class="fa-solid fa-lock"></i> Processed
                                    </small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align:center; padding: 30px; color: #94a3b8;">No reports found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>