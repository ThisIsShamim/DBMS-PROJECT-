<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Risk Cost Analyzer (No Distance)</title>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.css" />

    <style>
        body { margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        #map { height: 100vh; width: 100%; }
        
        .info {
            position: absolute; top: 10px; right: 10px; z-index: 999;
            background: white; padding: 15px; width: 300px;
            border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        h3 { margin: 0 0 5px 0; color: #333; }
        
        .status-box {
            margin-top: 15px; padding: 10px; 
            background: #f8f9fa; border: 1px solid #ddd; border-radius: 5px;
            max-height: 400px; overflow-y: auto;
        }
        
        .route-card {
            background: #fff; border: 1px solid #ccc; 
            padding: 10px; margin-bottom: 10px; border-radius: 5px;
            font-size: 13px;
        }
        .route-card h4 { margin: 0 0 5px 0; font-size: 14px; text-decoration: underline; }
        
        /* কস্ট বক্স ডিজাইন */
        .cost-box {
            background: #333; color: #fff; 
            padding: 8px; text-align: center; 
            margin-top: 8px; border-radius: 4px;
            font-weight: bold; font-size: 16px;
        }
        
        /* নিরাপদ এবং ঝুঁকিপূর্ণ কালার */
        .safe { border-left: 6px solid #28a745; background: #eaffea; } /* সেইফ (সবুজ) */
        .danger { border-left: 6px solid #dc3545; background: #fff0f0; } /* ডেঞ্জার (লাল) */

        button {
            width: 100%; padding: 8px; margin-top: 10px;
            background: #007bff; color: white; border: none; border-radius: 4px;
            cursor: pointer; font-weight: bold;
        }
        button:hover { background: #0056b3; }
    </style>
</head>
<body>

    <div class="info">
        <h3>🛡️ Crime Risk Analyzer</h3>
        <small>Shows Cost based ONLY on Crime count</small>

        <div id="results" class="status-box">
            Waiting for input...
        </div>
        
        <button onclick="window.location.reload()">🔄 Reset</button>
    </div>

    <div id="map"></div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.js"></script>

    <script>
        var mapboxToken = 'pk.eyJ1Ijoic2hhbWltMTIzNDU2Nzg5IiwiYSI6ImNta2pvaDF2bDE0azAzZW9kbTJmb29iYWYifQ.UjhgQT5x_FwS7Gy_tFI_pg'; 

        var map = L.map('map').setView([23.8103, 90.4125], 13);

        L.tileLayer('https://api.mapbox.com/styles/v1/mapbox/streets-v11/tiles/{z}/{x}/{y}?access_token=' + mapboxToken, {
            attribution: '© Mapbox'
        }).addTo(map);

        // ==========================================
        // 🔴 ক্রাইম স্পট জেনারেশন
        // ==========================================
        var crimeSpots = []; 
        var centerLat = 23.8103, centerLng = 90.4125;

        for (var i = 0; i < 100; i++) {
            var lat = centerLat + (Math.random() - 0.5) * 0.10; 
            var lng = centerLng + (Math.random() - 0.5) * 0.10;
            crimeSpots.push(L.latLng(lat, lng));

            L.circleMarker([lat, lng], {
                radius: 5, fillColor: "#ff0000", color: "#fff", weight: 1, fillOpacity: 0.8
            }).addTo(map);
        }

        // ==========================================
        // 🛣️ রাউটিং
        // ==========================================
        var control = null;
        var startPoint = null;
        var endPoint = null;

        map.on('click', function(e) {
            if (startPoint && endPoint) return; 

            if (!startPoint) {
                startPoint = e.latlng;
                L.marker(startPoint).addTo(map).bindPopup("Start").openPopup();
                document.getElementById('results').innerHTML = "Select Destination...";
            } else {
                endPoint = e.latlng;
                L.marker(endPoint).addTo(map).bindPopup("End").openPopup();
                calculateRoutes(startPoint, endPoint);
            }
        });

        function calculateRoutes(start, end) {
            document.getElementById('results').innerHTML = "Analyzing Risk...";

            control = L.Routing.control({
                waypoints: [L.latLng(start.lat, start.lng), L.latLng(end.lat, end.lng)],
                router: L.Routing.mapbox(mapboxToken, { 
                    profile: 'mapbox/driving-traffic', 
                    alternatives: true 
                }),
                showAlternatives: true,
                lineOptions: { styles: [{color: 'blue', opacity: 0.7, weight: 6}] },
                altLineOptions: { styles: [{color: 'orange', opacity: 0.7, weight: 6, dashArray: '5,10'}] },
                createMarker: function() { return null; }
            }).addTo(map);

            control.on('routesfound', function(e) {
                var routes = e.routes;
                var resultsHTML = "";
                
                routes.forEach((route, index) => {
                    // ১. ক্রাইম কাউন্ট (রাস্তা থেকে ২০০ মিটার চেক করবে)
                    var crimeCount = countCrimesOnRoute(route.coordinates);
                    
                    // ২. দূরত্ব (শুধু দেখানোর জন্য, কস্ট ক্যালকুলেশনে যাবে না)
                    var distanceKm = (route.summary.totalDistance / 1000).toFixed(2);
                    
                    // ৩. 🔥 Total Cost Calculation 🔥
                    // Distance বাদ দেওয়া হয়েছে। Cost = Crime Count
                    var totalCost = crimeCount; 

                    // ৪. কালার সেট করা (Cost 0-3 হলে Safe, এর বেশি হলে Danger)
                    var statusClass = (totalCost <= 3) ? "safe" : "danger";
                    var statusText = (totalCost <= 3) ? "✅ Safe Route" : "⚠️ High Risk";

                    resultsHTML += `
                        <div class="route-card ${statusClass}">
                            <h4>Route ${index + 1} ${(index===0)?'(Main)': '(Alt)'}</h4>
                            📏 Distance: ${distanceKm} km<br>
                            💀 Crime Spots: ${crimeCount}<br>
                            
                            <div class="cost-box" style="background:${totalCost <= 3 ? '#28a745' : '#dc3545'}">
                                COST: ${totalCost}
                            </div>
                            <center><small>${statusText}</small></center>
                        </div>
                    `;
                });

                document.getElementById('results').innerHTML = resultsHTML;
            });
        }

        // ক্রাইম চেক করার লজিক
        function countCrimesOnRoute(routeCoords) {
            var uniqueCrimes = new Set();
            var scanRadiusMeters = 200; 

            // পারফর্মেন্সের জন্য প্রতি ১০ পয়েন্ট পরপর চেক করছি
            for (var i = 0; i < routeCoords.length; i += 10) { 
                var routePt = L.latLng(routeCoords[i].lat, routeCoords[i].lng);
                
                crimeSpots.forEach((crimePt, index) => {
                    if (routePt.distanceTo(crimePt) <= scanRadiusMeters) {
                        uniqueCrimes.add(index);
                    }
                });
            }
            return uniqueCrimes.size;
        }
    </script>
</body>
</html>