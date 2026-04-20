<?php
require_once 'db.php';
startSecureSession();

$current_user = null;
if (isLoggedIn()) {
    $current_user = getCurrentUser();
}

$ideas = [
    ['title' => 'Solar Powered Water Pumps', 'description' => 'Use solar energy for irrigation and drinking water supply', 'votes' => 245],
    ['title' => 'Community Battery Swapping Stations', 'description' => 'Easy battery exchange for electric vehicles and home use', 'votes' => 189],
    ['title' => 'Smart Street Lights', 'description' => 'Motion-sensor based LED street lights to save energy', 'votes' => 312],
    ['title' => 'Mobile Repair Vans', 'description' => 'Dedicated vans for quick electrical repairs in remote areas', 'votes' => 167],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ideas - PowerLink Rural</title>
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

        .ideas-container {
            max-width: 1000px;
            margin: 100px auto 60px;
            padding: 0 20px;
        }

        .ideas-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .ideas-header h1 {
            font-size: 3rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .idea-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: transform 0.3s;
        }

        .idea-card:hover {
            transform: translateX(5px);
        }

        .idea-content h3 {
            margin-bottom: 8px;
            color: #1a2a3a;
        }

        .idea-content p {
            color: #666;
        }

        .idea-votes {
            text-align: center;
            min-width: 100px;
        }

        .vote-count {
            font-size: 24px;
            font-weight: 800;
            color: #f39c12;
        }

        .vote-btn {
            background: #f39c12;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 20px;
            cursor: pointer;
            margin-top: 5px;
        }

        .submit-idea {
            background: white;
            border-radius: 16px;
            padding: 30px;
            margin-top: 40px;
        }

        .submit-idea h3 {
            margin-bottom: 20px;
        }

        .submit-idea input, .submit-idea textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            margin-bottom: 15px;
            font-family: inherit;
        }

        .btn-submit {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            cursor: pointer;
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
            .idea-card {
                flex-direction: column;
                text-align: center;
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
                <li><a href="ideas.php" class="active">Ideas</a></li>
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

    <div class="ideas-container">
        <div class="ideas-header">
            <h1>Community Ideas</h1>
            <p>Share your innovative ideas for rural electrification</p>
        </div>

        <?php foreach ($ideas as $idea): ?>
        <div class="idea-card">
            <div class="idea-content">
                <h3><?php echo htmlspecialchars($idea['title']); ?></h3>
                <p><?php echo htmlspecialchars($idea['description']); ?></p>
            </div>
            <div class="idea-votes">
                <div class="vote-count"><?php echo $idea['votes']; ?></div>
                <button class="vote-btn" onclick="alert('Please login to vote!')">Vote</button>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if ($current_user): ?>
        <div class="submit-idea">
            <h3>Share Your Idea</h3>
            <form method="POST" action="">
                <input type="text" placeholder="Idea Title" required>
                <textarea rows="3" placeholder="Describe your idea..." required></textarea>
                <button type="submit" class="btn-submit">Submit Idea</button>
            </form>
        </div>
        <?php else: ?>
        <div class="submit-idea" style="text-align: center;">
            <p><a href="login.php">Login</a> to share your innovative ideas with the community!</p>
        </div>
        <?php endif; ?>
    </div>

    <footer class="footer">
        <p>&copy; 2024 PowerLink Rural. Empowering rural communities.</p>
    </footer>
</body>
</html>