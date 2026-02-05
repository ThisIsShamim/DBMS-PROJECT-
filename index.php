<?php
session_start();

$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");
if ($conn->connect_error) die("Connection failed: ".$conn->connect_error);

$user_id = $_SESSION['user_id'] ?? "";

// Reports Query
$reports = $conn->query("
    SELECT 
        ucr.report_id,
        ucr.report_description,
        l.latitude,
        l.longitude,
        ct.crime_name,
        ct.icon,
        ct.severity_level
    FROM UserCrimeReport ucr
    LEFT JOIN Location l ON ucr.location_id = l.location_id
    LEFT JOIN CrimeType ct ON ucr.crime_type_id = ct.crime_type_id
")->fetch_all(MYSQLI_ASSOC);

// Crime types for form
$crimeTypes = $conn->query("SELECT crime_type_id, crime_name FROM CrimeType")->fetch_all(MYSQLI_ASSOC);

// ✅ NEW: Police Departments Query (ডাটাবেস থেকে থানা লোড করা)
$policeStations = $conn->query("
    SELECT 
        department_name, 
        contact_number, 
        address, 
        latitude, 
        longitude 
    FROM PoliceDepartment 
    WHERE latitude IS NOT NULL AND longitude IS NOT NULL
")->fetch_all(MYSQLI_ASSOC);

//$conn->close();   ///  connection open kora 
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Crime Alert Map</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">

<style>


/* SEARCH BAR - TOP CENTER */
.search-box-container {
    position: absolute;
    top: 20px;               /* উপর থেকে দূরত্ব */
    left: 50%;               /* স্ক্রিনের মাঝ বরাবর ঠেলে দেওয়া */
    transform: translateX(-50%); /* সঠিক সেন্টারে আনার জন্য */
    z-index: 3000;           /* ম্যাপের উপরে */
    
    background: white;
    padding: 8px 15px;       /* একটু প্যাডিং বাড়ানো হলো */
    border-radius: 50px;     /* গোলাকার (Capsule) শেপ */
    box-shadow: 0 4px 15px rgba(0,0,0,0.2); /* সুন্দর শ্যাডো */
    display: flex;
    align-items: center;
    width: 400px;            /* সাইজ একটু বড় করা হলো */
    max-width: 90%;          /* মোবাইলের জন্য রেসপন্সিভ */
}

.search-box-container input {
    border: none;
    outline: none;
    padding: 8px;
    font-size: 16px;
    width: 100%;
    background: transparent;
}

.search-box-container button {
    background: #d93025;     /* লাল বাটন (Crime Map এর সাথে ভালো মানাবে) */
    color: white;
    border: none;
    padding: 10px;
    height: 40px;
    width: 40px;
    border-radius: 50%;      /* বাটনটি গোল করা হলো */
    cursor: pointer;
    font-size: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: 0.3s;
    margin-left: 10px;
}

.search-box-container button:hover {
    background: #b91c1c;
    transform: scale(1.1);   /* হোভার করলে একটু বড় হবে */
}
    /* --- CSS FOR LOGOUT/LOGIN BUTTON --- */
    .auth-btn {
        position: absolute;
        top: 15px;
        right: 15px;
        z-index: 1000;
        background: white;
        padding: 10px 20px;
        border-radius: 4px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.3);
        text-decoration: none;
        font-family: 'Roboto', sans-serif;
        font-weight: 500;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: background 0.2s;
    }
    
    .btn-logout { color: #d93025; border: 1px solid #fce8e6; }
    .btn-logout:hover { background: #fce8e6; }

    .btn-login { color: #1a73e8; border: 1px solid #e8f0fe; }
    .btn-login:hover { background: #e8f0fe; }

    /* Sidebar Style */
    .sidebar {
        position: fixed; top: 0; right: -400px; width: 350px; height: 100%;
        background: white; box-shadow: -2px 0 10px rgba(0,0,0,0.2);
        z-index: 2000; transition: right 0.3s ease; padding: 20px; overflow-y: auto;
    }
    .sidebar.active { right: 0; }
    .close-sidebar { float: right; font-size: 24px; cursor: pointer; color: #333; }
    
    /* Form Group Spacing */
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
    .form-group select, .form-group textarea, .form-group input[type="file"] {
        width: 100%; box-sizing: border-box; /* Fixes padding overflow */
    }
</style>
</head>

<body>

<div class="search-box-container">
    <input type="text" id="searchAddress" placeholder="Search location (e.g. Mirpur 10)...">
    <button onclick="searchLocation()">
        <i class="fa-solid fa-magnifying-glass"></i>
    </button>
</div>

<?php include 'index_sidebar.php'; ?>

    <div id="map"></div>

    <?php if(!empty($user_id)): ?>
        <a href="logout.php" class="auth-btn btn-logout" onclick="return confirm('Are you sure you want to logout?');">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
    <?php else: ?>
        <a href="login_page.php" class="auth-btn btn-login">
            <i class="fa-solid fa-right-to-bracket"></i> Login
        </a>
    <?php endif; ?>
    
    <div id="reportBtn">🚨 Report Crime</div>
    <div id="myLocationBtn"><i class="fa-solid fa-location-crosshairs"></i></div>

    <div id="reportSidebar" class="sidebar">
        <span class="close-sidebar" onclick="document.getElementById('reportSidebar').classList.remove('active')">&times;</span>
        <div id="sidebarContent" style="margin-top: 40px;">Loading details...</div>
    </div>

    <div id="reportModal">
        <div id="reportBox">
            <span id="closeBtn">✖</span>
            <h3>Report a Crime</h3>

            <form id="crimeForm">
                <input type="hidden" name="user_id" value="<?= htmlspecialchars($user_id) ?>">

                <div class="form-group">
                    <label>Crime Type:</label>
                    <select name="crime_type_id" required>
                        <option value="">Select Crime</option>
                        <?php foreach($crimeTypes as $c): ?>
                        <option value="<?= $c['crime_type_id'] ?>">
                            <?= htmlspecialchars($c['crime_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description:</label>
                    <textarea name="description" placeholder="Describe what happened..." required></textarea>
                </div>

                <div class="form-group" style="margin: 10px 0;">
                    <label style="display:block; font-weight:500; margin-bottom:5px;">
                        <i class="fa-solid fa-paperclip"></i> Evidence (Photo/Video):
                    </label>
                    <input type="file" name="evidence[]" multiple accept="image/*,video/*,.pdf" 
                           style="border: 1px dashed #ccc; padding: 10px; background: #f9f9f9;">
                    <small style="color: #666; font-size: 11px;">Max size: 10MB per file.</small>
                </div>

                <button type="button" id="selectLocationBtn" style="margin-top: 10px;">
                    <i class="fa-solid fa-map-pin"></i> Select Crime Location
                </button>

                <input type="hidden" id="lat" name="latitude">
                <input type="hidden" id="lng" name="longitude">
                <input type="hidden" id="city" name="city"> <input type="hidden" id="area" name="area">
<input type="hidden" id="block" name="block">
                <input type="hidden" id="reporter_lat" name="reporter_lat">
                <input type="hidden" id="reporter_lng" name="reporter_lng">

                <button type="submit" style="background: #d93025; margin-top: 15px;">Submit Report</button>
            </form>
        </div>
    </div>
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>
// ================= PHP TO JS =================
var isLoggedIn = <?= json_encode(!empty($user_id)) ?>;

// ================= MAP INIT =================
var map = L.map('map').setView([23.8103, 90.4125], 12);

// ... Map Initialization code ...

// ================= DATABASE POLICE STATIONS =================
// ✅ PHP থেকে ডাটা JS এ আনা
var dbPoliceStations = <?= json_encode($policeStations) ?>;

// ডাটাবেস এর থানার জন্য আলাদা আইকন (একটু গাঢ় নীল রঙের যাতে চেনা যায়)
var dbPoliceIcon = L.divIcon({
    html: `<i class="fa-solid fa-building-user" style="color: #003366; font-size: 22px; background: white; padding: 7px; border-radius: 50%; border: 2px solid #003366; box-shadow: 0 0 8px rgba(0,0,0,0.5);"></i>`,
    className: "", 
    iconSize: [36,36],
    iconAnchor: [18, 18], // Icon center align করার জন্য
    popupAnchor: [0, -20]
});

// লুপ চালিয়ে ম্যাপে বসানো
dbPoliceStations.forEach(station => {
    // ল্যাট-লং স্ট্রিং হলে ফ্লোটে কনভার্ট করা
    let lat = parseFloat(station.latitude);
    let lng = parseFloat(station.longitude);

    if(lat && lng) {
        L.marker([lat, lng], {icon: dbPoliceIcon})
         .addTo(map)
         .bindPopup(`
             <div style="text-align:center;">
                 <h4 style="margin:0; color:#003366;">👮 ${station.department_name}</h4>
                 <p style="margin:5px 0; font-size:13px;">${station.address || "Address not available"}</p>
                 <hr style="margin:5px 0; border:0; border-top:1px solid #ccc;">
                 <a href="tel:${station.contact_number}" style="color:#d93025; font-weight:bold; text-decoration:none;">
                    <i class="fa-solid fa-phone"></i> ${station.contact_number || "N/A"}
                 </a>
             </div>
         `);
    }
});

// ================= EXISTING LOGIC (OVERPASS API) =================
// আপনার আগের showNearbyPoliceStations ফাংশনটি নিচে থাকবে...

/*

// ১. আইকনগুলো যেমন ছিল তেমনই থাকবে
var policeIcon = L.divIcon({
    html: `<i class="fa-solid fa-building-shield" style="color: #1a73e8; font-size: 20px; background: white; padding: 5px; border-radius: 50%; border: 2px solid #1a73e8; box-shadow: 0 0 8px rgba(0,0,0,0.4);"></i>`,
    className: "", iconSize: [30,30]
});

var policeBoxIcon = L.divIcon({
    html: `<i class="fa-solid fa-person-shelter" style="color: #16a34a; font-size: 18px; background: white; padding: 5px; border-radius: 50%; border: 2px solid #16a34a; box-shadow: 0 0 8px rgba(0,0,0,0.4);"></i>`,
    className: "", iconSize: [28,28]
});


// আগের কোনো এরিয়া সার্কেল থাকলে তা মুছে ফেলার জন্য ভেরিয়েবল
var currentCoverageCircle = null;
var currentCoverageLayer = null; // পলিগন লেয়ার স্টোর করার জন্য

function showNearbyPoliceStations(lat, lng) {
    // এই কুয়েরিটি এখন থানার লোকেশন এবং তাদের সীমানা (way/relation) দুটোই খুঁজবে
    const query = `
        [out:json][timeout:25];
        (
          node["amenity"="police"](around:5000, ${lat}, ${lng});
          way["amenity"="police"](around:5000, ${lat}, ${lng});
          relation["amenity"="police"](around:5000, ${lat}, ${lng});
        );
        out body;
        >;
        out skel qt;
    `;
    
    const url = 'https://overpass-api.de/api/interpreter?data=' + encodeURIComponent(query);

    fetch(url)
        .then(res => res.json())
        .then(data => {
            if (data.elements) {
                // ১. প্রথমে নোডগুলো (Markers) ফিল্টার করে ম্যাপে বসাই
                const nodes = data.elements.filter(e => e.type === "node");
                
                nodes.forEach(station => {
                    let sLat = station.lat;
                    let sLon = station.lon;
                    let name = station.tags.name || "Police Unit";
                    let isBox = (station.tags.police === 'police_box' || name.toLowerCase().includes('box'));
                    let currentIcon = isBox ? policeBoxIcon : policeIcon;

                    let marker = L.marker([sLat, sLon], {icon: currentIcon}).addTo(map);

                    marker.on('click', function() {
                        if (currentCoverageLayer) map.removeLayer(currentCoverageLayer);

                        // ২. ওভারল্যাপ কমাতে আমরা "Circle-to-Polygon" জেনারেটর ব্যবহার করছি
                        // যা ক্লিক করা স্টেশনের জন্য একটি নির্দিষ্ট সীমানা তৈরি করবে
                        let sides = 12; // ১২ কোণা পলিগন (স্মুথ দেখাবে)
                        let radius = isBox ? 0.003 : 0.01; 
                        let points = [];

                        for (let i = 0; i < sides; i++) {
                            let angle = (i / sides) * Math.PI * 2;
                            points.push([
                                sLat + Math.sin(angle) * radius,
                                sLon + Math.cos(angle) * radius
                            ]);
                        }

                        // ৩. পলিগন স্টাইল (ওভারল্যাপ কমানোর জন্য ট্রান্সপারেন্ট বর্ডার)
                        currentCoverageLayer = L.polygon(points, {
                            color: isBox ? '#16a34a' : '#1a73e8',
                            fillColor: isBox ? '#16a34a' : '#1a73e8',
                            fillOpacity: 0.1, // অনেক হালকা রঙ যাতে নিচের রাস্তা দেখা যায়
                            weight: 3,
                            dashArray: '10, 10',
                            lineJoin: 'round'
                        }).addTo(map);

                        marker.bindPopup(`<b>${name}</b><br>Station Jurisdiction Area`).openPopup();
                    });
                });
            }
        })
        .catch(err => console.error("Error:", err));      
}

*/
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 22 }).addTo(map);

// ================= LOAD REPORTS =================
var dbReports = <?= json_encode($reports) ?>;

dbReports.forEach(r => {
    if(r.latitude && r.longitude){
        let iconClass = r.icon || "fa-solid fa-location-dot";
        let icon = L.divIcon({
            html: `<i class="${iconClass} crime-icon sev-${r.severity_level}"></i>`,
            className: "", iconSize: [30,30]
        });

        var marker = L.marker([r.latitude, r.longitude], {icon}).addTo(map);

        // Sidebar Logic
        marker.on('click', function() {
            var sidebar = document.getElementById('reportSidebar');
            var content = document.getElementById('sidebarContent');
            sidebar.classList.add('active');
            content.innerHTML = '<div style="text-align:center; padding:30px;"><i class="fa-solid fa-spinner fa-spin"></i> Loading...</div>';

            fetch(`get_report_details.php?id=${r.report_id}`)
                .then(res => res.text())
                .then(html => content.innerHTML = html)
                .catch(err => content.innerHTML = "Error loading details.");
            
            map.flyTo([r.latitude, r.longitude], 16);
        });
    }
});

// ================= REPORT BUTTON (LOGIN CHECK) =================
document.getElementById('reportBtn').addEventListener('click', function() {
    if (!isLoggedIn) {
        alert("⚠️ You must log in to report a crime!");
        window.location.href = "login.php"; // Ensure this matches your actual login page file name
    } else {
        document.getElementById('reportModal').style.display = 'flex';
    }
});

document.getElementById("closeBtn").onclick = () => document.getElementById("reportModal").style.display = "none";

// ... আগের কোড (উপরে যা ছিল তাই থাকবে) ...

/// ================= GEOLOCATION & CIRCLE (UPDATED) =================
let userCircle = null; 

window.onload = () => {
    // ১. পারমিশন এবং ব্রাউজার সাপোর্ট চেক
    if (!navigator.geolocation) {
        alert("আপনার ব্রাউজারে জিওলোকেশন সাপোর্ট করছে না।");
        return;
    }

    navigator.geolocation.getCurrentPosition(
        // Success Function
        (pos) => {
            let lat = pos.coords.latitude;
            let lng = pos.coords.longitude;

            console.log("Location Found:", lat, lng); // কনসোলে চেক করুন

            // পুলিশ স্টেশন খোঁজা
            if(typeof showNearbyPoliceStations === "function"){
                showNearbyPoliceStations(lat, lng);
            }
            
            // ম্যাপ ফোকাস করা
            map.setView([lat, lng], 16);

            // ইউজার মার্কার তৈরি
            L.marker([lat, lng]).addTo(map)
                .bindPopup("📍 আপনি এখানে আছেন")
                .openPopup();

            // ফর্মের ইনপুটে ভ্যালু সেট করা
            document.getElementById("reporter_lat").value = lat;
            document.getElementById("reporter_lng").value = lng;

            // ৫ মিটারের সার্কেল
            if(userCircle) map.removeLayer(userCircle); 

            userCircle = L.circle([lat, lng], {
                color: 'blue',        
                fillColor: '#30f',    
                fillOpacity: 0.2,     
                radius: 20            // একটু বাড়িয়ে ২০ মিটার দিলাম যাতে স্পষ্ট দেখা যায়
            }).addTo(map);
        },
        // Error Function (এটা আপনার কোডে ছিল না)
        (error) => {
            console.warn("Location Error:", error);
            if (error.code === 1) {
                alert("⚠️ আপনি লোকেশন পারমিশন ডিনাই (Block) করেছেন। ব্রাউজার সেটিংস থেকে Allow করুন।");
            } else if (error.code === 2) {
                alert("⚠️ লোকেশন পাওয়া যাচ্ছে না (GPS সিগনাল সমস্যা)।");
            } else if (error.code === 3) {
                alert("⚠️ লোকেশন রিকোয়েস্ট টাইমআউট হয়েছে।");
            } else {
                alert("⚠️ অজানা কারণে লোকেশন লোড হয়নি।");
            }
        },
        // Options
        {
            enableHighAccuracy: true, // সঠিক লোকেশনের জন্য
            timeout: 10000,           // ১০ সেকেন্ড অপেক্ষা করবে
            maximumAge: 0
        }
    );
};
// ================= MY LOCATION BUTTON (Updated) =================
document.getElementById("myLocationBtn").onclick = () => {
    if(navigator.geolocation){
        navigator.geolocation.getCurrentPosition(pos => {
            let lat = pos.coords.latitude;
            let lng = pos.coords.longitude;

            map.setView([lat, lng], 18); // জুম লেভেল বাড়িয়ে দেওয়া হলো

            // বাটনে ক্লিক করলেও সার্কেল আপডেট হবে
            if(userCircle) map.removeLayer(userCircle);

            userCircle = L.circle([lat, lng], {
                color: 'blue',
                fillColor: '#30f',
                fillOpacity: 0.2,
                radius: 5          // ৫ মিটার
            }).addTo(map);
        });
    }
};

// ... বাকি কোড (নিচে যা ছিল তাই থাকবে) ...

// ================= SELECT CRIME LOCATION =================
let selectingLocation = false;
let tempMarker = null;

document.getElementById("selectLocationBtn").onclick = () => {
    selectingLocation = true;
    alert("Click on map to select crime location");
    document.getElementById("reportModal").style.display = "none";
};

map.on('click', e => {
    if(!selectingLocation) return;
    
    let lat = e.latlng.lat.toFixed(6);
    let lng = e.latlng.lng.toFixed(6);
    
    document.getElementById("lat").value = lat;
    document.getElementById("lng").value = lng;
    document.getElementById("area").value = "ঠিকানা খোঁজা হচ্ছে...";

    if(tempMarker) map.removeLayer(tempMarker);
    tempMarker = L.marker([lat,lng]).addTo(map).bindPopup("📍 Location Selecting...").openPopup();

    const apiKey = 'pk.6221e169eec65707f5b2dac5cce96de5'; 
    const url = `https://us1.locationiq.com/v1/reverse.php?key=${apiKey}&lat=${lat}&lon=${lng}&format=json`;

    fetch(url)
        .then(res => res.json())
        .then(data => {
            let addr = data.address || {};
            
            // ১. ফুল অ্যাড্রেস (Area কলামে সেভ করার জন্য)
            let fullAddress = data.display_name; 
            
            // ২. সিটি বের করা (City কলামে সেভ করার জন্য)
            let cityName = addr.city || addr.town || addr.village || addr.state_district || "Unknown City";
            
            // ৩. রাস্তা বা ব্লক
            let roadName = addr.road || addr.suburb || "Unknown Road";

            // সঠিক ID ধরে ভ্যালুগুলো ইনপুটে পাঠানো
            document.getElementById("area").value = fullAddress; 
            document.getElementById("city").value = cityName;  // এখানে ডাটা যাচ্ছে
            document.getElementById("block").value = roadName;

            tempMarker.setPopupContent(`📍 ${fullAddress}`).openPopup();
        })
        .catch(err => {
            console.error("Error:", err);
            document.getElementById("area").value = "Error fetching address";
        });

    selectingLocation = false;
    document.getElementById("reportModal").style.display = "flex";
});
// ================= SUBMIT FORM (Updated for File Upload) =================
document.getElementById("crimeForm").onsubmit = e => {
    e.preventDefault();
    
    // FormData automatically captures file inputs because of name="evidence[]"
    let formData = new FormData(e.target);

    fetch("save_user_crime.php", { 
        method: "POST", 
        body: formData 
    })
    .then(r => r.text())
    .then(msg => { 
        alert(msg); 
        location.reload(); 
    })
    .catch(error => console.error('Error:', error));
};




// ================= SEARCH FUNCTION =================
async function searchLocation() {
    let query = document.getElementById('searchAddress').value;
    
    if (!query) {
        alert("Please enter a location name!");
        return;
    }

    // লোডিং বুঝানোর জন্য বাটনের আইকন চেঞ্জ
    let btn = document.querySelector('.search-box-container button');
    let originalIcon = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

    try {
        // OpenStreetMap API কল করা হচ্ছে
        const response = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}`);
        const data = await response.json();

        if (data && data.length > 0) {
            let lat = data[0].lat;
            let lon = data[0].lon;
            
            // ১. ম্যাপ সেখানে নিয়ে যাবে
            map.setView([lat, lon], 16);

            // ২. একটি মার্কার বসাবে
            L.marker([lat, lon]).addTo(map)
                .bindPopup(`<b>🔍 Found:</b><br>${data[0].display_name}`)
                .openPopup();
                
        } else {
            alert("Location not found! Try searching with City name.");
        }
    } catch (error) {
        console.error("Search Error:", error);
        alert("Network Error or API Issue.");
    } finally {
        // বাটন আগের অবস্থায় ফিরিয়ে আনা
        btn.innerHTML = originalIcon;
    }
}

// এন্টার (Enter) চাপলে সার্চ হবে
document.getElementById("searchAddress").addEventListener("keypress", function(event) {
    if (event.key === "Enter") {
        searchLocation();
    }
});
</script>

<div id="safetyFilterModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:5000; align-items:center; justify-content:center;">
    <div style="background:white; padding:25px; border-radius:10px; width:90%; max-width:400px; position:relative;">
        <span onclick="document.getElementById('safetyFilterModal').style.display='none'" style="position:absolute; right:15px; top:10px; cursor:pointer; font-size:24px;">&times;</span>
        
        <h3 style="margin-top:0; color:#1a73e8;"><i class="fa-solid fa-sliders"></i> Customize Search</h3>
        
        <div style="margin-bottom:15px;">
            <label style="font-weight:bold;">Select Radius (KM):</label>
            <input type="number" id="userRadius" value="1" min="0.5" max="10" step="0.5" style="width:100%; padding:8px; margin-top:5px; border:1px solid #ccc; border-radius:5px;">
        </div>

        <div style="margin-bottom:15px;">
            <label style="font-weight:bold;">Select Crime Types:</label>
            <div style="max-height:150px; overflow-y:auto; border:1px solid #eee; padding:10px; margin-top:5px; background:#f9f9f9;">
                <label style="display:block; margin-bottom:5px;">
                    <input type="checkbox" id="selectAllCrimes" checked> <b>Select All</b>
                </label>
                <hr style="margin:5px 0;">
                <?php foreach($crimeTypes as $ct): ?>
                    <label style="display:block; margin-bottom:5px;">
                        <input type="checkbox" class="crime-checkbox" value="<?= $ct['crime_type_id'] ?>" checked> 
                        <?= htmlspecialchars($ct['crime_name']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <button id="startAnalysisBtn" style="background:#d93025; color:white; width:100%; padding:12px; border:none; border-radius:5px; font-weight:bold; cursor:pointer;">
            <i class="fa-solid fa-search"></i> Scan Area
        </button>
    </div>
</div>

<div id="safetyResultModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:5001; align-items:center; justify-content:center;">
    <div style="background:white; padding:30px; border-radius:12px; width:90%; max-width:350px; text-align:center; position:relative;">
        <span onclick="closeResultModal()" style="position:absolute; right:15px; top:10px; cursor:pointer; font-size:24px;">&times;</span>
        
        <div id="resIcon" style="font-size:50px; margin-bottom:15px;"></div>
        <h2 id="resTitle" style="margin:0; font-weight:bold;"></h2>
        <p id="resDesc" style="color:#666; font-size:14px; margin-top:10px;"></p>
        
        <div style="background:#f8f9fa; padding:10px; border-radius:8px; margin-top:15px; text-align:left; font-size:13px;">
            <strong>Found in Circle:</strong> <span id="totalFound" style="font-weight:bold;">0</span> Reports<br>
            <hr>
            🔴 High Severity: <span id="cHigh">0</span><br>
            🟠 Medium Severity: <span id="cMed">0</span><br>
            🔵 Low Severity: <span id="cLow">0</span>
        </div>

        <button onclick="closeResultModal()" style="background:#1a73e8; color:white; border:none; padding:10px 20px; border-radius:50px; margin-top:20px; cursor:pointer;">OK</button>
        <button onclick="location.reload()" style="background:#555; color:white; border:none; padding:10px 20px; border-radius:50px; margin-top:20px; cursor:pointer;">Reset Map</button>
    </div>
</div>
</body>
</html>