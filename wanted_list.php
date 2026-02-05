<?php
session_start();

// ১. ডাটাবেস কানেকশন
$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

// ২. সিকিউরিটি চেক
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); 
    exit();
}

$msg = "";
$msg_type = "";

// ৩. Handle Delete & Edit (GET)
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $conn->query("DELETE FROM WantedCriminals WHERE id=$del_id");
    header("Location: wanted_list.php?msg=deleted");
    exit();
}

$edit_mode = false;
$id = $name = $nickname = $age = $crime = $location = $reward = $image_url = "";
$status = "Wanted";

if (isset($_GET['edit'])) {
    $edit_mode = true;
    $edit_id = intval($_GET['edit']);
    $res = $conn->query("SELECT * FROM WantedCriminals WHERE id=$edit_id");
    if($res->num_rows > 0){
        $data = $res->fetch_assoc();
        $id = $data['id']; $name = $data['name']; $nickname = $data['nickname'];
        $age = $data['age']; $crime = $data['crime_description'];
        $location = $data['last_seen_location']; $reward = $data['reward_amount'];
        $image_url = $data['image_url']; $status = $data['status'];
    }
}

// ৪. Handle Add / Update (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST['name']);
    $nickname = $conn->real_escape_string($_POST['nickname']);
    $age = intval($_POST['age']);
    $crime = $conn->real_escape_string($_POST['crime_description']);
    $location = $conn->real_escape_string($_POST['last_seen_location']);
    $reward = $conn->real_escape_string($_POST['reward_amount']);
    $status = $_POST['status'];

    // ইমেজ হ্যান্ডলিং
    $db_image_path = $_POST['existing_image'] ?? ''; 
    if (!empty($_FILES["criminal_image"]["name"])) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_name = time() . "_" . basename($_FILES["criminal_image"]["name"]);
        $target_file = $target_dir . $file_name;
        if (move_uploaded_file($_FILES["criminal_image"]["tmp_name"], $target_file)) {
            $db_image_path = $target_file;
        }
    }

    if (!empty($_POST['update_id'])) {
        $stmt = $conn->prepare("UPDATE WantedCriminals SET name=?, nickname=?, age=?, crime_description=?, last_seen_location=?, reward_amount=?, image_url=?, status=? WHERE id=?");
        $stmt->bind_param("ssisssssi", $name, $nickname, $age, $crime, $location, $reward, $db_image_path, $status, $_POST['update_id']);
        $stmt->execute();
        header("Location: wanted_list.php?msg=updated");
    } else {
        $stmt = $conn->prepare("INSERT INTO WantedCriminals (name, nickname, age, crime_description, last_seen_location, reward_amount, image_url, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisssss", $name, $nickname, $age, $crime, $location, $reward, $db_image_path, $status);
        $stmt->execute();
        header("Location: wanted_list.php?msg=added");
    }
    exit();
}

// মেসেজ সেটিং
if(isset($_GET['msg'])) {
    if($_GET['msg'] == 'updated') { $msg = "Record updated successfully!"; $msg_type = "success"; }
    if($_GET['msg'] == 'added') { $msg = "Criminal added to wanted list!"; $msg_type = "success"; }
    if($_GET['msg'] == 'deleted') { $msg = "Record removed!"; $msg_type = "error"; }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Wanted List Management - CrimeSafe</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --sidebar-width: 260px; --primary-color: #0f172a; --accent-color: #22c55e; --bg-color: #f1f5f9; --text-color: #334155; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { display: flex; background-color: var(--bg-color); height: 100vh; overflow: hidden; }

        /* SIDEBAR */
        .sidebar { width: var(--sidebar-width); background-color: var(--primary-color); color: white; display: flex; flex-direction: column; padding: 20px; }
        .logo { font-size: 20px; font-weight: 700; margin-bottom: 40px; display: flex; align-items: center; gap: 10px; }
        .logo i { color: var(--accent-color); }
        .menu-item { text-decoration: none; color: #94a3b8; padding: 12px 15px; border-radius: 8px; margin-bottom: 5px; display: flex; align-items: center; gap: 12px; font-weight: 500; transition: 0.3s; }
        .menu-item:hover, .menu-item.active { background-color: rgba(255,255,255,0.1); color: white; }
        .logout-btn { margin-top: auto; color: #ef4444; }

        /* MAIN CONTENT */
        .main-content { flex: 1; padding: 30px; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        .form-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 30px; border-left: 5px solid #2563eb; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 14px; outline: none; }
        label { display: block; font-weight: 600; color: #64748b; margin-bottom: 5px; font-size: 13px; }

        .btn-submit { background: #2563eb; color: white; border: none; padding: 12px 20px; cursor: pointer; border-radius: 6px; font-weight: 600; margin-top: 15px; }
        .table-container { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        th { background: #f8fafc; color: #64748b; }
        .criminal-img { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .badge-wanted { background: #fee2e2; color: #991b1b; }
        .badge-captured { background: #dcfce7; color: #166534; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 500; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="logo"><i class="fa-solid fa-shield-halved"></i> CrimeSafe Police</div>
        
        <a href="police_dashboard.php" class="menu-item"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="index.php" class="menu-item"><i class="fa-solid fa-map"></i> Live Map</a>
        
        <a href="view_wanted_tips.php" class="menu-item"><i class="fa-solid fa-brain"></i> Intelligence Intel</a>
        
        <a href="wanted_list.php" class="menu-item active"><i class="fa-solid fa-user-secret"></i> Wanted Criminals</a>
        
        <a href="logout.php" class="menu-item logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h2>Criminal Intelligence Unit</h2>
            <div style="font-weight: 600;">Officer: <?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?> <i class="fa-solid fa-user-shield"></i></div>
        </div>

        <?php if(!empty($msg)): ?>
            <div class="alert alert-<?= $msg_type ?>"><?= $msg ?></div>
        <?php endif; ?>

        <div class="form-card">
            <h3 style="margin-bottom:15px;"><?= $edit_mode ? "Modify Profile" : "Register New Wanted Criminal" ?></h3>
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="update_id" value="<?= $id ?>">
                <input type="hidden" name="existing_image" value="<?= $image_url ?>">
                
                <div class="form-grid">
                    <div><label>Full Name</label><input type="text" name="name" value="<?= $name ?>" required></div>
                    <div><label>Alias / Nickname</label><input type="text" name="nickname" value="<?= $nickname ?>"></div>
                    <div><label>Age</label><input type="number" name="age" value="<?= $age ?>"></div>
                    <div><label>Reward (BDT)</label><input type="text" name="reward_amount" value="<?= $reward ?>"></div>
                    <div style="grid-column: span 2;"><label>Last Known Location</label><input type="text" name="last_seen_location" value="<?= $location ?>" required></div>
                    <div style="grid-column: span 2;"><label>Crime Description</label><textarea name="crime_description" rows="2" required><?= $crime ?></textarea></div>
                    <div><label>Status</label>
                        <select name="status">
                            <option value="Wanted" <?= $status=='Wanted'?'selected':'' ?>>⚠️ Wanted</option>
                            <option value="Captured" <?= $status=='Captured'?'selected':'' ?>>✅ Captured</option>
                        </select>
                    </div>
                    <div><label>Upload Photo</label><input type="file" name="criminal_image"></div>
                </div>
                <button type="submit" class="btn-submit"><?= $edit_mode ? "Update Intelligence Data" : "Broadcast Wanted Status" ?></button>
                <?php if($edit_mode): ?> <a href="wanted_list.php" style="margin-left:10px; font-size:14px; color:#64748b;">Cancel</a> <?php endif; ?>
            </form>
        </div>

        <div class="table-container">
            <h3 style="margin-bottom:15px; color:var(--text-color);">Active Intelligence Database</h3>
            <table>
                <thead>
                    <tr>
                        <th>Profile</th><th>Name</th><th>Crime</th><th>Status</th><th>Location</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $result = $conn->query("SELECT * FROM WantedCriminals ORDER BY status DESC, id DESC");
                    while($row = $result->fetch_assoc()):
                        $img = !empty($row['image_url']) ? $row['image_url'] : 'https://via.placeholder.com/50';
                    ?>
                    <tr>
                        <td><img src="<?= $img ?>" class="criminal-img"></td>
                        <td><b><?= htmlspecialchars($row['name']) ?></b><br><small><?= htmlspecialchars($row['nickname']) ?></small></td>
                        <td><small><?= htmlspecialchars(substr($row['crime_description'], 0, 40)) ?>...</small><br><b style="color:#d97706; font-size:11px;">Reward: <?= $row['reward_amount'] ?></b></td>
                        <td><span class="badge <?= $row['status']=='Wanted'?'badge-wanted':'badge-captured' ?>"><?= $row['status'] ?></span></td>
                        <td><i class="fa-solid fa-location-dot" style="color:#ef4444; font-size:12px;"></i> <?= htmlspecialchars($row['last_seen_location']) ?></td>
                        <td>
                            <a href="?edit=<?= $row['id'] ?>" style="color:#f59e0b; margin-right:10px;"><i class="fa-solid fa-pen-to-square"></i></a>
                            <a href="?delete=<?= $row['id'] ?>" style="color:#ef4444;" onclick="return confirm('Delete this record?')"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>