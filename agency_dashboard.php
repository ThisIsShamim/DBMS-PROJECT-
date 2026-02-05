<?php
require_once 'config.php';
requireAgency();


$stmt = $pdo->prepare("SELECT * FROM agencies WHERE id = ?");
$stmt->execute([$_SESSION['agency_id']]);
$agency = $stmt->fetch();


$stmt = $pdo->prepare("SELECT cr.*, u.name as reporter_name, u.credibility_score 
                       FROM crime_reports cr 
                       JOIN users u ON cr.user_id = u.id 
                       WHERE cr.status = 'pending' AND cr.district = ? 
                       ORDER BY cr.reported_at DESC LIMIT 10");
$stmt->execute([$agency['officer_district']]);
$pendingReports = $stmt->fetchAll();


$stmt = $pdo->prepare("SELECT * FROM crime_reports 
                       WHERE status IN ('investigating', 'verified') AND district = ? 
                       ORDER BY reported_at DESC LIMIT 5");
$stmt->execute([$agency['officer_district']]);
$activeCases = $stmt->fetchAll();


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['accept_report'])) {
        $reportId = (int)$_POST['report_id'];
        $stmt = $pdo->prepare("UPDATE crime_reports SET status = 'verified', verified_at = NOW(), verified_by = ? WHERE id = ?");
        $stmt->execute([$_SESSION['agency_id'], $reportId]);
        
        
        $stmt = $pdo->prepare("UPDATE agencies SET reports_verified = reports_verified + 1 WHERE id = ?");
        $stmt->execute([$_SESSION['agency_id']]);
        
        header("Location: agency-dashboard.php?success=accepted");
        exit();
    } elseif (isset($_POST['reject_report'])) {
        $reportId = (int)$_POST['report_id'];
        $stmt = $pdo->prepare("UPDATE crime_reports SET status = 'rejected' WHERE id = ?");
        $stmt->execute([$reportId]);
        
        header("Location: agency-dashboard.php?success=rejected");
        exit();
    }
}


$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM crime_reports WHERE status = 'pending' AND district = ?");
$stmt->execute([$agency['officer_district']]);
$pendingCount = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM crime_reports WHERE status IN ('investigating', 'verified') AND district = ?");
$stmt->execute([$agency['officer_district']]);
$activeCount = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agency Dashboard - CrimeSafe</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Top Navigation -->
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-40 shadow-sm">
        <div class="max-w-7xl mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <!-- Logo -->
                <div class="flex items-center gap-4">
                    <a href="index.php" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                        <i class="fas fa-home text-gray-600"></i>
                    </a>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-600 to-blue-800 rounded-lg flex items-center justify-center">
                            <i class="fas fa-shield-alt text-white"></i>
                        </div>
                        <div>
                            <h1 class="font-bold text-gray-900 text-lg">Agency Dashboard</h1>
                            <p class="text-xs text-gray-500"><?= htmlspecialchars($agency['organization_name']) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Right Actions -->
                <div class="flex items-center gap-3">
                    <button class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                        <i class="fas fa-bell text-gray-600"></i>
                    </button>
                    <button class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                        <i class="fas fa-cog text-gray-600"></i>
                    </button>

                    <!-- User Profile -->
                    <div class="flex items-center gap-3 pl-3 border-l border-gray-200">
                        <div class="text-right hidden sm:block">
                            <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($agency['officer_name']) ?></p>
                            <p class="text-xs text-gray-500"><?= htmlspecialchars($agency['badge_id']) ?></p>
                        </div>
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-blue-700 rounded-full flex items-center justify-center text-xl">
                            👮‍♂️
                        </div>
                    </div>

                    <a href="logout.php" class="p-2 hover:bg-red-50 rounded-lg transition-colors text-red-600">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-6 py-6">
        <?php if (isset($_GET['success'])): ?>
            <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                <i class="fas fa-check-circle mr-2"></i>
                Report <?= $_GET['success'] === 'accepted' ? 'accepted' : 'rejected' ?> successfully!
            </div>
        <?php endif; ?>

        <!-- Welcome Section -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-2xl p-8 mb-6 text-white relative overflow-hidden">
            <div class="relative z-10">
                <h2 class="text-3xl font-bold mb-2">Welcome, <?= htmlspecialchars($agency['officer_name']) ?>! 👮‍♂️</h2>
                <p class="text-white/90 mb-6"><?= htmlspecialchars($agency['organization_name']) ?> - <?= htmlspecialchars($agency['department']) ?></p>
                
                <div class="flex items-center gap-6">
                    <div class="flex items-center gap-2 bg-white/20 backdrop-blur-sm px-4 py-2 rounded-lg">
                        <i class="fas fa-building"></i>
                        <span class="font-semibold"><?= htmlspecialchars($agency['agency_type']) ?></span>
                    </div>
                    <div class="flex items-center gap-2 bg-white/20 backdrop-blur-sm px-4 py-2 rounded-lg">
                        <i class="fas fa-map-marker-alt"></i>
                        <span class="font-semibold"><?= htmlspecialchars($agency['officer_district']) ?></span>
                    </div>
                    <div class="flex items-center gap-2 bg-white/20 backdrop-blur-sm px-4 py-2 rounded-lg">
                        <i class="fas fa-check-circle"></i>
                        <span class="font-semibold"><?= $agency['reports_verified'] ?> Cases Handled</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                <div class="w-12 h-12 bg-yellow-50 rounded-lg flex items-center justify-center mb-4">
                    <i class="fas fa-clock text-2xl text-yellow-600"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-1"><?= $pendingCount ?></h3>
                <p class="text-sm text-gray-600">Pending Reports</p>
            </div>

            <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                <div class="w-12 h-12 bg-green-50 rounded-lg flex items-center justify-center mb-4">
                    <i class="fas fa-check-circle text-2xl text-green-600"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-1"><?= $agency['reports_verified'] ?></h3>
                <p class="text-sm text-gray-600">Verified Reports</p>
            </div>

            <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                <div class="w-12 h-12 bg-red-50 rounded-lg flex items-center justify-center mb-4">
                    <i class="fas fa-exclamation-triangle text-2xl text-red-600"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-1"><?= $activeCount ?></h3>
                <p class="text-sm text-gray-600">Active Cases</p>
            </div>

            <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                <div class="w-12 h-12 bg-blue-50 rounded-lg flex items-center justify-center mb-4">
                    <i class="fas fa-clipboard-check text-2xl text-blue-600"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-1"><?= $agency['cases_resolved'] ?></h3>
                <p class="text-sm text-gray-600">Resolved Cases</p>
            </div>
        </div>

        <!-- Pending Reports Queue -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-clock text-yellow-600"></i>
                    Pending Reports Queue
                </h3>
            </div>

            <div class="divide-y divide-gray-100">
                <?php if (count($pendingReports) > 0): ?>
                    <?php foreach ($pendingReports as $report): ?>
                        <div class="p-6 hover:bg-gray-50">
                            <div class="flex items-start justify-between mb-4">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-2">
                                        <h4 class="font-bold text-gray-900"><?= htmlspecialchars($report['title']) ?></h4>
                                        <span class="text-xs px-2 py-1 rounded-full border
                                            <?= $report['severity'] === 'high' ? 'bg-red-100 text-red-700 border-red-300' : 
                                               ($report['severity'] === 'medium' ? 'bg-yellow-100 text-yellow-700 border-yellow-300' : 
                                               'bg-blue-100 text-blue-700 border-blue-300') ?>">
                                            <?= $report['severity'] ?>
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-4 text-sm text-gray-600 mb-3">
                                        <span class="flex items-center gap-1">
                                            <i class="fas fa-user"></i>
                                            <?= htmlspecialchars($report['reporter_name']) ?>
                                        </span>
                                        <span class="flex items-center gap-1">
                                            <i class="fas fa-shield-alt"></i>
                                            <?= $report['credibility_score'] ?>% credibility
                                        </span>
                                        <span class="flex items-center gap-1">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?= htmlspecialchars($report['location']) ?>
                                        </span>
                                    </div>
                                    <p class="text-sm text-gray-700 mb-3"><?= htmlspecialchars($report['description']) ?></p>
                                    <div class="flex items-center gap-4 text-xs text-gray-500">
                                        <span class="flex items-center gap-1">
                                            <i class="fas fa-clock"></i>
                                            <?= date('M d, Y - h:i A', strtotime($report['reported_at'])) ?>
                                        </span>
                                        <?php if ($report['evidence_count'] > 0): ?>
                                            <span class="flex items-center gap-1 text-green-600">
                                                <i class="fas fa-image"></i>
                                                <?= $report['evidence_count'] ?> evidence files
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <form method="POST" class="flex items-center gap-3 pt-4 border-t border-gray-100">
                                <input type="hidden" name="report_id" value="<?= $report['id'] ?>">
                                <button type="submit" name="accept_report" class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-semibold transition-colors flex items-center justify-center gap-2">
                                    <i class="fas fa-check-circle"></i>
                                    Accept & Assign
                                </button>
                                <button type="submit" name="reject_report" class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-semibold transition-colors flex items-center justify-center gap-2" onclick="return confirm('Are you sure you want to reject this report?')">
                                    <i class="fas fa-times-circle"></i>
                                    Reject Report
                                </button>
                                <button type="button" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition-colors flex items-center justify-center gap-2">
                                    <i class="fas fa-eye"></i>
                                    Review
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="p-12 text-center text-gray-500">
                        <i class="fas fa-inbox text-5xl mb-4 text-gray-300"></i>
                        <p>No pending reports at the moment</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Active Investigations -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-chart-line text-blue-600"></i>
                    Active Investigations
                </h3>
            </div>
            <div class="divide-y divide-gray-100">
                <?php if (count($activeCases) > 0): ?>
                    <?php foreach ($activeCases as $case): ?>
                        <div class="p-4 hover:bg-gray-50 cursor-pointer">
                            <div class="flex items-start justify-between mb-2">
                                <div class="flex-1">
                                    <h4 class="font-semibold text-gray-900 mb-1"><?= htmlspecialchars($case['title']) ?></h4>
                                    <div class="flex items-center gap-4 text-xs text-gray-600">
                                        <span class="flex items-center gap-1">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?= htmlspecialchars($case['location']) ?>
                                        </span>
                                        <span class="flex items-center gap-1">
                                            <i class="fas fa-clock"></i>
                                            <?= date('M d, Y', strtotime($case['reported_at'])) ?>
                                        </span>
                                    </div>
                                </div>
                                <span class="text-xs px-2 py-1 rounded-full font-semibold
                                    <?= $case['status'] === 'verified' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700' ?>">
                                    <?= $case['status'] ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="p-8 text-center text-gray-500">
                        <p class="text-sm">No active investigations</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
