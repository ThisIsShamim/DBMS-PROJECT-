<?php
session_start();


$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    if ($_GET['action'] == 'ban') {
        $conn->query("UPDATE User SET account_status = 'Banned' WHERE user_id = $id");
    } elseif ($_GET['action'] == 'unban') {
        $conn->query("UPDATE User SET account_status = 'Active' WHERE user_id = $id");
    } elseif ($_GET['action'] == 'delete') {
        $conn->query("DELETE FROM User WHERE user_id = $id");
    }
    
    header("Location: all_users.php");
    exit();
}


$sql = "SELECT * FROM User ORDER BY user_id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Users | Admin Panel</title>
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
        
        
        .box { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .box-header { font-weight: 600; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; font-size: 18px; color: #1f2937; }
        
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #e5e7eb; font-size: 14px; vertical-align: middle; }
        th { color: #6b7280; font-weight: 600; background: #f9fafb; text-transform: uppercase; font-size: 12px; letter-spacing: 0.05em; }
        
        
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
        .badge-Active { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .badge-Banned { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .badge-Pending { background: #fff7ed; color: #c2410c; border: 1px solid #ffedd5; }

        
        .btn { padding: 6px 12px; border: none; border-radius: 6px; cursor: pointer; color: white; font-weight: 500; font-size: 12px; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; margin-right: 5px; }
        .btn-ban { background: #ef4444; }
        .btn-unban { background: #10b981; }
        .btn-delete { background: #374151; }
        .btn:hover { opacity: 0.9; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="logo"><i class="fa-solid fa-user-secret"></i> AdminPanel</div>
        
        <a href="admin_dashboard.php" class="menu-item"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        
        <a href="all_users.php" class="menu-item active"><i class="fa-solid fa-users"></i> Users</a>
        
        <a href="#" class="menu-item"><i class="fa-solid fa-building-shield"></i> Police Dept</a>
        <a href="admin_all_crimes.php" class="menu-item"><i class="fa-solid fa-database"></i> All Crime Records</a>
        <a href="#" class="menu-item"><i class="fa-solid fa-list-ul"></i> Crime Types</a>
        
        <a href="logout.php" class="menu-item" style="margin-top: auto; color: #fca5a5;"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>

    <div class="main-content">
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="font-weight: 700; color: #111827;">User Management</h2>
            <div style="background: white; padding: 8px 15px; border-radius: 6px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); font-size: 14px; font-weight: 500; color: #6b7280;">
                Total Users: <strong style="color: #6366f1;"><?php echo $result->num_rows; ?></strong>
            </div>
        </div>

        <div class="box">
            <div class="box-header">
                Registered Users List
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User Profile</th>
                        <th>Email Address</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td style="color: #6b7280;">#<?php echo $row['user_id']; ?></td>
                                <td>
                                    <div style="font-weight: 600; color: #1f2937;"><?php echo htmlspecialchars($row['name']); ?></div>
                                </td>
                                <td style="color: #4b5563;"><?php echo htmlspecialchars($row['email']); ?></td>
                                <td>
                                    <span style="background:#e0e7ff; color:#4338ca; padding:4px 10px; border-radius:20px; font-size:11px; font-weight: 600;">
                                        <?php echo ucfirst($row['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $row['account_status']; ?>">
                                        <?php echo $row['account_status']; ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <?php if($row['account_status'] == 'Banned'): ?>
                                        <a href="all_users.php?action=unban&id=<?php echo $row['user_id']; ?>" class="btn btn-unban" title="Unban User" onclick="return confirm('Activate this user?')">
                                            <i class="fa-solid fa-check"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="all_users.php?action=ban&id=<?php echo $row['user_id']; ?>" class="btn btn-ban" title="Ban User" onclick="return confirm('Ban this user?')">
                                            <i class="fa-solid fa-ban"></i>
                                        </a>
                                    <?php endif; ?>

                                    <a href="all_users.php?action=delete&id=<?php echo $row['user_id']; ?>" class="btn btn-delete" title="Delete User" onclick="return confirm('Permanently delete this user?')">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center; padding: 30px; color: #9ca3af;">No users found in the database.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>