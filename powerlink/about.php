<?php
require_once 'db.php';
startSecureSession();

// Get current user info if logged in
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
    <title>About Us - PowerLink Rural</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            color: #1a2a3a;
        }

        /* Navbar Styles */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            backdrop-filter: blur(10px);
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
            background-clip: text;
        }

        .logo span {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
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
            transition: color 0.3s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: #f39c12;
        }

        .auth-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn-login-nav {
            padding: 8px 20px;
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
            transition: transform 0.3s;
            display: inline-block;
        }

        .btn-login-nav:hover {
            transform: translateY(-2px);
        }

        .user-greeting {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-name {
            font-weight: 500;
            color: #2c3e50;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        /* About Container */
        .about-container { 
            max-width: 1000px; 
            margin: 100px auto 60px; 
            padding: 0 20px; 
        }
        
        .about-hero { 
            text-align: center; 
            margin-bottom: 50px; 
        }
        
        .about-hero h1 {
            font-size: 3rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 15px;
        }
        
        .about-hero p {
            color: #666;
            font-size: 1.2rem;
        }
        
        .mission-box { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            padding: 50px; 
            border-radius: 20px; 
            text-align: center; 
            margin-bottom: 50px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .mission-box i { 
            font-size: 48px; 
            margin-bottom: 20px; 
        }
        
        .mission-box h2 {
            margin-bottom: 15px;
        }
        
        .mission-box p {
            font-size: 1.1rem;
            line-height: 1.6;
            opacity: 0.95;
        }
        
        .team-section { 
            text-align: center; 
            margin-top: 50px;
        }
        
        .team-section h2 {
            font-size: 2rem;
            color: #1a2a3a;
            margin-bottom: 20px;
        }
        
        .team-section p {
            color: #666;
            line-height: 1.8;
            font-size: 1.1rem;
        }

        /* Values Section */
        .values-section {
            margin-top: 60px;
            padding: 40px 0;
            background: #f8f9fa;
            border-radius: 20px;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }

        .value-card {
            text-align: center;
            padding: 30px;
            background: white;
            border-radius: 15px;
            transition: transform 0.3s;
        }

        .value-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .value-card i {
            font-size: 2.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 15px;
        }

        .value-card h3 {
            margin-bottom: 10px;
            color: #1a2a3a;
        }

        .value-card p {
            color: #666;
            line-height: 1.6;
        }

        /* Stats Section */
        .stats-section {
            margin-top: 60px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            text-align: center;
        }

        .stat-card {
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: #f39c12;
        }

        .stat-label {
            color: #666;
            margin-top: 10px;
        }

        /* CTA Section */
        .cta-section {
            margin-top: 60px;
            text-align: center;
            padding: 40px;
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            border-radius: 20px;
            color: white;
        }

        .cta-section h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .cta-section p {
            margin-bottom: 20px;
            opacity: 0.95;
        }

        .btn-cta {
            padding: 12px 30px;
            background: white;
            color: #f39c12;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            display: inline-block;
            transition: transform 0.3s;
        }

        .btn-cta:hover {
            transform: translateY(-2px);
        }

        /* Footer */
        .footer {
            background: #1a2a3a;
            color: #ecf0f1;
            text-align: center;
            padding: 2rem;
            margin-top: 60px;
        }

        .footer a {
            color: #f39c12;
            text-decoration: none;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .about-hero h1 {
                font-size: 2rem;
            }
            
            .mission-box {
                padding: 30px 20px;
            }
            
            .values-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-section {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">PowerLink <span>Rural</span></div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="solutions.php">Solutions</a></li>
                <li><a href="about.php" class="active">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="ideas.php">Ideas</a></li>
            </ul>
            <div class="auth-buttons">
                <?php if ($current_user): ?>
                    <div class="user-greeting">
                        <span class="user-name">Welcome, <?php echo htmlspecialchars($current_user['name']); ?></span>
                        <div class="user-avatar"><?php echo htmlspecialchars($current_user['avatar'] ?? '👤'); ?></div>
                        <a href="<?php echo $current_user['role'] === 'admin' ? 'dashboard-admin.php' : 'dashboard-user.php'; ?>" class="btn-login-nav">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        <a href="logout.php" class="btn-login-nav" style="background: #e74c3c;">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn-login-nav">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <a href="register.php" class="btn-login-nav" style="background: transparent; border: 2px solid #f39c12; color: #f39c12;">
                        <i class="fas fa-user-plus"></i> Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- About Content -->
    <div class="about-container">
        <div class="about-hero">
            <h1>About PowerLink Rural</h1>
            <p>Bridging the gap between communities and power utilities</p>
        </div>
        
        <div class="mission-box">
            <i class="fas fa-bullseye"></i>
            <h2>Our Mission</h2>
            <p>Empower rural communities with a transparent platform to report electrical issues, share innovative solutions, and collaborate with local authorities for reliable electricity access.</p>
        </div>
        
        <!-- Stats Section -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-number">500+</div>
                <div class="stat-label">Villages Covered</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">50K+</div>
                <div class="stat-label">Issues Resolved</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">1000+</div>
                <div class="stat-label">Community Ideas</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">98%</div>
                <div class="stat-label">Satisfaction Rate</div>
            </div>
        </div>
        
        <div class="team-section">
            <h2>Our Vision</h2>
            <p>Creating self-reliant rural communities with uninterrupted power through collective action and smart technology.</p>
        </div>
        
        <!-- Values Section -->
        <div class="values-section">
            <h2 style="text-align: center; margin-bottom: 30px;">Our Core Values</h2>
            <div class="values-grid">
                <div class="value-card">
                    <i class="fas fa-lightbulb"></i>
                    <h3>Innovation</h3>
                    <p>Leveraging technology to solve rural power challenges creatively and effectively.</p>
                </div>
                <div class="value-card">
                    <i class="fas fa-handshake"></i>
                    <h3>Collaboration</h3>
                    <p>Working together with communities, utilities, and government for lasting solutions.</p>
                </div>
                <div class="value-card">
                    <i class="fas fa-shield-alt"></i>
                    <h3>Transparency</h3>
                    <p>Open communication and accountability in all our operations and reporting.</p>
                </div>
                <div class="value-card">
                    <i class="fas fa-leaf"></i>
                    <h3>Sustainability</h3>
                    <p>Promoting eco-friendly and sustainable power solutions for rural areas.</p>
                </div>
            </div>
        </div>
        
        <!-- CTA Section -->
        <div class="cta-section">
            <h3>Join Our Mission</h3>
            <p>Be part of the change. Help us empower rural communities across India.</p>
            <?php if (!$current_user): ?>
                <a href="register.php" class="btn-cta">Get Started Today</a>
            <?php else: ?>
                <a href="ideas.php" class="btn-cta">Share Your Ideas</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 PowerLink Rural. Empowering rural communities with reliable electricity.</p>
            <p><i class="fas fa-phone"></i> Helpline: 1800-123-4567 | <i class="fas fa-envelope"></i> <a href="mailto:support@powerlinkrural.org">support@powerlinkrural.org</a></p>
        </div>
    </footer>

    <script>
        // Simple function to handle active nav highlighting
        document.addEventListener('DOMContentLoaded', function() {
            // Any additional JavaScript can go here
            console.log('About page loaded');
        });
    </script>
</body>
</html>