<?php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'crimesafe');


define('SITE_NAME', 'CrimeSafe');
define('SITE_URL', 'http://localhost/crimesafe');


session_start();


try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}


function isLoggedIn() {
    return isset($_SESSION['user_id']) || isset($_SESSION['agency_id']);
}

function getUserType() {
    if (isset($_SESSION['user_id'])) {
        return 'citizen';
    } elseif (isset($_SESSION['agency_id'])) {
        return 'agency';
    }
    return null;
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function getBangladeshDistricts() {
    return [
        'Dhaka', 'Chittagong', 'Rajshahi', 'Khulna', 'Barishal', 'Sylhet', 
        'Rangpur', 'Mymensingh', 'Gazipur', 'Narayanganj', 'Cumilla', 
        'Cox\'s Bazar', 'Bogura', 'Jashore', 'Faridpur', 'Tangail', 
        'Pabna', 'Sirajganj', 'Narsingdi', 'Brahmanbaria'
    ];
}


function requireLogin() {
    if (!isLoggedIn()) {
        redirect('auth.php');
    }
}

function requireCitizen() {
    requireLogin();
    if (getUserType() !== 'citizen') {
        redirect('index.php');
    }
}

function requireAgency() {
    requireLogin();
    if (getUserType() !== 'agency') {
        redirect('index.php');
    }
}
?>
