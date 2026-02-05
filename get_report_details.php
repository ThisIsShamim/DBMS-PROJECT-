<?php
session_start();

// ডাটাবেস কানেকশন
$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// বর্তমান ইউজারের তথ্য (সেশন থেকে)
$current_user_id = $_SESSION['user_id'] ?? 0;
$current_user_role = $_SESSION['role'] ?? 'User'; // Role: 'Police', 'Admin', or 'User'
$police_dept_id = $_SESSION['dept_id'] ?? 1; // পুলিশের ডিপার্টমেন্ট আইডি (ডিফল্ট ১)

// =========================================================
//  PART 1: POLICE VERIFICATION ACTION (POST REQUEST)
// =========================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verify_btn'])) {

    // ১. চেক করা হচ্ছে ইউজার পুলিশ কিনা
    if ($current_user_role == 'Police' || $current_user_role == 'Admin') {
        
        $report_id_to_verify = intval($_POST['report_id']);

        // ডাটাবেস ট্রানজেকশন শুরু (যাতে সব কাজ একসাথে হয়)
        $conn->begin_transaction();

        try {
            // কাজ ১: UserCrimeReport আপডেট (Status = Verified, Score = 10)
            $update_stmt = $conn->prepare("UPDATE UserCrimeReport 
                                           SET report_status = 'Verified', 
                                               credibility_score = 10, 
                                               verified_by_dept_id = ? 
                                           WHERE report_id = ?");
            $update_stmt->bind_param("ii", $police_dept_id, $report_id_to_verify);
            $update_stmt->execute();
            $update_stmt->close();

            // কাজ ২: মেইন Crime টেবিলে ডাটা ট্রান্সফার করা
            // (UserCrimeReport থেকে তথ্য নিয়ে Crime টেবিলে ঢোকানো হচ্ছে)
            $insert_stmt = $conn->prepare("INSERT INTO Crime (crime_type_id, location_id, description, crime_date, status)
                                           SELECT crime_type_id, location_id, report_description, report_time, 'Active'
                                           FROM UserCrimeReport 
                                           WHERE report_id = ?");
            $insert_stmt->bind_param("i", $report_id_to_verify);
            $insert_stmt->execute();
            $insert_stmt->close();

            // সব ঠিক থাকলে সেভ (Commit) করা
            $conn->commit();
            
            // সাকসেস মেসেজ এবং রিফ্রেশ
            echo "<script>alert('Report Verified! Score updated to 10 and added to Crime Database.'); window.location.href='?id=$report_id_to_verify';</script>";

        } catch (Exception $e) {
            $conn->rollback(); // ভুল হলে আগের অবস্থায় ফিরে যাবে
            echo "<script>alert('Error verifying report: " . $e->getMessage() . "');</script>";
        }
    } else {
        echo "<script>alert('Unauthorized Action!');</script>";
    }
}

// =========================================================
//  PART 2: FETCH REPORT DETAILS (GET REQUEST)
// =========================================================

if (isset($_GET['id'])) {
    $report_id = intval($_GET['id']);

    $sql = "SELECT 
                ucr.report_id, 
                ucr.report_description, 
                ucr.report_time, 
                ucr.report_status, 
                ucr.credibility_score,
                ucr.user_id AS reporter_id,
                ucr.verified_by_dept_id,
                
                ct.crime_name, 
                ct.severity_level,
                l.area_name, 
                l.block_level_address,
                u.name as reporter_name,
                
                pd_verified.department_name AS verified_dept_name

            FROM UserCrimeReport ucr
            LEFT JOIN CrimeType ct ON ucr.crime_type_id = ct.crime_type_id
            LEFT JOIN Location l ON ucr.location_id = l.location_id
            LEFT JOIN User u ON ucr.user_id = u.user_id
            LEFT JOIN PoliceDepartment pd_verified ON ucr.verified_by_dept_id = pd_verified.department_id
            
            WHERE ucr.report_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $report_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        
        // --- Display Logic ---
        $display_name = "Anonymous User"; 
        $is_authority = in_array($current_user_role, ['Admin', 'Police']); 
        
        if ($is_authority) {
            $display_name = htmlspecialchars($row['reporter_name']);
        } elseif ($current_user_id == $row['reporter_id']) {
            $display_name = htmlspecialchars($row['reporter_name']) . " (You)";
        }

        // Severity Color Logic
        $sevLevel = $row['severity_level'];
        $sevColor = ($sevLevel >= 4) ? '#ef4444' : (($sevLevel == 3) ? '#f59e0b' : '#10b981');

        // Status Logic
        $status = $row['report_status'];
        $isValidatedOrVerified = ($status == 'Validated' || $status == 'Verified');

        if ($isValidatedOrVerified) {
            $statusBadgeColor = '#10b981'; // Green
            $statusIcon = '<i class="fa-solid fa-circle-check"></i>';
        } elseif ($status == 'Rejected') {
            $statusBadgeColor = '#ef4444'; // Red
            $statusIcon = '<i class="fa-solid fa-circle-xmark"></i>';
        } else {
            $statusBadgeColor = '#3b82f6'; // Blue
            $statusIcon = '<i class="fa-regular fa-clock"></i>';
        }
        
        $reportDate = date("F j, Y, g:i a", strtotime($row['report_time']));
        $verified_agency_display = !empty($row['verified_dept_name']) ? htmlspecialchars($row['verified_dept_name']) : "Law Enforcement Authority";

        // =========================================================
        //  PART 3: HTML UI OUTPUT
        // =========================================================
        ?>
        
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

        <div class="report-details-container" style="padding: 25px; font-family: 'Inter', sans-serif; max-width: 850px; margin: 0 auto; background: #fff;">
            
            <div style="margin-bottom: 25px;">
                <h2 style="margin-top: 0; color: #111827; font-size: 26px; font-weight: 800; display: flex; align-items: center; gap: 12px;">
                    <i class="fa-solid fa-triangle-exclamation" style="color: <?php echo $sevColor; ?>;"></i> 
                    <?php echo htmlspecialchars($row['crime_name']); ?>
                </h2>
                
                <div style="display: flex; gap: 10px; margin-top: 12px;">
                    <span style="background: #f3f4f6; color: #374151; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 600; border: 1px solid #e5e7eb;">
                        Severity: <?php echo $sevLevel; ?>/5
                    </span>
                    <span style="background: <?php echo $statusBadgeColor; ?>; color: #fff; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 600;">
                        <?php echo $statusIcon . ' ' . htmlspecialchars($status); ?>
                    </span>
                </div>
            </div>

            <?php 
            // বাটন দেখাবে যদি পুলিশ হয় এবং রিপোর্ট এখনও ভেরিফাইড না হয়
            if ($is_authority && $status != 'Verified') { 
            ?>
                <div style="background: #eff6ff; padding: 16px; border-radius: 8px; border: 1px solid #bfdbfe; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <strong style="color: #1e40af; font-size: 14px;">Police Action Required</strong>
                        <p style="margin: 4px 0 0; font-size: 13px; color: #1e3a8a;">Verify to update credibility score to 10 & add to Crime Database.</p>
                    </div>
                    
                    <form method="POST" action="" onsubmit="return confirm('Confirm verification? This will add the report to the official Crime Database.');">
                        <input type="hidden" name="report_id" value="<?php echo $report_id; ?>">
                        <button type="submit" name="verify_btn" style="background-color: #2563eb; color: white; border: none; padding: 10px 20px; border-radius: 6px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: 0.3s;">
                            <i class="fa-solid fa-shield-halved"></i> Verify & Add to Record
                        </button>
                    </form>
                </div>
            <?php } ?>

            <?php if ($isValidatedOrVerified) { ?>
                <div style="background-color: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 12px; padding: 16px 20px; margin-bottom: 30px; display: flex; align-items: center; gap: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
                    <div style="width: 48px; height: 48px; background-color: #d1fae5; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #059669; font-size: 22px; flex-shrink: 0;">
                        <i class="fa-solid fa-building-shield"></i>
                    </div>
                    <div>
                        <p style="margin: 0; font-size: 11px; color: #047857; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">Officially Verified By</p>
                        <h3 style="margin: 0; font-size: 18px; color: #064e3b; font-weight: 800; line-height: 1.2;">
                            <?php echo $verified_agency_display; ?>
                        </h3>
                    </div>
                </div>
            <?php } ?>

            <hr style="border: 0; border-top: 1px solid #e5e7eb; margin: 25px 0;">

            <div style="background: #fffbeb; padding: 20px; border-radius: 10px; border-left: 5px solid #f59e0b; margin-bottom: 25px;">
                <p style="color: #92400e; font-size: 14px; margin: 0 0 8px 0; font-weight: 700; text-transform: uppercase;">
                    <i class="fa-solid fa-align-left"></i> Report Description
                </p>
                <p style="color: #4b5563; font-size: 15px; line-height: 1.7; margin: 0;">
                    <?php echo nl2br(htmlspecialchars($row['report_description'])); ?>
                </p>
            </div>

            <div style="background: #f9fafb; padding: 20px; border-radius: 12px; border: 1px solid #e5e7eb;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    
                    <div style="display: flex; align-items: start; gap: 12px;">
                        <i class="fa-solid fa-map-location-dot" style="color: #ef4444; margin-top: 3px; font-size: 18px;"></i>
                        <div>
                            <strong style="font-size: 13px; color: #374151; display: block; margin-bottom: 2px;">Location</strong>
                            <span style="font-size: 14px; color: #1f2937; font-weight: 500;">
                                <?php echo htmlspecialchars($row['block_level_address']) . ', ' . htmlspecialchars($row['area_name']); ?>
                            </span>
                        </div>
                    </div>

                    <div style="display: flex; align-items: start; gap: 12px;">
                        <i class="fa-regular fa-clock" style="color: #6b7280; margin-top: 3px; font-size: 18px;"></i>
                        <div>
                            <strong style="font-size: 13px; color: #374151; display: block; margin-bottom: 2px;">Time</strong>
                            <span style="font-size: 14px; color: #1f2937; font-weight: 500;"><?php echo $reportDate; ?></span>
                        </div>
                    </div>

                    <div style="display: flex; align-items: start; gap: 12px;">
                        <i class="fa-regular fa-user" style="color: #6b7280; margin-top: 3px; font-size: 18px;"></i>
                        <div>
                            <strong style="font-size: 13px; color: #374151; display: block; margin-bottom: 2px;">Reported By</strong>
                            <span style="font-size: 14px; color: #1f2937; font-weight: 500;"><?php echo $display_name; ?></span>
                        </div>
                    </div>

                </div>
            </div>

            <div style="margin-top: 30px; text-align: center;">
                 <div style="display: inline-block; background: #eff6ff; border: 1px solid #dbeafe; padding: 8px 20px; border-radius: 30px;">
                     <p style="margin: 0; font-size: 13px; color: #1e40af;">
                        Community Credibility Score: <strong style="font-size: 15px;"><?php echo $row['credibility_score']; ?></strong>
                    </p>
                 </div>
            </div>

        </div>

        <?php
    } else {
        echo "<div style='text-align:center; padding:50px; color:#6b7280;'>Report not found.</div>";
    }
    $stmt->close();
}
$conn->close();
?>