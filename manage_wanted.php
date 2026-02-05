<?php
// ১. ডাটাবেস ও সেশন চেক
require 'db_connection.php';
session_start();

// ২. সিকিউরিটি চেক: ইউজার কি পুলিশ বা এডমিন?
// যদি সাধারণ ইউজার হয়, তবে তাকে বের করে দেওয়া হবে
$user_role = $_SESSION['role'] ?? 'Public'; 
if ($user_role !== 'Police' && $user_role !== 'Admin') {
    echo "<script>alert('Access Denied! Only Police/Agency can access this page.'); window.location.href='wanted_list.php';</script>";
    exit();
}

include 'index_sidebar.php'; // সাইডবার

// ৩. ভেরিয়েবল ইনিশিয়ালাইজেশন (এডিট করার সময় ডাটা রাখার জন্য)
$edit_mode = false;
$id = $name = $nickname = $age = $crime = $location = $reward = $status = "";
$image_url = "";

// ৪. ডাটা রিসিভ এবং প্রসেসিং (Add বা Update)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // ইনপুট ডাটা নেওয়া
    $name = $_POST['name'];
    $nickname = $_POST['nickname'];
    $age = $_POST['age'];
    $crime = $_POST['crime_description'];
    $location = $_POST['last_seen_location'];
    $reward = $_POST['reward_amount'];
    $status = $_POST['status'];

    // ইমেজ আপলোড লজিক
    $target_dir = "uploads/"; // এই ফোল্ডারটি বানিয়ে নিও
    $upload_ok = true;
    $db_image_path = $_POST['existing_image']; // ডিফল্ট বা আগের ছবি

    if (!empty($_FILES["criminal_image"]["name"])) {
        $file_name = time() . "_" . basename($_FILES["criminal_image"]["name"]); // ইউনিক নাম
        $target_file = $target_dir . $file_name;
        
        // ফাইলটি ফোল্ডারে সরানো
        if (move_uploaded_file($_FILES["criminal_image"]["tmp_name"], $target_file)) {
            $db_image_path = $target_file; // নতুন ছবির পাথ
        }
    }

    // ডাটাবেসে সেভ করা
    if (isset($_POST['update_id']) && !empty($_POST['update_id'])) {
        // --- UPDATE QUERY ---
        $update_id = $_POST['update_id'];
        $stmt = $conn->prepare("UPDATE WantedCriminals SET name=?, nickname=?, age=?, crime_description=?, last_seen_location=?, reward_amount=?, image_url=?, status=? WHERE id=?");
        $stmt->bind_param("ssisssssi", $name, $nickname, $age, $crime, $location, $reward, $db_image_path, $status, $update_id);
        
        if($stmt->execute()) $msg = "Criminal record updated successfully!";
        else $err = "Error updating record.";
        
    } else {
        // --- INSERT QUERY ---
        $stmt = $conn->prepare("INSERT INTO WantedCriminals (name, nickname, age, crime_description, last_seen_location, reward_amount, image_url, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisssss", $name, $nickname, $age, $crime, $location, $reward, $db_image_path, $status);
        
        if($stmt->execute()) $msg = "New wanted criminal added!";
        else $err = "Error adding record.";
    }
}

// ৫. ডিলিট এবং এডিট রিকোয়েস্ট হ্যান্ডেল করা (GET Request)
if (isset($_GET['delete'])) {
    $del_id = $_GET['delete'];
    $conn->query("DELETE FROM WantedCriminals WHERE id=$del_id");
    header("Location: manage_wanted.php"); // রিফ্রেশ
}

if (isset($_GET['edit'])) {
    $edit_mode = true;
    $edit_id = $_GET['edit'];
    $res = $conn->query("SELECT * FROM WantedCriminals WHERE id=$edit_id");
    $data = $res->fetch_assoc();

    // ফর্ম ফিলাপ করার জন্য ডাটা সেট
    $id = $data['id'];
    $name = $data['name'];
    $nickname = $data['nickname'];
    $age = $data['age'];
    $crime = $data['crime_description'];
    $location = $data['last_seen_location'];
    $reward = $data['reward_amount'];
    $image_url = $data['image_url'];
    $status = $data['status'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Wanted List</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dashboard-container { margin-left: 0; padding: 20px; font-family: 'Segoe UI', sans-serif; }
        
        /* Form Styles */
        .admin-form {
            background: white; padding: 25px; border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 800px; margin: 0 auto 30px auto;
            border-left: 5px solid #1a73e8;
        }
        .form-title { margin-top:0; color: #333; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .full-width { grid-column: span 2; }
        
        input, select, textarea {
            width: 100%; padding: 10px; margin-top: 5px;
            border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box;
        }
        
        .btn-submit {
            background: #1a73e8; color: white; border: none; padding: 12px 20px;
            cursor: pointer; border-radius: 5px; font-size: 16px; margin-top: 15px;
        }
        .btn-submit:hover { background: #1557b0; }
        
        /* Table Styles */
        .data-table {
            width: 100%; border-collapse: collapse; background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-radius: 8px; overflow: hidden;
        }
        .data-table th, .data-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        .data-table th { background-color: #f8f9fa; color: #555; font-weight: 600; }
        
        .status-wanted { background: #ffebeb; color: #d93025; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .status-captured { background: #e6f4ea; color: #188038; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }

        .action-btn { text-decoration: none; padding: 5px 10px; border-radius: 4px; font-size: 13px; color: white; margin-right: 5px; }
        .btn-edit { background: #f9ab00; }
        .btn-delete { background: #d93025; }
    </style>
</head>
<body>

<div class="dashboard-container">
    
    <?php if(isset($msg)) echo "<div style='background:#d4edda; color:#155724; padding:10px; margin-bottom:15px; border-radius:5px;'>$msg</div>"; ?>
    <?php if(isset($err)) echo "<div style='background:#f8d7da; color:#721c24; padding:10px; margin-bottom:15px; border-radius:5px;'>$err</div>"; ?>

    <div class="admin-form">
        <h3 class="form-title">
            <i class="fa-solid fa-pen-to-square"></i> 
            <?php echo $edit_mode ? "Update Criminal Details" : "Add New Wanted Criminal"; ?>
        </h3>
        
        <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="update_id" value="<?php echo $id; ?>">
            <input type="hidden" name="existing_image" value="<?php echo $image_url; ?>">

            <div class="form-grid">
                <div>
                    <label>Full Name</label>
                    <input type="text" name="name" value="<?php echo $name; ?>" required>
                </div>
                <div>
                    <label>Nickname / Alias</label>
                    <input type="text" name="nickname" value="<?php echo $nickname; ?>">
                </div>
                <div>
                    <label>Age</label>
                    <input type="number" name="age" value="<?php echo $age; ?>">
                </div>
                <div>
                    <label>Reward Amount (BDT)</label>
                    <input type="text" name="reward_amount" value="<?php echo $reward; ?>" placeholder="e.g. 50,000">
                </div>
                <div class="full-width">
                    <label>Last Seen Location</label>
                    <input type="text" name="last_seen_location" value="<?php echo $location; ?>" required>
                </div>
                <div class="full-width">
                    <label>Crime Description</label>
                    <textarea name="crime_description" rows="3" required><?php echo $crime; ?></textarea>
                </div>
                <div>
                    <label>Status</label>
                    <select name="status">
                        <option value="Wanted" <?php if($status=='Wanted') echo 'selected'; ?>>Wanted ⚠️</option>
                        <option value="Captured" <?php if($status=='Captured') echo 'selected'; ?>>Captured ✅</option>
                    </select>
                </div>
                <div>
                    <label>Photo</label>
                    <input type="file" name="criminal_image" accept="image/*">
                    <?php if($edit_mode && !empty($image_url)): ?>
                        <small>Current: <a href="<?php echo $image_url; ?>" target="_blank">View Image</a></small>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <?php echo $edit_mode ? "Update Record" : "Add to List"; ?>
            </button>
            
            <?php if($edit_mode): ?>
                <a href="manage_wanted.php" style="margin-left:10px; color:#555; text-decoration:none;">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <h3 style="border-left: 5px solid #d93025; padding-left: 10px; color:#333;">Current Wanted List</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th>Photo</th>
                <th>Name (Alias)</th>
                <th>Crime</th>
                <th>Status</th>
                <th>Last Location</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT * FROM WantedCriminals ORDER BY id DESC";
            $result = $conn->query($sql);
            
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $img = !empty($row['image_url']) ? $row['image_url'] : 'https://via.placeholder.com/50';
                    $status_class = ($row['status'] == 'Wanted') ? 'status-wanted' : 'status-captured';
            ?>
                <tr>
                    <td><img src="<?php echo $img; ?>" width="50" height="50" style="object-fit:cover; border-radius:50%;"></td>
                    <td>
                        <b><?php echo $row['name']; ?></b><br>
                        <small style="color:#777;"><?php echo $row['nickname']; ?></small>
                    </td>
                    <td><small><?php echo substr($row['crime_description'], 0, 50); ?>...</small></td>
                    <td><span class="<?php echo $status_class; ?>"><?php echo $row['status']; ?></span></td>
                    <td><?php echo $row['last_seen_location']; ?></td>
                    <td>
                        <a href="?edit=<?php echo $row['id']; ?>" class="action-btn btn-edit"><i class="fa-solid fa-pen"></i></a>
                        <a href="?delete=<?php echo $row['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure?')"><i class="fa-solid fa-trash"></i></a>
                    </td>
                </tr>
            <?php 
                } 
            } else { echo "<tr><td colspan='6' style='text-align:center;'>No records found.</td></tr>"; }
            ?>
        </tbody>
    </table>

</div>

</body>
</html>