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
    <title>Solar Micro-Grids - PowerLink Rural</title>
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

        .auth-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn-login-nav {
            padding: 0.5rem 1rem;
            background: #f39c12;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
        }

        .btn-login-nav:hover {
            background: #e67e22;
        }

        .solution-detail {
            max-width: 1200px;
            margin: 100px auto 60px;
            padding: 0 20px;
        }

        .solution-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .solution-header h1 {
            font-size: 3rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 15px;
        }

        .solution-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            align-items: center;
        }

        .solution-text p {
            font-size: 1.1rem;
            line-height: 1.6;
            color: #555;
            margin-bottom: 20px;
        }

        .solution-text ul {
            margin-left: 20px;
            margin-bottom: 20px;
        }

        .solution-text li {
            margin: 10px 0;
            color: #555;
        }

        .solution-image {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            color: white;
        }

        .solution-image i {
            font-size: 6rem;
            margin-bottom: 20px;
        }

        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 50px;
        }

        .benefit-card {
            background: white;
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .footer {
            background: #1a2a3a;
            color: #ecf0f1;
            text-align: center;
            padding: 2rem;
            margin-top: 60px;
        }

        @media (max-width: 768px) {
            .solution-content {
                grid-template-columns: 1fr;
            }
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
                <li><a href="solutions.php">Solutions</a></li>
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

    <div class="solution-detail">
        <div class="solution-header">
            <h1>Solar Micro-Grids</h1>
            <p>Community-powered renewable energy for sustainable rural development</p>
        </div>

        <div class="solution-content">
            <div class="solution-text">
                <p>Our Solar Micro-Grid solutions bring reliable, affordable electricity to remote rural communities using decentralized solar power systems. Each micro-grid is designed to power an entire village, providing clean energy for homes, schools, health centers, and small businesses.</p>
                <p><strong>Key Features:</strong></p>
                <ul>
                    <li>🔆 High-efficiency solar panels with 25-year lifespan</li>
                    <li>🔋 Battery storage for 24/7 power availability</li>
                    <li>📊 Smart monitoring and remote management</li>
                    <li>🏘️ Scalable from 10kW to 500kW capacity</li>
                    <li>👨‍🔧 Local maintenance and community ownership model</li>
                </ul>
                <p>Each micro-grid is customized based on village size, energy needs, and available sunlight. We provide end-to-end installation and ongoing technical support.</p>
            </div>
            <div class="solution-image">
                <i class="fas fa-solar-panel"></i>
                <h3>Community Solar Grid</h3>
                <p>Powering rural prosperity</p>
            </div>
        </div>

        <div class="benefits-grid">
            <div class="benefit-card">
                <i class="fas fa-leaf" style="font-size: 2rem; color: #27ae60;"></i>
                <h3>Clean Energy</h3>
                <p>Zero carbon emissions, reduces dependence on diesel generators.</p>
            </div>
            <div class="benefit-card">
                <i class="fas fa-chart-line" style="font-size: 2rem; color: #f39c12;"></i>
                <h3>Cost Savings</h3>
                <p>Lower electricity costs compared to kerosene or diesel.</p>
            </div>
            <div class="benefit-card">
                <i class="fas fa-hand-holding-heart" style="font-size: 2rem; color: #e74c3c;"></i>
                <h3>Community Empowerment</h3>
                <p>Local jobs created for installation and maintenance.</p>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2024 PowerLink Rural. Empowering rural communities.</p>
    </footer>
</body>
</html>