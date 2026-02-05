<?php
session_start();
include 'db_connection.php';


if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    
}

$search_term = "";
$official_crimes = [];
$user_reports = [];


if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = $_GET['search'];
    $like_term = "%" . $search_term . "%";

    
    $stmt1 = $conn->prepare("SELECT c.*, ct.crime_name, l.area_name, pd.department_name FROM Crime c LEFT JOIN CrimeType ct ON c.crime_type_id = ct.crime_type_id LEFT JOIN Location l ON c.location_id = l.location_id LEFT JOIN PoliceDepartment pd ON c.department_id = pd.department_id WHERE c.description LIKE ? OR ct.crime_name LIKE ? OR l.area_name LIKE ? ORDER BY c.crime_date DESC");
    $stmt1->bind_param("sss", $like_term, $like_term, $like_term);
    $stmt1->execute();
    $official_crimes = $stmt1->get_result();

    
    $stmt2 = $conn->prepare("SELECT r.*, ct.crime_name, l.area_name, u.name as reporter_name FROM UserCrimeReport r LEFT JOIN CrimeType ct ON r.crime_type_id = ct.crime_type_id LEFT JOIN Location l ON r.location_id = l.location_id LEFT JOIN User u ON r.user_id = u.user_id WHERE r.report_description LIKE ? OR ct.crime_name LIKE ? OR l.area_name LIKE ? ORDER BY r.report_time DESC");
    $stmt2->bind_param("sss", $like_term, $like_term, $like_term);
    $stmt2->execute();
    $user_reports = $stmt2->get_result();

} else {
    
    $official_crimes = $conn->query("SELECT c.*, ct.crime_name, l.area_name, pd.department_name FROM Crime c LEFT JOIN CrimeType ct ON c.crime_type_id = ct.crime_type_id LEFT JOIN Location l ON c.location_id = l.location_id LEFT JOIN PoliceDepartment pd ON c.department_id = pd.department_id ORDER BY c.crime_date DESC LIMIT 50");
    $user_reports = $conn->query("SELECT r.*, ct.crime_name, l.area_name, u.name as reporter_name FROM UserCrimeReport r LEFT JOIN CrimeType ct ON r.crime_type_id = ct.crime_type_id LEFT JOIN Location l ON r.location_id = l.location_id LEFT JOIN User u ON r.user_id = u.user_id ORDER BY r.report_time DESC LIMIT 50");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Crime Records - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --sidebar-width: 250px; --primary-bg: #111827; --accent: #6366f1; --bg-color: #f3f4f6; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { display: flex; background-color: var(--bg-color); min-height: 100vh; }
        
        .sidebar { width: var(--sidebar-width); background-color: var(--primary-bg); color: white; padding: 20px; display: flex; flex-direction: column; position: fixed; height: 100%; }
        .logo { font-size: 22px; font-weight: 700; margin-bottom: 40px; color: white; display: flex; align-items: center; gap: 10px;}
        .menu-item { text-decoration: none; color: #9ca3af; padding: 12px; margin-bottom: 5px; display: flex; align-items: center; gap: 10px; border-radius: 6px; transition: 0.3s; }
        .menu-item:hover { background: rgba(255,255,255,0.1); color: white; }
        .menu-item.active { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid var(--accent); }

        .main-content { margin-left: var(--sidebar-width); flex: 1; padding: 30px; }
        
        .search-box { background: white; padding: 20px; border-radius: 10px; margin-bottom: 25px; display: flex; gap: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .search-input { flex: 1; padding: 12px; border: 1px solid #d1d5db; border-radius: 6px; outline: none; }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; color: white; font-weight: 500; text-decoration: none; display: inline-block;}
        
        .table-section { background: white; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 30px; overflow: hidden; }
        .section-header { padding: 15px 20px; background: #f9fafb; border-bottom: 1px solid #e5e7eb; font-weight: 700; display: flex; justify-content: space-between; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 20px; text-align: left; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
        th { color: #6b7280; font-weight: 600; background: #f9fafb; }
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .status-solved { background: #d1fae5; color: #065f46; }
        .status-open { background: #fee2e2; color: #991b1b; }
        .status-pending { background: #fff7ed; color: #c2410c; }
        .status-verified { background: #dbeafe; color: #1e40af; }
        .no-data { padding: 20px; text-align: center; color: #6b7280; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="logo"><i class="fa-solid fa-user-secret"></i> AdminPanel</div>
        
        <a href="admin_dashboard.php" class="menu-item"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        
        <a href="#" class="menu-item"><i class="fa-solid fa-users"></i> Users</a>
        <a href="#" class="menu-item"><i class="fa-solid fa-building-shield"></i> Police Dept</a>

        <a href="admin_all_crimes.php" class="menu-item active"><i class="fa-solid fa-database"></i> All Crime Records</a>
        
        <a href="#" class="menu-item"><i class="fa-solid fa-list-ul"></i> Crime Types</a>
        
        <a href="logout.php" class="menu-item" style="margin-top: auto; color: #fca5a5;"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>

    <div class="main-content">
        <h2 style="margin-bottom: 20px;">All Crime Records Database</h2>

        <form method="GET" class="search-box">
            <input type="text" name="search" class="search-input" placeholder="Search by Crime Name, Description, or Area..." value="<?= htmlspecialchars($search_term) ?>">
            <button type="submit" class="btn" style="background: var(--accent);">Search</button>
            <?php if(!empty($search_term)): ?>
                <a href="admin_all_crimes.php" class="btn" style="background:#ef4444; margin-left:5px;">Clear</a>
            <?php endif; ?>
        </form>

        <div class="table-section">
            <div class="section-header">
                <span><i class="fa-solid fa-file-shield"></i> Official Police Records</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th> <th>Date</th> <th>Crime Type</th> <th>Description</th> <th>Location</th> <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($official_crimes->num_rows > 0): ?>
                        <?php while($row = $official_crimes->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $row['crime_id'] ?></td>
                            <td><?= $row['crime_date'] ?></td>
                            <td style="font-weight:600; color:#6366f1;"><?= htmlspecialchars($row['crime_name']) ?></td>
                            <td><?= substr(htmlspecialchars($row['description']), 0, 40) ?>...</td>
                            <td><?= htmlspecialchars($row['area_name']) ?></td>
                            <td>
                                <span class="status-badge <?= ($row['status'] == 'Solved') ? 'status-solved' : 'status-open' ?>">
                                    <?= $row['status'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="no-data">No records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="table-section" style="border-top: 4px solid #f59e0b;">
            <div class="section-header">
                <span><i class="fa-solid fa-users-viewfinder"></i> User Reports</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th> <th>Time</th> <th>Reporter</th> <th>Crime Type</th> <th>Description</th> <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($user_reports->num_rows > 0): ?>
                        <?php while($row = $user_reports->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $row['report_id'] ?></td>
                            <td><?= date('d M H:i', strtotime($row['report_time'])) ?></td>
                            <td><?= htmlspecialchars($row['reporter_name']) ?></td>
                            <td style="font-weight:600;"><?= htmlspecialchars($row['crime_name']) ?></td>
                            <td><?= substr(htmlspecialchars($row['report_description']), 0, 40) ?>...</td>
                            <td>
                                <?php 
                                    $s = $row['report_status']; 
                                    $c = ($s=='Verified')?'status-verified':(($s=='Rejected')?'status-open':'status-pending');
                                ?>
                                <span class="status-badge <?= $c ?>"><?= $s ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="no-data">No reports found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>