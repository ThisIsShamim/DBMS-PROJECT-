<?php
// PHP Logic to handle active states
// ডিফল্ট ভ্যালু সেট করা হচ্ছে যাতে এরর না আসে
$severity = $_GET['severity'] ?? []; // Array for multiple checkboxes
$time_range = $_GET['time_range'] ?? 'all_time';
$verification = $_GET['verification'] ?? 'all_reports';
$credibility = $_GET['credibility'] ?? 0;
$crime_types = $_GET['crime_types'] ?? ['all_crimes'];

// Helper function to check if active
function isActive($value, $inputArray) {
    if (is_array($inputArray)) {
        return in_array($value, $inputArray) ? 'active' : '';
    }
    return $value == $inputArray ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Filters</title>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    
    <style>
        :root {
            --primary-green: #00d26a;
            --primary-dark: #00b058;
            --bg-light: #f3f4f6;
            --text-dark: #1f2937;
            --text-gray: #6b7280;
            --border-radius: 8px;
            --risk-high: #ef4444;
            --risk-med: #f97316;
            --risk-low: #eab308;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background-color: #e5e7eb;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .filter-container {
            background: white;
            width: 380px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            max-height: 90vh;
        }

        /* Header */
        .header {
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
        }

        .header h2 {
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-dark);
        }

        .icon-circle {
            width: 32px;
            height: 32px;
            background: #f0fdf4;
            color: var(--primary-green);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: var(--text-gray);
        }

        /* Scrollable Content */
        .filter-content {
            padding: 20px;
            overflow-y: auto;
            flex-grow: 1;
        }

        .section-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title i { color: var(--text-gray); }

        /* Severity Radio Custom */
        .severity-options {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 24px;
        }
        
        .radio-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: var(--text-dark);
            cursor: pointer;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }
        .dot.red { background: var(--risk-high); }
        .dot.orange { background: var(--risk-med); }
        .dot.yellow { background: var(--risk-low); }

        /* Grid Buttons (Time & Crime) */
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 24px;
        }

        .filter-btn {
            background: var(--bg-light);
            border: none;
            padding: 10px;
            border-radius: var(--border-radius);
            font-size: 13px;
            color: var(--text-gray);
            cursor: pointer;
            transition: 0.2s;
            text-align: center;
            display: flex; /* For alignment */
            justify-content: center;
            align-items: center;
            gap: 5px;
        }

        /* Hiding actual checkboxes/radios */
        input[type="radio"], input[type="checkbox"] {
            display: none;
        }

        /* Active State Styling */
        input:checked + .filter-btn {
            background: var(--primary-green);
            color: white;
            font-weight: 500;
        }

        /* Verification Stack */
        .verification-stack {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 24px;
        }

        .verification-stack .filter-btn {
            justify-content: flex-start;
            padding-left: 15px;
        }

        /* Slider */
        .slider-container {
            margin-bottom: 30px;
        }
        
        .slider-wrapper {
            position: relative;
            padding: 10px 0;
        }

        .range-slider {
            -webkit-appearance: none;
            width: 100%;
            height: 6px;
            background: #e5e7eb;
            border-radius: 5px;
            outline: none;
        }

        .range-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 20px;
            height: 20px;
            background: white;
            border: 2px solid var(--primary-green);
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .range-value {
            position: absolute;
            top: -25px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--bg-light);
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }

        /* Footer Actions */
        .footer {
            padding: 20px;
            border-top: 1px solid #eee;
            background: white;
        }

        .apply-btn {
            width: 100%;
            background: var(--primary-green);
            color: white;
            border: none;
            padding: 14px;
            border-radius: var(--border-radius);
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
        }
        .apply-btn:hover { background: var(--primary-dark); }

        .reset-btn {
            width: 100%;
            background: #e5e7eb;
            color: var(--text-dark);
            border: none;
            padding: 14px;
            border-radius: var(--border-radius);
            font-weight: 600;
            cursor: pointer;
        }

        .active-filters-bar {
            margin-top: 15px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            padding: 10px;
            border-radius: var(--border-radius);
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #1e40af;
            font-size: 13px;
        }
        
        .badge {
            background: #2563eb;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 11px;
        }
    </style>
</head>
<body>

<form action="" method="GET" class="filter-container">
    
    <div class="header">
        <h2>
            <div class="icon-circle"><i class="ph ph-funnel"></i></div>
            Advanced Filters
        </h2>
        <button type="button" class="close-btn"><i class="ph ph-x"></i></button>
    </div>

    <div class="filter-content">
        
        <div class="section-title"><i class="ph ph-warning-circle"></i> Severity Level</div>
        <div class="severity-options">
            <label class="radio-label">
                <input type="checkbox" name="severity[]" value="high" <?php echo isActive('high', $severity); ?>>
                <span class="dot red"></span> High Risk
            </label>
            <label class="radio-label">
                <input type="checkbox" name="severity[]" value="medium" <?php echo isActive('medium', $severity); ?>>
                <span class="dot orange"></span> Medium Risk
            </label>
            <label class="radio-label">
                <input type="checkbox" name="severity[]" value="low" <?php echo isActive('low', $severity); ?>>
                <span class="dot yellow"></span> Low Risk
            </label>
        </div>

        <div class="section-title"><i class="ph ph-clock"></i> Time Range</div>
        <div class="grid-2">
            <label>
                <input type="radio" name="time_range" value="all_time" <?php echo ($time_range == 'all_time') ? 'checked' : ''; ?>>
                <div class="filter-btn">All Time</div>
            </label>
            <label>
                <input type="radio" name="time_range" value="24h" <?php echo ($time_range == '24h') ? 'checked' : ''; ?>>
                <div class="filter-btn">Last 24 Hours</div>
            </label>
            <label>
                <input type="radio" name="time_range" value="7d" <?php echo ($time_range == '7d') ? 'checked' : ''; ?>>
                <div class="filter-btn">Last 7 Days</div>
            </label>
            <label>
                <input type="radio" name="time_range" value="30d" <?php echo ($time_range == '30d') ? 'checked' : ''; ?>>
                <div class="filter-btn">Last 30 Days</div>
            </label>
        </div>

        <div class="section-title"><i class="ph ph-check-circle"></i> Verification Status</div>
        <div class="verification-stack">
            <label>
                <input type="radio" name="verification" value="all_reports" <?php echo ($verification == 'all_reports') ? 'checked' : ''; ?>>
                <div class="filter-btn">All Reports</div>
            </label>
            <label>
                <input type="radio" name="verification" value="verified" <?php echo ($verification == 'verified') ? 'checked' : ''; ?>>
                <div class="filter-btn"><i class="ph ph-check-circle"></i> Verified Only</div>
            </label>
            <label>
                <input type="radio" name="verification" value="not_verified" <?php echo ($verification == 'not_verified') ? 'checked' : ''; ?>>
                <div class="filter-btn"><i class="ph ph-x-circle"></i> Not Verified</div>
            </label>
        </div>

        <div class="section-title"><i class="ph ph-chart-bar"></i> Minimum Credibility Score</div>
        <div class="slider-container">
            <div class="slider-wrapper">
                <span class="range-value" id="rangeValue"><?php echo $credibility; ?>%</span>
                <input type="range" name="credibility" min="0" max="100" value="<?php echo $credibility; ?>" class="range-slider" id="credibilityRange">
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; color: gray;">
                <span>0%</span>
                <span>100%</span>
            </div>
        </div>

        <div class="section-title"><i class="ph ph-map-pin"></i> Crime Type</div>
        <div class="grid-2">
            <label style="grid-column: span 2;">
                <input type="checkbox" name="crime_types[]" value="all_crimes" <?php echo isActive('all_crimes', $crime_types); ?>>
                <div class="filter-btn">All Crimes (6)</div>
            </label>
            
            <label>
                <input type="checkbox" name="crime_types[]" value="theft" <?php echo isActive('theft', $crime_types); ?>>
                <div class="filter-btn">Theft (1)</div>
            </label>
            <label>
                <input type="checkbox" name="crime_types[]" value="harassment" <?php echo isActive('harassment', $crime_types); ?>>
                <div class="filter-btn">Harassment (1)</div>
            </label>
            <label>
                <input type="checkbox" name="crime_types[]" value="burglary" <?php echo isActive('burglary', $crime_types); ?>>
                <div class="filter-btn">Burglary (1)</div>
            </label>
            <label>
                <input type="checkbox" name="crime_types[]" value="assault" <?php echo isActive('assault', $crime_types); ?>>
                <div class="filter-btn">Assault (1)</div>
            </label>
             <label>
                <input type="checkbox" name="crime_types[]" value="vehicle" <?php echo isActive('vehicle', $crime_types); ?>>
                <div class="filter-btn">Vehicle (1)</div>
            </label>
            <label>
                <input type="checkbox" name="crime_types[]" value="vandalism" <?php echo isActive('vandalism', $crime_types); ?>>
                <div class="filter-btn">Vandalism (1)</div>
            </label>
        </div>

    </div>

    <div class="footer">
        <button type="button" onclick="window.location.href='index.php'" class="apply-btn">
    <i class="ph ph-funnel"></i> Apply Filters
</button>
        <a href="index.php" style="text-decoration:none;">
            <button type="button" class="reset-btn">Reset All Filters</button>
        </a>

        <?php
            // Calculate Active Filters Count (Simple Logic)
            $count = 0;
            if($time_range != 'all_time') $count++;
            if($verification != 'all_reports') $count++;
            if($credibility > 0) $count++;
            if(!in_array('all_crimes', $crime_types)) $count += count($crime_types);
            if(!empty($severity)) $count += count($severity);
        ?>

        <div class="active-filters-bar">
            <span>Active Filters</span>
            <span class="badge"><?php echo $count; ?></span>
        </div>
    </div>
</form>

<script>
    // JS to update slider value dynamically
    const rangeInput = document.getElementById('credibilityRange');
    const rangeValue = document.getElementById('rangeValue');

    rangeInput.addEventListener('input', function() {
        rangeValue.textContent = this.value + '%';
        // Adjust position of the value bubble
        const val = this.value;
        const min = this.min ? this.min : 0;
        const max = this.max ? this.max : 100;
        const newVal = Number(((val - min) * 100) / (max - min));
        rangeValue.style.left = `calc(${newVal}% + (${8 - newVal * 0.15}px))`;
    });
</script>

</body>
</html>