<?php
session_start();
// ১. ডাটাবেস কানেকশন
$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

// সিকিউরিটি চেক (ঐচ্ছিক: শুধুমাত্র পুলিশ/এডমিন দেখতে পারবে)
// if ($_SESSION['role'] != 'Police' && $_SESSION['role'] != 'Admin') { exit('Unauthorized'); }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criminal Tips Intel - CrimeSafe</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        :root { --dark: #0f172a; --primary: #3b82f6; --danger: #ef4444; }
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; margin: 0; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid #ddd; padding-bottom: 10px; }
        
        .tip-container { display: grid; grid-template-columns: repeat(auto-fill, minmax(450px, 1fr)); gap: 20px; }
        .tip-card { background: white; border-radius: 12px; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); overflow: hidden; display: flex; flex-direction: column; }
        
        .tip-header { background: var(--dark); color: white; padding: 15px; display: flex; justify-content: space-between; align-items: center; }
        .criminal-name { font-weight: bold; font-size: 1.1rem; color: #fbbf24; }
        
        .tip-content { padding: 20px; flex-grow: 1; }
        .evidence-box { margin-top: 15px; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; }
        .evidence-img { width: 100%; height: 200px; object-fit: cover; cursor: pointer; }
        
        .map-section { height: 200px; width: 100%; margin-top: 15px; border-radius: 8px; border: 1px solid #e2e8f0; }
        .meta-info { font-size: 0.85rem; color: #64748b; margin-top: 15px; padding-top: 10px; border-top: 1px dashed #cbd5e1; }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
        .badge-new { background: #dcfce7; color: #166534; }
    </style>
</head>
<body>

<div class="header">
    <h2><i class="fa-solid fa-user-secret"></i> Wanted Criminal Intelligence Feed</h2>
    <a href="police_dashboard.php" style="text-decoration: none; color: var(--primary); font-weight: 600;"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
</div>

<div class="tip-container">
    <?php
    // WantedTips, WantedCriminals এবং WantedTipEvidence টেবিল জয়েন করা হচ্ছে
    $sql = "SELECT t.*, c.name as criminal_name, c.image_url as criminal_photo, 
            e.file_path, e.file_type 
            FROM WantedTips t
            JOIN WantedCriminals c ON t.criminal_id = c.id
            LEFT JOIN WantedTipEvidence e ON t.tip_id = e.tip_id
            ORDER BY t.submitted_at DESC";
    
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $tip_id = $row['tip_id'];
            $lat = $row['tip_lat'];
            $lng = $row['tip_lng'];
    ?>
        <div class="tip-card">
            <div class="tip-header">
                <div>
                    <span class="criminal-name"><?= htmlspecialchars($row['criminal_name']) ?></span>
                    <br><small>Target ID: #<?= $row['criminal_id'] ?></small>
                </div>
                <span class="badge badge-new">New Tip</span>
            </div>

            <div class="tip-content">
                <p><strong><i class="fa-solid fa-comment-dots"></i> Intel Details:</strong><br>
                <?= nl2br(htmlspecialchars($row['tip_details'])) ?></p>

                <?php if($row['file_path']): ?>
                    <div class="evidence-box">
                        <?php if($row['file_type'] == 'Image'): ?>
                            <img src="<?= $row['file_path'] ?>" class="evidence-img" onclick="window.open(this.src)">
                        <?php else: ?>
                            <video width="100%" height="200" controls>
                                <source src="<?= $row['file_path'] ?>" type="video/mp4">
                            </video>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if($lat && $lng): ?>
                    <div class="map-section" id="map-<?= $tip_id ?>"></div>
                    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
                    <script>
                        (function() {
                            var map = L.map('map-<?= $tip_id ?>').setView([<?= $lat ?>, <?= $lng ?>], 15);
                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
                            L.marker([<?= $lat ?>, <?= $lng ?>]).addTo(map)
                             .bindPopup('Sighting Location Reported Here').openPopup();
                        })();
                    </script>
                <?php else: ?>
                    <div style="margin-top:15px; padding:10px; background:#fff1f2; color:#be123c; border-radius:8px; font-size:13px;">
                        <i class="fa-solid fa-location-slash"></i> No GPS location provided for this tip.
                    </div>
                <?php endif; ?>

                <div class="meta-info">
                    <i class="fa-solid fa-clock"></i> Reported At: <?= date('M d, Y - h:i A', strtotime($row['submitted_at'])) ?><br>
                    <i class="fa-solid fa-user-tag"></i> Informant: <?= $row['contact_info'] ? htmlspecialchars($row['contact_info']) : '<span style="color:var(--danger)">Anonymous</span>' ?>
                </div>
            </div>
        </div>
    <?php 
        }
    } else {
        echo "<p style='grid-column: 1/-1; text-align:center; padding:50px; color:#64748b;'>No intelligence tips found in the database.</p>";
    }
    ?>
</div>

</body>
</html>