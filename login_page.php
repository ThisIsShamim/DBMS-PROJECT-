<?php
session_start();
include 'db_connection.php';

$error_message = "";

// 1. Already Logged In Check
if (isset($_SESSION['user_id'])) {
    // লক্ষ্য করুন: এখানে নাম 'role' ব্যবহার করা হচ্ছে আগের কোডের সাথে মিল রেখে
    $role = $_SESSION['role'] ?? ''; 

    if (strcasecmp($role, 'Admin') === 0) {
        header("Location: admin_dashboard.php");
    } elseif (strcasecmp($role, 'Police') === 0) {
        header("Location: police_dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit();
}

// 2. Handle Login Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password_input = $_POST['password'] ?? '';

    if (empty($email) || empty($password_input)) {
        $error_message = "Email and password are required!";
    } else {

        // ডাটাবেস থেকে ইমেইল, পাসওয়ার্ড, রোল এবং স্ট্যাটাস আনা হচ্ছে
        $stmt = $conn->prepare("SELECT user_id, name, password, role, account_status FROM User WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();
            $db_role = trim($user['role']);
            $account_status = $user['account_status']; 
            $login_ok = false;

            // পাসওয়ার্ড ভেরিফিকেশন (Admin vs Others)
            if (strcasecmp($db_role, 'Admin') === 0) {
                // এডমিনের জন্য সাধারণ পাসওয়ার্ড অথবা হাশ চেক
                if ($password_input === $user['password'] || password_verify($password_input, $user['password'])) {
                    $login_ok = true;
                }
            } else {
                // পাবলিক এবং পুলিশের জন্য হাশ চেক
                if (password_verify($password_input, $user['password'])) {
                    $login_ok = true;
                }
            }

            if ($login_ok) {
                // --- একাউন্ট স্ট্যাটাস চেক ---
                if ($account_status === 'Pending') {
                    $error_message = "Your account is pending Admin approval. Please wait.";
                } 
                elseif ($account_status === 'Banned' || $account_status === 'Inactive') { 
                    $error_message = "This account has been deactivated by Admin.";
                } 
                else {
                    // ✅ সব ঠিক থাকলে সেশন সেট করা (গুরুত্বপূর্ণ পরিবর্তন)
                    session_regenerate_id(true);
                    
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['name']    = $user['name'];
                    
                    // 🔥 এই লাইনটি খুবই গুরুত্বপূর্ণ: 
                    // আগের ফাইলে আমরা $_SESSION['role'] চেক করেছি, তাই এখানেও নাম 'role' হতে হবে।
                    $_SESSION['role']    = $db_role; 

                    // রোল অনুযায়ী রিডাইরেক্ট
                    if (strcasecmp($db_role, 'Admin') === 0) {
                        header("Location: admin_dashboard.php");
                    } elseif (strcasecmp($db_role, 'Police') === 0) {
                        header("Location: police_dashboard.php");
                    } else {
                        header("Location: index.php");
                    }
                    exit();
                }
            } else {
                $error_message = "Invalid password!";
            }

        } else {
            $error_message = "No account found with this email!";
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - CrimeSafe Map</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
    body { background-color: #ffffff; height: 100vh; display: flex; justify-content: center; align-items: center; }
    .container { width: 100%; max-width: 400px; padding: 20px; text-align: center; }
    
    .logo { display: flex; justify-content: center; align-items: center; gap: 8px; font-size: 24px; font-weight: 800; color: #000; margin-bottom: 20px; }
    .logo i { font-size: 28px; color: #0f172a; }
    .logo .highlight { color: #16a34a; }
    
    h2 { font-size: 24px; font-weight: 800; color: #000; margin-bottom: 5px; }
    .subtitle { font-size: 13px; color: #64748b; margin-bottom: 30px; font-weight: 500; }
    
    .error-msg { color: #ef4444; background: #fee2e2; border: 1px solid #fca5a5; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; font-size: 14px; display: flex; align-items: center; justify-content: center; gap: 8px; }
    
    .form-group { display: flex; align-items: center; margin-bottom: 20px; }
    .input-icon { width: 30px; font-size: 20px; color: #000; margin-right: 10px; display: flex; justify-content: center; }
    .input-wrapper { flex: 1; position: relative; display: flex; align-items: center; }
    .input-wrapper input { width: 100%; padding: 12px 15px; padding-right: 40px; border: 1px solid #333; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.3s; }
    .input-wrapper input:focus { border-color: #16a34a; }
    
    .toggle-password { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #000; }
    
    .btn-login { width: 100%; background-color: #22c55e; color: white; border: none; padding: 12px; font-size: 18px; font-weight: 700; border-radius: 6px; cursor: pointer; transition: background 0.3s; font-family: 'Inter', sans-serif; }
    .btn-login:hover { background-color: #16a34a; }
    
    .signup-link { margin-top: 20px; font-size: 14px; color: #333; }
    .signup-link a { color: #16a34a; font-weight: 700; text-decoration: none; }
    .signup-link a:hover { text-decoration: underline; }

    .guest-link { display: inline-block; margin-top: 15px; font-size: 14px; color: #64748b; text-decoration: none; font-weight: 500; transition: color 0.3s; }
    .guest-link:hover { color: #0f172a; }
</style>
</head>

<body>
<div class="container">

    <div class="logo">
        <i class="fa-solid fa-shield-halved"></i>
        Crime<span class="highlight">Safe</span> Map
    </div>

    <h2>Welcome Back</h2>
    <p class="subtitle">Login as User, Agency, or Admin</p>

    <?php if (!empty($error_message)): ?>
        <div class="error-msg">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <div class="input-icon"><i class="fa-solid fa-envelope"></i></div>
            <div class="input-wrapper">
                <input type="email" name="email" placeholder="Enter Email Address" required>
            </div>
        </div>

        <div class="form-group">
            <div class="input-icon"><i class="fa-solid fa-lock"></i></div>
            <div class="input-wrapper">
                <input type="password" id="login_password" name="password" placeholder="Enter Password" required>
                <i class="fa-solid fa-eye-slash toggle-password" onclick="togglePassword('login_password', this)"></i>
            </div>
        </div>

        <button type="submit" class="btn-login">Log In</button>

        <div class="signup-link">
            Don't have an account? <a href="sign_up_page.php">Create Account</a>
        </div>

        <a href="index.php" class="guest-link">Continue as Guest <i class="fa-solid fa-arrow-right"></i></a>
    </form>
</div>

<script>
function togglePassword(id, icon){
    const input = document.getElementById(id);
    if(input.type === "password"){
        input.type = "text";
        icon.classList.replace("fa-eye-slash","fa-eye");
    }else{
        input.type = "password";
        icon.classList.replace("fa-eye","fa-eye-slash");
    }
}
</script>
</body>
</html>