<?php
session_start();
include 'db_connection.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_type_input = $_POST['user_type']; 

    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $jurisdiction = trim($_POST['jurisdiction'] ?? '');
    $latitude = trim($_POST['latitude'] ?? '');
    $longitude = trim($_POST['longitude'] ?? '');

    if ($user_type_input === 'Agency') {
        $role = 'Police';
        $account_status = 'Pending';
    } else {
        $role = 'Public';
        $account_status = 'Active';
    }

    if ($password !== $confirm_password) {
        $message = "<div class='error-msg'>Passwords do not match!</div>";
    } else {
        $checkEmail = $conn->prepare("SELECT email FROM User WHERE email = ?");
        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        $checkEmail->store_result();

        if ($checkEmail->num_rows > 0) {
            $message = "<div class='error-msg'>Email already exists!</div>";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $conn->begin_transaction();

            try {
                $stmt = $conn->prepare("INSERT INTO User (name, email, password, role, account_status) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $name, $email, $hashed_password, $role, $account_status);
                if (!$stmt->execute()) { throw new Exception("User registration failed."); }
                $new_user_id = $conn->insert_id; 
                $stmt->close();

                if ($role === 'Police') {
                    // Agency must have location
                    if(empty($latitude) || empty($longitude)){
                        throw new Exception("Please select a location from the map!");
                    }

                    $dept_stmt = $conn->prepare("INSERT INTO PoliceDepartment (department_name, city, state, contact_number, jurisdiction_area, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $dept_stmt->bind_param("sssssdd", $name, $city, $state, $contact, $jurisdiction, $latitude, $longitude);
                    if (!$dept_stmt->execute()) { throw new Exception("Department creation failed."); }
                    $new_dept_id = $conn->insert_id;
                    $dept_stmt->close();

                    $officer_stmt = $conn->prepare("INSERT INTO PoliceOfficer (user_id, department_id, badge_number, rank) VALUES (?, ?, ?, ?)");
                    $badge = "N/A"; $rank = "Agency Admin";
                    $officer_stmt->bind_param("iiss", $new_user_id, $new_dept_id, $badge, $rank);
                    if (!$officer_stmt->execute()) { throw new Exception("Officer linking failed."); }
                    $officer_stmt->close();
                }

                $conn->commit();
                $js_msg = ($role === 'Police') ? "Registration successful! Wait for approval." : "Account created successfully!";
                echo "<script>alert('$js_msg'); window.location.href = 'login_page.php';</script>";
                exit();

            } catch (Exception $e) {
                $conn->rollback();
                $message = "<div class='error-msg'>Error: " . $e->getMessage() . "</div>";
            }
        }
        $checkEmail->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - CrimeSafe Map</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: #ffffff; height: 100vh; display: flex; justify-content: center; align-items: center; }
        
        .container { width: 100%; max-width: 500px; padding: 20px; text-align: center; max-height: 95vh; overflow-y: auto; }
        
        .logo { display: flex; justify-content: center; align-items: center; gap: 8px; font-size: 24px; font-weight: 800; color: #000; margin-bottom: 10px; }
        .logo i { font-size: 28px; color: #0f172a; }
        .logo .highlight { color: #16a34a; }
        h2 { font-size: 22px; font-weight: 700; color: #000; margin-bottom: 20px; }
        
        .role-switch { display: flex; background: #f1f5f9; padding: 5px; border-radius: 8px; margin-bottom: 20px; }
        .role-switch input[type="radio"] { display: none; }
        .role-switch label { flex: 1; padding: 10px; text-align: center; cursor: pointer; font-size: 14px; font-weight: 600; color: #64748b; border-radius: 6px; transition: all 0.3s ease; }
        .role-switch input[type="radio"]:checked + label { background-color: #ffffff; color: #16a34a; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }

        .form-group { display: flex; align-items: center; margin-bottom: 15px; }
        .input-icon { width: 30px; font-size: 18px; color: #000; margin-right: 10px; display: flex; justify-content: center; }
        .input-wrapper { flex: 1; position: relative; display: flex; align-items: center; }
        .input-wrapper input { width: 100%; padding: 12px 15px; padding-right: 40px; border: 1px solid #333; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.3s; }
        .input-wrapper input:focus { border-color: #16a34a; }
        
        .toggle-password { position: absolute; right: 15px; cursor: pointer; color: #000; font-size: 16px; }
        .btn-signup { width: 100%; background-color: #22c55e; color: white; border: none; padding: 12px; font-size: 18px; font-weight: 700; border-radius: 6px; cursor: pointer; margin-top: 10px; transition: background 0.3s; }
        .btn-signup:hover { background-color: #16a34a; }
        .error-msg { color: #ef4444; background: #fee2e2; border: 1px solid #fca5a5; padding: 10px; border-radius: 6px; margin-bottom: 15px; font-size: 14px; }
        
        #agency-fields { display: none; border-top: 1px dashed #ccc; border-bottom: 1px dashed #ccc; padding: 15px 0; margin-bottom: 15px; }

        /* 🔥 FIXED MAP MODAL */
        #mapModal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: white; z-index: 10000; }
        
        .map-header { height: 70px; background: #f8fafc; padding: 10px 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid #ddd; }
        .search-box { flex: 1; display: flex; gap: 5px; }
        .search-box input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; outline: none; }
        
        /* 🔥 IMPORTANT: Added type="button" to prevent form submission */
        .search-btn, .gps-btn, .btn-confirm-loc, .btn-close-map, .btn-open-map { cursor: pointer; }
        
        .search-btn { background: #2563eb; color: white; border: none; padding: 10px 15px; border-radius: 6px; white-space: nowrap; }
        .gps-btn { background: #e11d48; color: white; border: none; padding: 10px 15px; border-radius: 6px; white-space: nowrap; }
        
        #fullMap { width: 100%; height: calc(100% - 130px); }

        .map-footer { height: 60px; background: #fff; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; border-top: 1px solid #ddd; }
        .btn-confirm-loc { background-color: #16a34a; color: white; padding: 10px 20px; border: none; border-radius: 6px; font-weight: 600; }
        .btn-close-map { background-color: #ef4444; color: white; padding: 10px 20px; border: none; border-radius: 6px; font-weight: 600; }

        .btn-open-map { width: 100%; padding: 12px; background: #e2e8f0; border: 2px dashed #94a3b8; color: #475569; font-weight: 600; border-radius: 8px; display: flex; align-items: center; justify-content: center; gap: 10px; transition: all 0.3s; margin-bottom: 10px; }
        .location-status { font-size: 13px; color: #16a34a; font-weight: 700; display: none; margin-bottom: 10px; background: #dcfce7; padding: 10px; border-radius: 6px; border: 1px solid #86efac; }
        
        .footer-text { margin-top: 15px; font-size: 14px; color: #333; }
        .footer-text a { text-decoration: none; color: #000; font-weight: 600; }
    </style>
</head>
<body>

    <div id="mapModal">
        <div class="map-header">
            <div class="search-box">
                <input type="text" id="customSearchInput" placeholder="Search location (e.g. Uttara)...">
                
                <button type="button" class="gps-btn" id="gpsBtn" onclick="getMyLocation()" title="Get My Live Location">
                    <i class="fa-solid fa-location-crosshairs"></i>
                </button>

                <button type="button" class="search-btn" id="searchBtn" onclick="manualSearch()">
                    <i class="fa-solid fa-magnifying-glass"></i> Search
                </button>
            </div>
        </div>

        <div id="fullMap"></div>

        <div class="map-footer">
            <button type="button" class="btn-close-map" onclick="closeMap()">Cancel</button>
            <span id="map-msg" style="font-size:13px; color:#666;">Click map to pin location</span>
            <button type="button" class="btn-confirm-loc" onclick="confirmLocation()">Confirm Location</button>
        </div>
    </div>

    <div class="container">
        <div class="logo">
            <i class="fa-solid fa-shield-halved"></i> Crime<span class="highlight">Safe</span> Map
        </div>
        <h2>Create Account</h2>
        <?php echo $message; ?>

        <form action="" method="POST" id="signupForm"> 
            <div class="role-switch">
                <input type="radio" id="role_public" name="user_type" value="Public" checked onclick="toggleAgencyFields('Public')">
                <label for="role_public">Public User</label>
                <input type="radio" id="role_agency" name="user_type" value="Agency" onclick="toggleAgencyFields('Agency')">
                <label for="role_agency">Agency (Police)</label>
            </div>

            <div class="form-group"><div class="input-icon" id="name-icon"><i class="fa-solid fa-user"></i></div><div class="input-wrapper"><input type="text" id="full_name" name="full_name" placeholder="Full Name" required></div></div>
            <div class="form-group"><div class="input-icon"><i class="fa-solid fa-envelope"></i></div><div class="input-wrapper"><input type="email" name="email" placeholder="Enter Email Address" required></div></div>

            <div id="agency-fields">
                <p style="text-align:left; font-size:14px; font-weight:bold; color:#16a34a; margin-bottom:10px;">Agency Details</p>
                <div class="form-group"><div class="input-icon"><i class="fa-solid fa-city"></i></div><div class="input-wrapper"><input type="text" name="city" placeholder="City"></div></div>
                <div class="form-group"><div class="input-icon"><i class="fa-solid fa-map-location-dot"></i></div><div class="input-wrapper"><input type="text" name="state" placeholder="State/Division"></div></div>
                <div class="form-group"><div class="input-icon"><i class="fa-solid fa-phone"></i></div><div class="input-wrapper"><input type="text" name="contact" placeholder="Department Contact Number"></div></div>
                <div class="form-group"><div class="input-icon"><i class="fa-solid fa-gavel"></i></div><div class="input-wrapper"><input type="text" name="jurisdiction" placeholder="Jurisdiction Area"></div></div>

                <button type="button" class="btn-open-map" onclick="openMap()">
                    <i class="fa-solid fa-map-location-dot"></i> Select Location from Map
                </button>

                <input type="hidden" id="lat" name="latitude">
                <input type="hidden" id="lng" name="longitude">

                <div id="loc-status" class="location-status">
                    <i class="fa-solid fa-check-circle"></i> Location Selected!
                </div>
            </div>

            <div class="form-group"><div class="input-icon"><i class="fa-solid fa-lock"></i></div><div class="input-wrapper"><input type="password" id="password" name="password" placeholder="Enter Password" required><i class="fa-solid fa-eye-slash toggle-password" onclick="togglePassword('password', this)"></i></div></div>
            <div class="form-group"><div class="input-icon"><i class="fa-solid fa-lock"></i></div><div class="input-wrapper"><input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required><i class="fa-solid fa-eye-slash toggle-password" onclick="togglePassword('confirm_password', this)"></i></div></div>

            <button type="submit" class="btn-signup">Sign Up</button>
            <div class="footer-text">Already have an account? <a href="login_page.php">Login</a></div>
        </form>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
   <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let map, marker;
        let tempLat = '', tempLng = ''; 

        function openMap() {
            document.getElementById('mapModal').style.display = 'block';

            if (!map) {
                map = L.map('fullMap').setView([23.8103, 90.4125], 13);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(map);

                map.on('click', function(e) {
                    placeMarker(e.latlng);
                });

                // Try to get location automatically
                getMyLocation();
            }
            setTimeout(() => { map.invalidateSize(); }, 300);
        }

        // 🔥 IMPROVED LOCATION FUNCTION
        function getMyLocation() {
            const gpsBtn = document.getElementById('gpsBtn');
            const msg = document.getElementById('map-msg');

            // Check if browser supports Geolocation
            if (!navigator.geolocation) {
                alert("Geolocation is not supported by your browser");
                return;
            }

            // Check if context is secure (HTTPS or Localhost)
            if (window.location.protocol !== 'https:' && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
                alert("GPS Location only works on HTTPS or Localhost!");
                msg.innerText = "GPS blocked: Not HTTPS.";
                return;
            }

            gpsBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
            msg.innerText = "Locating you...";
            
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    const latlng = { lat: lat, lng: lng };

                    map.setView(latlng, 16);
                    placeMarker(latlng);
                    msg.innerText = "Found your location!";
                    gpsBtn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i>';
                },
                (error) => {
                    console.error("GPS Error:", error);
                    let errorMsg = "Unable to retrieve location.";
                    if(error.code == 1) errorMsg = "Permission Denied. Please Allow Location.";
                    if(error.code == 2) errorMsg = "Position Unavailable (Check GPS/Network).";
                    if(error.code == 3) errorMsg = "Timeout.";
                    
                    msg.innerText = errorMsg;
                    alert(errorMsg);
                    gpsBtn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i>';
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }

        // 🔥 IMPROVED SEARCH FUNCTION (Fixes Network Error)
        async function manualSearch() {
            const query = document.getElementById('customSearchInput').value;
            const btn = document.getElementById('searchBtn');
            const msg = document.getElementById('map-msg');

            if(!query) { alert("Please enter a location name."); return; }

            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
            btn.disabled = true;
            msg.innerText = "Searching...";

            try {
                // Using a specific user-agent approximation via headers usually helps, 
                // but strictly speaking browser fetch controls headers.
                // We add 'addressdetails=1' to get more info.
                const url = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&addressdetails=1&limit=1`;
                
                const response = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error(`Server Error: ${response.status}`);
                }

                const data = await response.json();

                if (data && data.length > 0) {
                    const lat = parseFloat(data[0].lat);
                    const lon = parseFloat(data[0].lon);
                    const latlng = { lat: lat, lng: lon };

                    map.setView(latlng, 15);
                    placeMarker(latlng);
                    msg.innerText = "Found: " + data[0].display_name.split(',')[0];
                } else {
                    msg.innerText = "Location not found.";
                    alert("Location not found! Try a wider area (e.g. 'Dhaka' instead of specific road).");
                }
            } catch (error) {
                console.error("Search Error:", error);
                msg.innerText = "Connection Failed. See Console (F12).";
                alert("Network Error: Could not connect to Map Server.\nCheck your internet connection.");
            } finally {
                btn.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i> Search';
                btn.disabled = false;
            }
        }

        document.getElementById("customSearchInput").addEventListener("keypress", function(event) {
            if (event.key === "Enter") {
                event.preventDefault();
                manualSearch();
            }
        });

        function placeMarker(latlng) {
            tempLat = latlng.lat.toFixed(6);
            tempLng = latlng.lng.toFixed(6);

            if (marker) {
                marker.setLatLng(latlng);
            } else {
                marker = L.marker(latlng).addTo(map);
            }
            document.getElementById('map-msg').innerText = `Selected: ${tempLat}, ${tempLng}`;
        }

        function confirmLocation() {
            if (tempLat === '' || tempLng === '') {
                alert("Please click on the map to place a PIN first!");
                return;
            }
            document.getElementById('lat').value = tempLat;
            document.getElementById('lng').value = tempLng;

            const statusDiv = document.getElementById('loc-status');
            statusDiv.style.display = 'block';
            statusDiv.innerHTML = `<i class="fa-solid fa-check-circle"></i> Location Selected!<br><small>(${tempLat}, ${tempLng})</small>`;
            
            closeMap();
        }

        function closeMap() {
            document.getElementById('mapModal').style.display = 'none';
        }

        function togglePassword(inputId, icon) {
            const input = document.getElementById(inputId);
            if (input.type === "password") {
                input.type = "text"; icon.classList.replace("fa-eye-slash", "fa-eye");
            } else {
                input.type = "password"; icon.classList.replace("fa-eye", "fa-eye-slash");
            }
        }

        function toggleAgencyFields(role) {
            const nameInput = document.getElementById('full_name');
            const nameIcon = document.querySelector('#name-icon i');
            const agencyFields = document.getElementById('agency-fields');
            const agencyInputs = agencyFields.querySelectorAll('input:not([type="hidden"])');

            if (role === 'Agency') {
                nameInput.placeholder = "Agency Name";
                nameIcon.className = "fa-solid fa-building-shield";
                agencyFields.style.display = "block";
                agencyInputs.forEach(input => input.required = true);
            } else {
                nameInput.placeholder = "Full Name";
                nameIcon.className = "fa-solid fa-user";
                agencyFields.style.display = "none";
                agencyInputs.forEach(input => input.required = false);
            }
        }
    </script>
</body>
</html>