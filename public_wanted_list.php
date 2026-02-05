<?php
session_start();
// ডাটাবেস কানেকশন
$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

$msg = "";
$msg_type = "";

// --- টিপ (Tip) সাবমিট করার লজিক ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_tip'])) {
    
    // ইনপুট স্যানিটাইজেশন
    $criminal_id = intval($_POST['criminal_id']);
    $tip_details = $conn->real_escape_string($_POST['tip_details']);
    $contact_info = $conn->real_escape_string($_POST['contact_info']); 
    
    // লোকেশন ডাটা (ম্যাপ বা জিপিএস থেকে)
    $tip_lat = !empty($_POST['lat']) ? $_POST['lat'] : NULL;
    $tip_lng = !empty($_POST['lng']) ? $_POST['lng'] : NULL;

    if (!empty($tip_details)) {
        // ১. টিপ ইনসার্ট করা
        $stmt = $conn->prepare("INSERT INTO WantedTips (criminal_id, tip_details, contact_info, tip_lat, tip_lng) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issdd", $criminal_id, $tip_details, $contact_info, $tip_lat, $tip_lng);
        
        if ($stmt->execute()) {
            $tip_id = $conn->insert_id;
            $msg = "Thank you! Your tip has been sent securely.";
            $msg_type = "success";

            // ২. ফাইল আপলোড হ্যান্ডেল করা
            if (isset($_FILES['evidence']) && count($_FILES['evidence']['name']) > 0) {
                $target_dir = "uploads/evidence/";
                if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);

                $file_count = count($_FILES['evidence']['name']);
                
                for ($i = 0; $i < $file_count; $i++) {
                    $file_name = basename($_FILES['evidence']['name'][$i]);
                    $file_tmp = $_FILES['evidence']['tmp_name'][$i];
                    $file_type_check = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $unique_name = time() . "_" . uniqid() . "." . $file_type_check;
                    $target_file = $target_dir . $unique_name;

                    $evidence_type = 'File';
                    if(in_array($file_type_check, ['jpg','jpeg','png','gif'])) {
                        $evidence_type = 'Image';
                    } elseif(in_array($file_type_check, ['mp4','avi','mov'])) {
                        $evidence_type = 'Video';
                    }

                    if (!empty($file_name) && move_uploaded_file($file_tmp, $target_file)) {
                        $ev_stmt = $conn->prepare("INSERT INTO WantedTipEvidence (tip_id, file_path, file_type) VALUES (?, ?, ?)");
                        $ev_stmt->bind_param("iss", $tip_id, $target_file, $evidence_type);
                        $ev_stmt->execute();
                    }
                }
            }
        } else {
            $msg = "Error sending tip. Please try again.";
            $msg_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Most Wanted List - Help Police</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        :root {
            --primary: #ef4444;
            --dark: #0f172a;
            --light: #f8fafc;
        }
        
        body { margin: 0; font-family: 'Inter', sans-serif; background: #f1f5f9; color: #334155; }
        
        /* Navbar */
        .navbar { background: var(--dark); padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; color: white; }
        .brand { font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .nav-links a { color: #ccc; text-decoration: none; margin-left: 20px; font-weight: 500; transition: 0.3s; }
        .nav-links a:hover { color: white; }

        /* Hero */
        .hero { text-align: center; padding: 50px 20px; background: white; border-bottom: 1px solid #e2e8f0; }
        
        /* Container & Grid */
        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .wanted-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 30px; }

        /* Card */
        .card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); border: 1px solid #e2e8f0; }
        .card-header { position: relative; height: 250px; background: #ddd; }
        .card-img { width: 100%; height: 100%; object-fit: cover; }
        .status-badge { position: absolute; top: 10px; right: 10px; background: var(--primary); color: white; padding: 5px 12px; font-weight: 700; font-size: 12px; border-radius: 20px; }
        .card-body { padding: 20px; }
        .card-title { font-size: 20px; font-weight: 700; color: var(--dark); margin-bottom: 5px; }
        .reward-box { background: #fef2f2; color: #dc2626; padding: 10px; border-radius: 6px; text-align: center; font-weight: 700; margin: 15px 0; border: 1px solid #fecaca; }
        .btn-tip { width: 100%; padding: 12px; border: none; background: var(--dark); color: white; font-weight: 600; border-radius: 6px; cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 8px; }
        .btn-tip:hover { background: #334155; }

        /* MODAL */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); display: none; justify-content: center; align-items: center; z-index: 1000; backdrop-filter: blur(3px); }
        .modal-content { background: white; width: 90%; max-width: 600px; padding: 30px; border-radius: 12px; position: relative; max-height: 90vh; overflow-y: auto; }
        .close-btn { position: absolute; top: 15px; right: 20px; font-size: 24px; cursor: pointer; color: #64748b; }
        
        textarea, input[type="text"], input[type="file"] { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; margin-top: 5px; box-sizing: border-box; }

        /* Map Style inside Modal */
        #tipMap { height: 250px; width: 100%; border-radius: 8px; margin-top: 10px; border: 2px solid #e2e8f0; }
        .loc-helper { font-size: 13px; color: #64748b; margin-bottom: 5px; display: block; }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="brand"><i class="fa-solid fa-shield-cat"></i> CrimeSafe Public</div>
        <div class="nav-links">
            <a href="index.php">Live Map</a>
            <a href="#">Wanted List</a>
            <a href="login_page.php">Login</a>
        </div>
    </nav>

    <div class="hero">
        <h1>Public Wanted List</h1>
        <p>Help make your community safer. Identify criminals and submit secure tips.</p>
    </div>

    <div class="container">
        <?php if(!empty($msg)): ?>
            <div style="padding:15px; text-align:center; background: <?= ($msg_type=='error')?'#fee2e2':'#dcfce7' ?>; color: <?= ($msg_type=='error')?'#991b1b':'#166534' ?>; border-radius:8px; margin-bottom:20px;">
                <?= $msg ?>
            </div>
        <?php endif; ?>

        <div class="wanted-grid">
            <?php
            $sql = "SELECT * FROM WantedCriminals WHERE status = 'Wanted' ORDER BY id DESC";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $img = !empty($row['image_url']) ? $row['image_url'] : 'https://via.placeholder.com/300x250';
            ?>
                <div class="card">
                    <div class="card-header">
                        <img src="<?= $img ?>" class="card-img">
                        <div class="status-badge">WANTED</div>
                    </div>
                    <div class="card-body">
                        <div class="card-title"><?= htmlspecialchars($row['name']) ?></div>
                        <p style="font-size: 13px; color: #666;"><?= htmlspecialchars(substr($row['crime_description'], 0, 80)) ?>...</p>
                        
                        <?php if(!empty($row['reward_amount'])): ?>
                        <div class="reward-box">REWARD: BDT <?= htmlspecialchars($row['reward_amount']) ?></div>
                        <?php endif; ?>

                        <button class="btn-tip" onclick="openModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name']) ?>')">
                            <i class="fa-solid fa-paper-plane"></i> Give Tip
                        </button>
                    </div>
                </div>
            <?php 
                }
            } else {
                echo "<p style='text-align:center; width:100%;'>No active wanted criminals.</p>";
            }
            ?>
        </div>
    </div>

    <div class="modal-overlay" id="tipModal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal()">&times;</span>
            <h2 style="margin-top:0;">Submit Tip for: <span id="modalCriminalName" style="color: var(--primary);"></span></h2>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="criminal_id" id="modalCriminalId">
                
                <input type="hidden" name="lat" id="lat">
                <input type="hidden" name="lng" id="lng">

                <div style="margin-bottom: 15px;">
                    <label style="font-weight: 600;">Where did you see them?</label>
                    <span class="loc-helper">Click on the map to pin the location (100m radius).</span>
                    <div id="tipMap"></div>
                    <small id="coordStatus" style="color: var(--primary); font-weight:bold; display:none;">Location Pinned!</small>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="font-weight: 600;">Details</label>
                    <textarea name="tip_details" rows="3" placeholder="Description of what you saw..." required></textarea>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="font-weight: 600;">Evidence (Optional)</label>
                    <input type="file" name="evidence[]" multiple accept="image/*,video/*">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="font-weight: 600;">Contact (Optional)</label>
                    <input type="text" name="contact_info" placeholder="Leave empty for anonymous">
                </div>

                <button type="submit" name="submit_tip" class="btn-tip">Submit Tip</button>
            </form>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        const modal = document.getElementById('tipModal');
        const latInput = document.getElementById('lat');
        const lngInput = document.getElementById('lng');
        const coordStatus = document.getElementById('coordStatus');

        // ম্যাপ ভেরিয়েবল
        let map;
        let marker;
        let circle;

        function openModal(id, name) {
            modal.style.display = 'flex';
            document.getElementById('modalCriminalName').innerText = name;
            document.getElementById('modalCriminalId').value = id;

            // ম্যাপ লোড করা (একটু ডিলে দিয়ে যাতে মোডাল রেন্ডার হওয়ার পর ম্যাপ আসে)
            setTimeout(() => {
                initMap();
            }, 200);
        }

        function closeModal() {
            modal.style.display = 'none';
        }

        // ম্যাপ ইনিশিয়ালাইজ ফাংশন
        function initMap() {
            // যদি ম্যাপ আগে থেকে থাকে, তবে রিমুভ করো (রিসেট করার জন্য)
            if (map) {
                map.remove();
            }

            // ডিফল্ট ঢাকা লোকেশন
            let defaultLoc = [23.8103, 90.4125]; 

            map = L.map('tipMap').setView(defaultLoc, 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // ইউজারের লাইভ লোকেশন নেয়ার চেষ্টা
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    let userLat = position.coords.latitude;
                    let userLng = position.coords.longitude;
                    
                    // ম্যাপ ইউজারের লোকেশনে নিয়ে যাওয়া
                    map.setView([userLat, userLng], 15);
                    
                    // অটোমেটিক পিন করা
                    setPin(userLat, userLng);
                });
            }

            // [New Feature] ম্যাপে ক্লিক করলে পিন এবং সার্কেল সেট হবে
            map.on('click', function(e) {
                setPin(e.latlng.lat, e.latlng.lng);
            });
        }

        // পিন এবং ১০০ মিটার সার্কেল আঁকার ফাংশন
        function setPin(lat, lng) {
            // আগের মার্কার বা সার্কেল থাকলে মুছে ফেলা
            if (marker) map.removeLayer(marker);
            if (circle) map.removeLayer(circle);

            // নতুন মার্কার
            marker = L.marker([lat, lng]).addTo(map);

            // ১০০ মিটার রেডিয়াস সার্কেল (লাল রঙের)
            circle = L.circle([lat, lng], {
                color: 'red',
                fillColor: '#f03',
                fillOpacity: 0.3,
                radius: 100 // 100 meters
            }).addTo(map);

            // ইনপুটে ভ্যালু সেট করা (ডাটাবেসে যাওয়ার জন্য)
            latInput.value = lat;
            lngInput.value = lng;
            
            coordStatus.style.display = 'block';
            coordStatus.innerText = "Location Selected: " + lat.toFixed(5) + ", " + lng.toFixed(5);
        }

        // মোডালের বাইরে ক্লিক করলে বন্ধ হবে
        window.onclick = function(event) {
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>

</body>
</html>