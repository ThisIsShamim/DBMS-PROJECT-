<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CrimeSafe Map</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* General Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: #ffffff;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Navbar Styling */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 40px;
            background: linear-gradient(90deg, #ffffff 0%, #dcfce7 50%, #bbf7d0 100%);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: 800;
            color: #000;
            white-space: nowrap;
        }

        .logo i {
            color: #052e16;
            font-size: 28px;
        }

        .logo .safe-text {
            color: #16a34a;
        }

        nav ul {
            list-style: none;
            display: flex;
            gap: 25px;
            align-items: center;
        }

        nav ul li a {
            text-decoration: none;
            color: #000;
            font-weight: 700;
            font-size: 15px;
            transition: color 0.3s;
        }

        nav ul li a:hover {
            color: #16a34a;
        }

        /* Main Hero Section Styling */
        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 0 20px;
        }

        h1 {
            font-size: 42px;
            font-weight: 800;
            color: #000;
            margin-bottom: 15px;
            letter-spacing: -0.5px;
        }

        .subtitle {
            font-size: 16px;
            color: #16a34a; 
            font-weight: 700;
            margin-bottom: 40px;
            max-width: 700px;
            line-height: 1.5;
        }

        /* Buttons Container */
        .buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .btn {
            background-color: #10b981; /* Green */
            color: white;
            border: none;
            padding: 14px 24px;
            font-size: 16px;
            font-weight: 700;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.3s, transform 0.2s;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .btn:hover {
            background-color: #059669;
            transform: translateY(-2px);
        }

    </style>
</head>
<body>

    <header>
        <div class="logo">
            <i class="fa-solid fa-shield-halved"></i> 
            Crime<span style="color: #16a34a;">Safe</span> Map
        </div>
        <nav>
            <ul>
                <li><a href="#">Home</a></li>
                <li><a href="index.php">Live Map</a></li>
                <li><a href="#">Safe Route</a></li>   
                <li><a href="login_page.php">Report Crime</a></li> <li><a href="#">Analytics</a></li>   
                <li><a href="#">Community</a></li>   
                <li><a href="sign_up_page.php">Login</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <h1>Navigating Towards a Fear-Free Bangladesh</h1>
        <p class="subtitle">
            The FIRST APP that guides you through THE SAFEST PATH, not just the shortest.
        </p>

        <div class="buttons">
            <a href="index.php" class="btn">View Live Map</a>
            
            <a href="#" class="btn">Find Safe Route</a>
            
            <a href="login_page.php" class="btn">Report Incident</a>
        </div>
    </main>

</body>
</html>