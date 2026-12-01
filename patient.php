<?php
session_start();
require_once 'includes/PatientAuth.php';

// Check if user is logged in
if (!isset($_COOKIE['patient_token'])) {
    header('Location: index.php');
    exit();
}

$auth = new PatientAuth();
$patient = $auth->validateSession($_COOKIE['patient_token']);

if (!$patient) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthLock - Patient Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 25%, #16213e 50%, #0f3460 75%, #533483 100%);
            color: #e0e0e0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: rgba(20, 20, 35, 0.9);
            border-radius: 16px;
            margin-bottom: 20px;
            border: 2px solid #00ffff;
            box-shadow: 0 0 30px rgba(0, 255, 255, 0.3);
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .brand i {
            color: #00ffff;
            text-shadow: 0 0 14px #00ffff;
        }
        h1 {
            margin: 0;
            color: #00ffff;
            text-shadow: 0 0 10px #00ffff;
        }
        .btn {
            background: linear-gradient(45deg, #ff0066, #ff6600);
            color: #fff;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 0 18px rgba(255, 0, 102, 0.3);
            text-decoration: none;
            display: inline-block;
        }
        .welcome {
            text-align: center;
            padding: 40px;
            background: rgba(20, 20, 35, 0.9);
            border-radius: 16px;
            border: 2px solid #00ffff;
            box-shadow: 0 0 30px rgba(0, 255, 255, 0.3);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="brand">
                <i class="fas fa-user-md fa-2x"></i>
                <h1>HealthLock Patient Portal</h1>
            </div>
            <a href="logout.php" class="btn">Logout</a>
        </div>
        
        <div class="welcome">
            <h2>Welcome, <?php echo htmlspecialchars($patient['full_name']); ?>!</h2>
            <p>Your email: <?php echo htmlspecialchars($patient['email']); ?></p>
            <p>This is your patient dashboard. More features coming soon!</p>
        </div>
    </div>
</body>
</html>