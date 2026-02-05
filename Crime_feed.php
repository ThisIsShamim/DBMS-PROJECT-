<?php
session_start();

$conn = new mysqli("localhost", "root", "", "crime_alert_map_01");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);


$curr_user_id = $_SESSION['user_id'] ?? "";
$user_role = "Public";

if (!empty($curr_user_id)) {
    $stmt = $conn->prepare("SELECT role FROM User WHERE user_id = ?");
    $stmt->bind_param("i", $curr_user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if($user_data = $res->fetch_assoc()){
        $user_role = $user_data['role'];
    }
}


$totalReports = $conn->query("SELECT COUNT(*) as count FROM UserCrimeReport")->fetch_assoc()['count'];
$verifiedReports = $conn->query("SELECT COUNT(*) as count FROM UserCrimeReport WHERE report_status = 'Validated'")->fetch_assoc()['count'];
$criticalReports = $conn->query("SELECT COUNT(*) as count FROM UserCrimeReport ucr JOIN CrimeType ct ON ucr.crime_type_id = ct.crime_type_id WHERE ct.severity_level >= 4")->fetch_assoc()['count'];
$last24h = $conn->query("SELECT COUNT(*) as count FROM UserCrimeReport WHERE report_time >= NOW() - INTERVAL 1 DAY")->fetch_assoc()['count'];


$crimeTypesRaw = $conn->query("SELECT DISTINCT crime_name FROM CrimeType");


$feedQuery = $conn->query("
    SELECT 
        ucr.report_id, ucr.report_description, ucr.report_time, ucr.report_status,
        ucr.reporter_lat, ucr.reporter_lng,
        ct.crime_name, ct.severity_level,
        l.area_name, l.latitude as loc_lat, l.longitude as loc_lng,
        (SELECT file_path FROM CrimeEvidence WHERE report_id = ucr.report_id LIMIT 1) as evidence_file
    FROM UserCrimeReport ucr
    LEFT JOIN CrimeType ct ON ucr.crime_type_id = ct.crime_type_id
    LEFT JOIN Location l ON ucr.location_id = l.location_id
    ORDER BY ucr.report_time DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professional Crime Feed with Map</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .filter-btn.active { background-color: #1d4ed8; color: white; border-color: #1d4ed8; }
        .filter-collapsed { max-height: 0; opacity: 0; overflow: hidden; margin-bottom: 0; }
        .filter-expanded { max-height: 500px; opacity: 1; margin-bottom: 2rem; transition: all 0.4s ease; }
        .hidden-card { display: none; }
        #map { border-radius: 12px; }
    </style>
</head>
<body class="p-4 md:p-8">

    <div class="max-w-5xl mx-auto">
     <div class="flex justify-between items-center mb-6 bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
            <div class="flex items-center gap-4">
                <div class="bg-red-600 p-3 rounded-xl text-white"><i class="fa-solid fa-tower-broadcast animate-pulse"></i></div>
                <div>
                    <h1 class="text-2xl font-800 text-slate-800">Live Crime Feed</h1>
                    <p class="text-slate-400 text-xs font-semibold">Incident reports with active crime areas</p>
                </div>
            </div>

            <div class="flex gap-3">
                <a href="index.php" class="bg-slate-800 text-white px-5 py-2.5 rounded-xl font-bold text-sm hover:bg-slate-700 transition flex items-center gap-2 shadow-sm">
                    <i class="fa-solid fa-house"></i> Home
                </a>

                <button onclick="toggleFilters()" class="bg-blue-50 text-blue-600 px-5 py-2.5 rounded-xl font-bold text-sm hover:bg-blue-100 transition flex items-center gap-2">
                    <i class="fa-solid fa-sliders"></i> Filters
                </button>
            </div>
        </div>

        <div id="filterSection" class="filter-collapsed bg-white rounded-2xl border border-slate-100 mb-6 shadow-sm">
            <div class="p-6">
                <div class="grid md:grid-cols-2 gap-8 mb-6">
                    <div>
                        <h3 class="font-bold text-slate-700 mb-3 text-sm uppercase">Crime Type</h3>
                        <div class="flex flex-wrap gap-2">
                            <button class="filter-btn active px-4 py-2 border rounded-full text-xs font-bold" onclick="setFilter('type', 'All', this)">All</button>
                            <?php $crimeTypesRaw->data_seek(0); while($ct = $crimeTypesRaw->fetch_assoc()): ?>
                                <button class="filter-btn px-4 py-2 border rounded-full text-xs font-bold" onclick="setFilter('type', '<?= $ct['crime_name'] ?>', this)"><?= $ct['crime_name'] ?></button>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-700 mb-3 text-sm uppercase">Severity</h3>
                        <div class="flex flex-wrap gap-2">
                            <button class="filter-btn active px-4 py-2 border rounded-full text-xs font-bold" onclick="setFilter('severity', 'All', this)">All</button>
                            <button class="filter-btn px-4 py-2 border rounded-full text-xs font-bold" onclick="setFilter('severity', 'Critical', this)">Critical</button>
                            <button class="filter-btn px-4 py-2 border rounded-full text-xs font-bold" onclick="setFilter('severity', 'High', this)">High</button>
                        </div>
                    </div>
                </div>
                <input type="text" id="searchInput" onkeyup="filterReports()" placeholder="Search..." class="w-full px-4 py-3 bg-slate-50 border rounded-xl outline-none">
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white p-4 rounded-2xl border text-center">
                <p class="text-[10px] text-slate-400 font-black uppercase">Total</p>
                <h2 class="text-2xl font-black"><?= $totalReports ?></h2>
            </div>
            <div class="bg-white p-4 rounded-2xl border text-center text-emerald-600">
                <p class="text-[10px] text-emerald-500 font-black uppercase">Verified</p>
                <h2 class="text-2xl font-black"><?= $verifiedReports ?></h2>
            </div>
            <div class="bg-white p-4 rounded-2xl border text-center text-red-600">
                <p class="text-[10px] text-red-500 font-black uppercase">Critical</p>
                <h2 class="text-2xl font-black"><?= $criticalReports ?></h2>
            </div>
            <div class="bg-white p-4 rounded-2xl border text-center text-blue-600">
                <p class="text-[10px] text-blue-500 font-black uppercase">Last 24h</p>
                <h2 class="text-2xl font-black"><?= $last24h ?></h2>
            </div>
        </div>

        <div class="space-y-6" id="feedContainer">
            <?php while($row = $feedQuery->fetch_assoc()): 
                $sev = $row['severity_level'];
                $sevLabel = ($sev >= 5) ? 'Critical' : (($sev >= 4) ? 'High' : (($sev >= 3) ? 'Medium' : 'Low'));
                $color = ($sev >= 5) ? 'red' : (($sev >= 4) ? 'orange' : (($sev >= 3) ? 'amber' : 'blue'));
                $lat = $row['loc_lat'] ?? $row['reporter_lat'];
                $lng = $row['loc_lng'] ?? $row['reporter_lng'];
            ?>
            <div class="crime-card bg-white border-l-8 border-<?= $color ?>-500 rounded-2xl shadow-sm p-6" data-type="<?= $row['crime_name'] ?>" data-severity="<?= $sevLabel ?>">
                <div class="flex justify-between items-start mb-4">
                    <div class="flex flex-wrap gap-2">
                        <span class="bg-<?= $color ?>-50 text-<?= $color ?>-600 px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider"><?= $sevLabel ?></span>
                        <span class="bg-slate-100 text-slate-600 px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider"><?= $row['crime_name'] ?></span>
                    </div>
                    <span class="text-[10px] font-bold text-slate-300 uppercase tracking-widest">Case #<?= $row['report_id'] ?></span>
                </div>

                <p class="text-slate-500 text-sm leading-relaxed mb-6"><?= $row['report_description'] ?></p>

                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pt-5 border-t border-slate-50">
                    <div class="flex flex-wrap items-center gap-6 text-[11px] font-bold text-slate-400 uppercase">
                        <button onclick="openCrimeMap(<?= $lat ?>, <?= $lng ?>, '<?= $row['area_name'] ?>', '<?= $color ?>')" class="flex items-center gap-2 hover:text-blue-600 transition bg-slate-50 px-3 py-1.5 rounded-lg border">
                            <i class="fa-solid fa-location-crosshairs text-blue-500"></i> <?= $row['area_name'] ?? 'View Area' ?>
                        </button>
                        <span><i class="fa-regular fa-clock"></i> <?= date('M d, h:i A', strtotime($row['report_time'])) ?></span>
                    </div>

                    <?php if($row['evidence_file'] && ($user_role === 'Police' || $user_role === 'Admin')): ?>
                        <a href="<?= $row['evidence_file'] ?>" target="_blank" class="text-blue-600 text-xs font-black flex items-center gap-1 group">
                            <i class="fa-solid fa-file-invoice text-slate-300 group-hover:text-blue-500"></i> VIEW EVIDENCE
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <div id="mapModal" class="fixed inset-0 bg-slate-900/60 hidden items-center justify-center z-[1000] p-4 backdrop-blur-sm">
        <div class="bg-white rounded-3xl w-full max-w-3xl overflow-hidden shadow-2xl">
            <div class="p-5 border-b flex justify-between items-center">
                <div><h3 class="font-900 text-slate-800 text-lg uppercase">Crime Area Analysis</h3><p id="modalArea" class="text-xs text-slate-400 font-bold uppercase"></p></div>
                <button onclick="closeMap()" class="bg-slate-100 h-10 w-10 rounded-full flex items-center justify-center hover:text-red-500 transition shadow-inner">&times;</button>
            </div>
            <div id="map" class="w-full" style="height: 400px;"></div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let mainMap;
        let filters = { type: 'All', severity: 'All' };

        function toggleFilters() {
            const el = document.getElementById('filterSection');
            el.classList.toggle('filter-collapsed');
            el.classList.toggle('filter-expanded');
        }

        function setFilter(cat, val, btn) {
            btn.parentElement.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            filters[cat] = val;
            filterReports();
        }

        function filterReports() {
            const search = document.getElementById('searchInput').value.toLowerCase();
            document.querySelectorAll('.crime-card').forEach(card => {
                const typeMatch = (filters.type === 'All' || card.dataset.type === filters.type);
                const sevMatch = (filters.severity === 'All' || card.dataset.severity === filters.severity);
                const searchMatch = card.innerText.toLowerCase().includes(search);
                if (typeMatch && sevMatch && searchMatch) card.classList.remove('hidden-card');
                else card.classList.add('hidden-card');
            });
        }

        function openCrimeMap(lat, lng, area, color) {
            if(!lat || !lng) return alert("Location not found");
            document.getElementById('mapModal').classList.replace('hidden', 'flex');
            document.getElementById('modalArea').innerText = area;
            if (mainMap) mainMap.remove();
            mainMap = L.map('map').setView([lat, lng], 16);
            L.tileLayer('https://{s}.tile.osm.org/{z}/{x}/{y}.png').addTo(mainMap);
            const mapColor = (color === 'red') ? '#ef4444' : '#f59e0b';
            L.circle([lat, lng], { color: mapColor, fillOpacity: 0.2, radius: 200 }).addTo(mainMap);
            L.marker([lat, lng]).addTo(mainMap).bindPopup(area).openPopup();
        }

        function closeMap() { document.getElementById('mapModal').classList.replace('flex', 'hidden'); }
    </script>
</body>
</html>