<?php
require_once 'db.php';
startSecureSession();

$current_user = null;
if (isLoggedIn()) {
    $current_user = getCurrentUser();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solutions - PowerLink Rural</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7fa;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }

        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .logo span {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
        }

        .nav-links a {
            text-decoration: none;
            color: #2c3e50;
            font-weight: 500;
        }

        .nav-links a:hover, .nav-links a.active {
            color: #f39c12;
        }

        .solutions-container {
            max-width: 1200px;
            margin: 100px auto 60px;
            padding: 0 20px;
        }

        .solutions-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .solutions-header h1 {
            font-size: 3rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 15px;
        }

        .solutions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .solution-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            transition: transform 0.3s;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .solution-card:hover {
            transform: translateY(-5px);
        }

        .solution-card i {
            font-size: 3rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 20px;
        }

        .footer {
            background: #1a2a3a;
            color: #ecf0f1;
            text-align: center;
            padding: 2rem;
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">PowerLink <span>Rural</span></div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="solutions.php" class="active">Solutions</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="ideas.php">Ideas</a></li>
            </ul>
            <div class="auth-buttons">
                <?php if ($current_user): ?>
                    <a href="<?php echo $current_user['role'] === 'admin' ? 'dashboard-admin.php' : 'dashboard-user.php'; ?>" class="btn-login-nav">Dashboard</a>
                    <a href="logout.php" class="btn-login-nav" style="background: #e74c3c;">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn-login-nav">Login</a>
                    <a href="register.php" class="btn-login-nav" style="background: transparent; border: 2px solid #f39c12; color: #f39c12;">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="solutions-container">
        <div class="solutions-header">
            <h1>Our Solutions</h1>
            <p>Comprehensive power solutions for rural communities</p>
        </div>

        <div class="solutions-grid">
            <div class="solution-card">
                <i class="fas fa-solar-panel"></i>
                <h3>Solar Micro-Grids</h3>
                <p>Community-based solar power systems providing reliable electricity to entire villages.</p>
            </div>
            <div class="solution-card">
                <i class="fas fa-charging-station"></i>
                <h3>Smart Metering</h3>
                <p>Real-time monitoring and management of power consumption for efficient distribution.</p>
            </div>
            <div class="solution-card">
                <i class="fas fa-mobile-alt"></i>
                <h3>Mobile Reporting</h3>
                <p>Easy-to-use mobile app for reporting power issues and tracking resolution status.</p>
            </div>
            <div class="solution-card">
                <i class="fas fa-charging-station"></i>
                <h3>Battery Storage</h3>
                <p>Advanced battery storage solutions ensuring 24/7 power availability.</p>
            </div>
            <div class="solution-card">
                <i class="fas fa-tools"></i>
                <h3>Maintenance Support</h3>
                <p>24/7 technical support and regular maintenance for uninterrupted power supply.</p>
            </div>
            <div class="solution-card">
                <i class="fas fa-graduation-cap"></i>
                <h3>Training Programs</h3>
                <p>Skill development programs for local youth in solar panel installation and maintenance.</p>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2024 PowerLink Rural. Empowering rural communities.</p>
    </footer>
</body>
</html>