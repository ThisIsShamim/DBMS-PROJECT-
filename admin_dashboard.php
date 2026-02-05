<?php
session_start();
include 'db_connection.php';


if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {

}

$message = "";


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_crime_type'])) {
    $c_name = $_POST['crime_name'];
    $s_level = $_POST['severity_level']; 
    
    $stmt = $conn->prepare("INSERT INTO CrimeType (crime_name, severity_level) VALUES (?, ?)");
    $stmt->bind_param("si", $c_name, $s_level);
    if ($stmt->execute()) {
        $message = "<div class='alert alert-success'>New Crime Type Added Successfully!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
    }
    $stmt->close();
}


if (isset($_POST['delete_user'])) {
    $u_id = intval($_POST['user_id']);
    $conn->query("DELETE FROM User WHERE user_id = $u_id");
    $message = "<div class='alert alert-success'>User Deleted/Banned!</div>";
}


if (isset($_POST['approve_agency'])) {
    $agency_user_id = intval($_POST['agency_id']);
    $conn->query("UPDATE User SET account_status = 'Active' WHERE user_id = $agency_user_id");
    $message = "<div class='alert alert-success'>Agency Approved & Activated Successfully!</div>";
}


if (isset($_POST['reject_agency'])) {
    $agency_user_id = intval($_POST['agency_id']);
    $conn->query("DELETE FROM User WHERE user_id = $agency_user_id"); 
    $message = "<div class='alert alert-danger'>Agency Request Rejected & Removed!</div>";
}


$total_users = $conn->query("SELECT COUNT(*) as count FROM User WHERE role='Public'")->fetch_assoc()['count'];
$total_police = $conn->query("SELECT COUNT(*) as count FROM User WHERE role='Police' AND account_status='Active'")->fetch_assoc()['count'];
$total_reports = $conn->query("SELECT COUNT(*) as count FROM UserCrimeReport")->fetch_assoc()['count'];
$official_crimes = $conn->query("SELECT COUNT(*) as count FROM Crime")->fetch_assoc()['count'];
$pending_count = $conn->query("SELECT COUNT(*) as count FROM User WHERE role='Police' AND account_status='Pending'")->fetch_assoc()['count'];



$users = $conn->query("SELECT * FROM User WHERE role='Public' ORDER BY user_id DESC LIMIT 5");


$logs = $conn->query("
    SELECT l.*, r.report_description, pd.department_name
    FROM ReportValidationLog l 
    JOIN UserCrimeReport r ON l.report_id = r.report_id 
    LEFT JOIN PoliceOfficer po ON l.validator_id = po.user_id
    LEFT JOIN PoliceDepartment pd ON po.department_id = pd.department_id
    ORDER BY l.validated_at DESC LIMIT 5
");

$pending_agencies = $conn->query("
    SELECT u.user_id, u.name, u.email, u.account_status,
           pd.department_name, pd.city, pd.contact_number
    FROM User u
    JOIN PoliceOfficer po ON u.user_id = po.user_id
    JOIN PoliceDepartment pd ON po.department_id = pd.department_id
    WHERE u.role = 'Police' AND u.account_status = 'Pending'
    ORDER BY u.user_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - CrimeSafe</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --sidebar-width: 250px; --primary-bg: #111827; --accent: #6366f1; --bg-color: #f3f4f6; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { display: flex; background-color: var(--bg-color); min-height: 100vh; }

        .sidebar { width: var(--sidebar-width); background-color: var(--primary-bg); color: white; padding: 20px; display: flex; flex-direction: column; position: fixed; height: 100%; }
        .logo { font-size: 22px; font-weight: 700; margin-bottom: 40px; color: white; display: flex; align-items: center; gap: 10px;}
        .menu-item { text-decoration: none; color: #9ca3af; padding: 12px; margin-bottom: 5px; display: flex; align-items: center; gap: 10px; border-radius: 6px; transition: 0.3s; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.1); color: white; }
        
        
        .menu-item.active { border-left: 4px solid var(--accent); }

        .main-content { margin-left: var(--sidebar-width); flex: 1; padding: 30px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .card h3 { font-size: 24px; font-weight: 700; color: #1f2937; }
        .card p { color: #6b7280; font-size: 14px; }
        .card-icon { float: right; font-size: 24px; opacity: 0.2; }

        .sections-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        .box { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .box-header { font-weight: 600; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
        th { color: #6b7280; font-weight: 600; background: #f9fafb; }
        
        input, select { width: 100%; padding: 10px; margin-bottom: 10px; border: 1px solid #d1d5db; border-radius: 6px; }
        .btn { padding: 8px 12px; border: none; border-radius: 6px; cursor: pointer; color: white; font-weight: 500; font-size: 13px; }
        .btn-primary { background: var(--accent); width: 100%; padding: 10px; }
        .btn-success { background: #10b981; }
        .btn-danger { background: #ef4444; }

        .alert { padding: 15px; margin-bottom: 20px; border-radius: 6px; }
        .alert-success { background: #d1fae5; color: #065f46; }
        .alert-danger { background: #fee2e2; color: #991b1b; }
        .badge-pending { background: #fff7ed; color: #c2410c; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; border: 1px solid #ffedd5; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="logo"><i class="fa-solid fa-user-secret"></i> AdminPanel</div>
        
        <a href="admin_dashboard.php" class="menu-item active"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        
        <a href="all_users.php" class="menu-item"><i class="fa-solid fa-users"></i> Users</a>
        <a href="#" class="menu-item"><i class="fa-solid fa-building-shield"></i> Police Dept</a>
        
        <a href="admin_all_crimes.php" class="menu-item"><i class="fa-solid fa-database"></i> All Crime Records</a>
        
        <a href="#" class="menu-item"><i class="fa-solid fa-list-ul"></i> Crime Types</a>
        
        <a href="logout.php" class="menu-item" style="margin-top: auto; color: #fca5a5;"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
    <div class="main-content">
        
        <h2 style="margin-bottom: 20px;">System Overview</h2>
        <?= $message ?>

        <div class="stats-grid">
            <div class="card" style="border-bottom: 4px solid #6366f1;">
                <i class="fa-solid fa-users card-icon"></i>
                <h3><?= $total_users ?></h3>
                <p>Registered Citizens</p>
            </div>
            
            <div class="card" style="border-bottom: 4px solid #f59e0b;">
                <i class="fa-solid fa-bell card-icon"></i>
                <h3><?= $pending_count ?></h3>
                <p>Pending Agency Requests</p>
            </div>

            <div class="card" style="border-bottom: 4px solid #10b981;">
                <i class="fa-solid fa-file-shield card-icon"></i>
                <h3><?= $official_crimes ?></h3>
                <p>Official Crime Records</p>
            </div>
            <div class="card" style="border-bottom: 4px solid #ef4444;">
                <i class="fa-solid fa-user-shield card-icon"></i>
                <h3><?= $total_police ?></h3>
                <p>Active Police Officers</p>
            </div>
        </div>

        <div class="sections-grid">
            
            <div>
                <?php if($pending_agencies->num_rows > 0): ?>
                <div class="box" style="border: 1px solid #fdba74;">
                    <div class="box-header" style="color: #c2410c;">
                        <span><i class="fa-solid fa-triangle-exclamation"></i> Pending Agency Approvals</span>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Agency / Dept Name</th>
                                <th>Location</th>
                                <th>Contact</th>
                                <th>Status</th>
                                <th style="text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($agency = $pending_agencies->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <b><?= htmlspecialchars($agency['name']) ?></b><br>
                                    <small style="color:#666;"><?= htmlspecialchars($agency['department_name']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($agency['city']) ?></td>
                                <td><?= htmlspecialchars($agency['contact_number']) ?></td>
                                <td><span class="badge-pending">Pending</span></td>
                                <td style="text-align:right;">
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="agency_id" value="<?= $agency['user_id'] ?>">
                                        <button type="submit" name="approve_agency" class="btn btn-success" title="Approve"><i class="fa-solid fa-check"></i></button>
                                        <button type="submit" name="reject_agency" class="btn btn-danger" title="Reject" onclick="return confirm('Reject and delete this request?');"><i class="fa-solid fa-xmark"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <div class="box">
                    <div class="box-header">
                        <span>Recent Public Users</span>
                        <button class="btn" style="background:#e5e7eb; color:#333;">View All</button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th> <th>Email</th> <th>Role</th> <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($u = $users->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($u['name']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td><span style="background:#e0e7ff; color:#4338ca; padding:2px 8px; border-radius:10px; font-size:11px;">Public</span></td>
                                <td>
                                    <form method="POST" onsubmit="return confirm('Ban this user?');">
                                        <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                        <button type="submit" name="delete_user" class="btn btn-danger"><i class="fa-solid fa-ban"></i> Ban</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div class="box">
                    <div class="box-header">Recent Police Activities (Logs)</div>
                    <table>
                        <thead>
                            <tr>
                                <th>Report Desc</th> <th>Action By (Agency)</th> <th>Note</th> <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($log = $logs->fetch_assoc()): ?>
                            <tr>
                                <td><?= substr(htmlspecialchars($log['report_description']), 0, 20) ?>...</td>
                                <td>
                                    <?php 
                                        
                                        if (!empty($log['department_name'])) {
                                            echo "<b>" . htmlspecialchars($log['department_name']) . "</b>";
                                        } else {
                                            echo "<b>" . htmlspecialchars($log['validated_by']) . "</b>";
                                        }
                                    ?>
                                </td>
                                <td style="font-size:12px; color:#666;">"<?= htmlspecialchars($log['validation_reason']) ?>"</td>
                                <td style="font-size:11px;"><?= date('d M H:i', strtotime($log['validated_at'])) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <div class="box">
                    <div class="box-header"><i class="fa-solid fa-plus-circle"></i> Add Crime Category</div>
                    <form method="POST">
                        <label style="font-size:12px; font-weight:600;">Crime Name</label>
                        <input type="text" name="crime_name" placeholder="e.g. Cyberbullying" required>
                        
                        <label style="font-size:12px; font-weight:600;">Severity Level (1-5)</label>
                        <select name="severity_level">
                            <option value="1">1 - Low (Minor)</option>
                            <option value="2">2 - Moderate</option>
                            <option value="3">3 - Serious</option>
                            <option value="4">4 - High (Critical)</option>
                            <option value="5">5 - Extreme (Emergency)</option>
                        </select>
                        
                        <button type="submit" name="add_crime_type" class="btn btn-primary">Add Category</button>
                    </form>
                </div>

                <div class="box" style="background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%); color: white;">
                    <h3>Admin Panel</h3>
                    <p style="opacity: 0.8; margin-top:10px; font-size:13px;">
                        Manage the integrity of the CrimeSafe system. Ensure police departments are active and crime categories are up to date.
                    </p>
                </div>
            </div>

        </div>

    </div>

</body>
</html>