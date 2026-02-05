<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safe Route Finder | Multi-Path Logic</title>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body { margin: 0; padding: 0; font-family: 'Inter', sans-serif; background: #f4f7f6; }
        #map { height: 100vh; width: 100%; z-index: 1; }
        
        .info-panel {
            position: absolute; top: 20px; left: 20px; z-index: 1000;
            background: white; padding: 20px; border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1); width: 320px;
        }

        .legend {
            display: flex; gap: 10px; margin-top: 10px; font-size: 12px;
        }
        .legend-item { display: flex; align-items: center; gap: 5px; }
        .dot { width: 10px; height: 10px; border-radius: 50%; }

        .btn-action {
            width: 100%; padding: 12px; border: none; border-radius: 10px;
            font-weight: bold; cursor: pointer; transition: 0.3s; margin-top: 15px;
            background: #1a73e8; color: white;
        }
        
        .leaflet-routing-container { display: none !important; }
    </style>
</head>
<body>

    <div class="info-panel">
        <h3 style="margin:0; color:#333;"><i class="fa-solid fa-person-walking"></i> Safe Route (Walking)</h3>
        <p style="font-size: 13px; color: #666; margin: 5px 0;">Comparing multiple paths...</p>
        
        <div id="status-msg" style="font-size: 14px; margin-top: 10px; font-weight: bold; color: #1a73e8;">
            Loading Map...
        </div>

        <div class="legend">
            <div class="legend-item"><div class="dot" style="background: #2ecc71;"></div> Safe</div>
            <div class="legend-item"><div class="dot" style="background: #3498db;"></div> Moderate</div>
            <div class="legend-item"><div class="dot" style="background: #e74c3c;"></div> Risky</div>
        </div>

        <button class="btn-action" onclick="resetMap()">Reset Route</button>
    </div>

    <div id="map"></div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.js"></script>

    <script>
        var map = L.map('map').setView([23.8103, 90.4125], 14); 
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

        var startPoint = null, endPoint = null;
        var routingControl = null;
        var routePolylines = []; 
        var crimeData = []; 

        
        function loadCrimePoints() {
            var dummyCrimes = [
                
                { lat: 23.815, lng: 90.415, severity: 9 }, 
                { lat: 23.813, lng: 90.418, severity: 7 },
                { lat: 23.818, lng: 90.412, severity: 8 },
                { lat: 23.805, lng: 90.400, severity: 3 }, 
                { lat: 23.795, lng: 90.415, severity: 6 },
            ];

            crimeData = dummyCrimes; 
            renderCrimePoints(crimeData);
            document.getElementById('status-msg').innerText = "Click logic: Start -> End";
        }

        function renderCrimePoints(data) {
            data.forEach(crime => {
                var color = crime.severity >= 5 ? '#e74c3c' : '#f1c40f';
                L.circleMarker([crime.lat, crime.lng], {
                    radius: 8, fillColor: color, color: "white", weight: 2, fillOpacity: 0.6
                }).bindPopup(`Danger Level: ${crime.severity}`).addTo(map);
            });
        }

        loadCrimePoints();

        
        map.on('click', function(e) {
            if (startPoint && endPoint) return; 

            if (!startPoint) {
                startPoint = e.latlng;
                L.marker(startPoint).bindPopup("Start").addTo(map).openPopup();
                document.getElementById('status-msg').innerText = "Select Destination Point";
            } else {
                endPoint = e.latlng;
                L.marker(endPoint).bindPopup("Destination").addTo(map).openPopup();
                document.getElementById('status-msg').innerText = "Analyzing Paths...";
                calculateSafeRoutes(startPoint, endPoint);
            }
        });

        
        function calculateSafeRoutes(start, end) {
            if(routingControl) map.removeControl(routingControl);

            routingControl = L.Routing.control({
                waypoints: [start, end],
                router: L.Routing.osrmv1({
                    serviceUrl: 'https://router.project-osrm.org/route/v1',
                    
                    
                    profile: 'walking', 
                    
                    requestParameters: {
                        alternatives: true,
                        steps: true
                    }
                }),
                lineOptions: { styles: [{ opacity: 0 }] }, 
                show: false,
                addWaypoints: false,
                fitSelectedRoutes: false 
            })
            .on('routesfound', function(e) {
                var routes = e.routes;
                console.log("Routes Found:", routes.length); 
                
                if (routes.length === 1) {
                    alert("Only 1 route found! Try selecting points further apart or in a grid area.");
                }
                
                processRoutes(routes);
            })
            .on('routingerror', function() {
                alert("Routing failed. Check internet or points.");
            })
            .addTo(map);
        }

        
        function processRoutes(routes) {
            routePolylines.forEach(p => map.removeLayer(p));
            routePolylines = [];

            var analyzedRoutes = routes.map((route, index) => {
                var riskScore = calculateRouteRiskScore(route.coordinates);
                return { route: route, score: riskScore, id: index };
            });

            
            analyzedRoutes.sort((a, b) => a.score - b.score);

            document.getElementById('status-msg').innerHTML = 
                `<span style="color:#2ecc71">${routes.length} paths found.</span><br>Green = Safest Path`;

            analyzedRoutes.forEach((item, idx) => {
                var color, weight, opacity, zIndex;

                if (idx === 0) {
                    
                    color = '#2ecc71'; 
                    weight = 8;
                    opacity = 1;
                    zIndex = 1000;
                } else if (item.score > 30) { 
                    color = '#e74c3c';
                    weight = 5;
                    opacity = 0.5;
                } else {
                    color = '#3498db'; 
                    weight = 5;
                    opacity = 0.5;
                }

                var polyline = L.polyline(item.route.coordinates, {
                    color: color, weight: weight, opacity: opacity, lineCap: 'round'
                }).addTo(map);

                
                var safetyText = idx === 0 ? "✅ Safest Option" : "⚠️ Alternative Path";
                polyline.bindPopup(`
                    <b>${safetyText}</b><br>
                    Risk Score: ${item.score}<br>
                    Distance: ${(item.route.summary.totalDistance / 1000).toFixed(2)} km
                `);

                if(idx === 0) polyline.bringToFront();
                routePolylines.push(polyline);
            });
        }

        
        function calculateRouteRiskScore(coords) {
            var totalRisk = 0;
            
            var thresholdDistance = 0.0004; 

            for (let i = 0; i < coords.length; i += 5) { 
                var point = coords[i];
                for (let c = 0; c < crimeData.length; c++) {
                    var crime = crimeData[c];
                    var dx = point.lat - crime.lat;
                    var dy = point.lng - crime.lng;
                    var distance = Math.sqrt(dx*dx + dy*dy);

                    if (distance < thresholdDistance) {
                        totalRisk += (crime.severity * 10);
                    }
                }
            }
            return Math.floor(totalRisk);
        }

        function resetMap() { window.location.reload(); }
    </script>
</body>
</html>