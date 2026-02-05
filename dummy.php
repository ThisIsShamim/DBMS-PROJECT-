<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safe Route Risk Calculator</title>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.css" />

    <style>
        body { margin: 0; padding: 0; font-family: sans-serif; }
        #map { height: 100vh; width: 100%; }
        .info {
            position: absolute;
            top: 10px;
            left: 50px;
            z-index: 999;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
            width: 300px;
        }
        .risk-high { color: red; font-weight: bold; }
        .risk-low { color: green; font-weight: bold; }
        .risk-med { color: orange; font-weight: bold; }
        .route-stat { margin-top: 10px; padding: 5px; border-bottom: 1px solid #ddd; }
    </style>
</head>
<body>

    <div class="info">
        <h3>🛡️ Safety Checker</h3>
        <div style="font-size: 14px; color: #555;">Click Start & End points to calculate risk.</div>
        <hr>
        <div id="results">Waiting for input...</div>
        <button onclick="window.location.reload()" style="margin-top:10px; cursor:pointer;">🔄 Reset Map</button>
    </div>

    <div id="map"></div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.js"></script>

    <script>
        // ১. ম্যাপ সেটআপ
        var map = L.map('map').setView([23.7946, 90.4043], 13);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        // --- লাল রঙের আইকন (Danger Flag) ---
        var redIcon = new L.Icon({
            iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
            shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
            iconSize: [25, 41],
            iconAnchor: [12, 41],
            popupAnchor: [1, -34],
            shadowSize: [41, 41]
        });

        // ২. ২০টি ক্রাইম লোকেশন (Database Simulation)
        var crimeLocations = [
            {lat: 23.7937, lng: 90.4066, info: "Theft #1 (Banani)"},
            {lat: 23.7950, lng: 90.4040, info: "Snatching #2 (Banani 11)"},
            {lat: 23.7806, lng: 90.4193, info: "Robbery #3 (Mohakhali)"},
            {lat: 23.7890, lng: 90.4100, info: "Mugging #4 (Amtoli)"},
            {lat: 23.8103, lng: 90.4125, info: "Theft #5 (Kuril)"},
            {lat: 23.8048, lng: 90.3666, info: "Hijack #6 (Mirpur 10)"},
            {lat: 23.7629, lng: 90.3787, info: "Theft #7 (Dhanmondi)"},
            {lat: 23.7340, lng: 90.3928, info: "Snatching #8 (Shahbag)"},
            {lat: 23.7104, lng: 90.4074, info: "Robbery #9 (Old Dhaka)"},
            {lat: 23.8223, lng: 90.3654, info: "Crime #10 (Mirpur 12)"},
            {lat: 23.8680, lng: 90.3980, info: "Mugging #11 (Uttara)"},
            {lat: 23.8745, lng: 90.3950, info: "Theft #12 (Uttara Sector 7)"},
            {lat: 23.7516, lng: 90.3850, info: "Snatching #13 (Farmgate)"},
            {lat: 23.7465, lng: 90.4030, info: "Mugging #14 (Moghbazar)"},
            {lat: 23.7270, lng: 90.4160, info: "Crime #15 (Motijheel)"},
            {lat: 23.7710, lng: 90.4280, info: "Theft #16 (Rampura)"},
            {lat: 23.7660, lng: 90.4250, info: "Snatching #17 (Hatirjheel)"},
            {lat: 23.7925, lng: 90.4000, info: "Robbery #18 (Kakoli)"},
            {lat: 23.7850, lng: 90.3980, info: "Crime #19 (Tejgaon)"},
            {lat: 23.8050, lng: 90.3700, info: "Mugging #20 (Kazipara)"}
        ];

        // ৩. ম্যাপে ক্রাইম স্পটগুলো বসানো
        crimeLocations.forEach(function(crime) {
            L.marker([crime.lat, crime.lng], {icon: redIcon})
             .bindPopup(`<b style="color:red;">WARNING!</b><br>${crime.info}`)
             .addTo(map);
        });

        // ৪. রাউটিং এবং ক্যালকুলেশন ভেরিয়েবল
        var control = null;
        var startPoint = null;
        var endPoint = null;
        var bufferLayerGroup = L.layerGroup().addTo(map);

        map.on('click', function(e) {
            if (startPoint && endPoint) return;

            if (!startPoint) {
                startPoint = e.latlng;
                L.marker(startPoint).addTo(map).bindPopup("Start").openPopup();
            } else {
                endPoint = e.latlng;
                L.marker(endPoint).addTo(map).bindPopup("End").openPopup();
                calculateRoutes(startPoint, endPoint);
            }
        });

        function calculateRoutes(start, end) {
            document.getElementById('results').innerHTML = "Calculating routes & summing risks...";

            control = L.Routing.control({
                waypoints: [ L.latLng(start.lat, start.lng), L.latLng(end.lat, end.lng) ],
                routeWhileDragging: false,
                showAlternatives: true, // একাধিক রুট চালু
                lineOptions: { styles: [{color: 'blue', opacity: 0.6, weight: 5}] }, // রুট লাইন চিকন
                altLineOptions: { styles: [{color: 'gray', opacity: 0.5, weight: 5}] }
            }).addTo(map);

            control.on('routesfound', function(e) {
                bufferLayerGroup.clearLayers();
                var routes = e.routes;
                var resultHTML = "";

                // ৫. প্রতিটি রুটের জন্য লুপ চালানো
                routes.forEach(function(route, index) {
                    var coordinates = route.coordinates;
                    var totalCrimeCount = 0; // মোট ক্রাইম যোগফল (প্রতি ক্রাইম = ১)
                    
                    // --- Risk Calculation Logic ---
                    // প্রতিটি ক্রাইম স্পট চেক করা: এটি কি রুটের ১০০ মিটারের মধ্যে?
                    crimeLocations.forEach(crime => {
                        var crimeLatLng = L.latLng(crime.lat, crime.lng);
                        var isDangerous = false;

                        // রুটের সব পয়েন্ট চেক করা (পারফরম্যান্সের জন্য ১০ পয়েন্ট পর পর)
                        for(var i=0; i<coordinates.length; i+=10) { 
                           var routePoint = L.latLng(coordinates[i].lat, coordinates[i].lng);
                           // দূরত্ব যদি ১০০ মিটারের কম হয়
                           if(routePoint.distanceTo(crimeLatLng) < 100) { 
                               isDangerous = true;
                               break; // একবার পেলে আর চেক করার দরকার নেই
                           }
                        }

                        if(isDangerous) {
                            totalCrimeCount += 1; // ক্রাইম পাওয়া গেলে যোগ করো
                        }
                    });

                    // --- Visualization Logic ---
                    // কালার নির্ধারণ (০ হলে সবুজ, ১-২ হলে হলুদ, ৩+ হলে লাল)
                    var color = 'green';
                    var riskClass = 'risk-low';
                    
                    if (totalCrimeCount > 0 && totalCrimeCount <= 2) {
                        color = 'orange';
                        riskClass = 'risk-med';
                    } else if (totalCrimeCount > 2) {
                        color = 'red';
                        riskClass = 'risk-high';
                    }

                    // বাফার টিউব আঁকা
                    L.polyline(coordinates, {
                        color: color, 
                        weight: 40,
                        opacity: 0.3,
                        lineCap: 'round'
                    }).addTo(bufferLayerGroup)
                    .bindPopup(`<b>Route Option ${index+1}</b><br>Total Crimes Found: <b>${totalCrimeCount}</b>`);

                    // রেজাল্ট প্যানেলে তথ্য যোগ করা
                    resultHTML += `
                        <div class="route-stat">
                            <b>Route ${index+1}:</b> 
                            <span class="${riskClass}">${totalCrimeCount} Crimes</span>
                            <br><small>${(route.summary.totalDistance / 1000).toFixed(1)} km, ${(route.summary.totalTime / 60).toFixed(0)} min</small>
                        </div>
                    `;
                });

                document.getElementById('results').innerHTML = resultHTML;
            });
        }
    </script>
</body>
</html>