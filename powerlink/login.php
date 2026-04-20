<?php
require_once 'db.php';

// Start session
startSecureSession();

// Redirect if already logged in
if (isLoggedIn()) {
    $user = getCurrentUser();
    header("Location: " . ($user['role'] === 'admin' ? 'dashboard-admin.php' : 'dashboard-user.php'));
    exit();
}

$error = "";

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "All fields are required!";
    } else {

        // First try to get user from database
        $user = null;
        
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
        } catch (Exception $e) {
            // Database error - we'll use hardcoded users
            error_log("Database error: " . $e->getMessage());
        }
        
        // If no user found in database, check hardcoded demo users
        if (!$user) {
            // Hardcoded demo users (for testing without database)
            $demoUsers = [
                'admin@powerlink.com' => [
                    'id' => 1,
                    'name' => 'Admin User',
                    'email' => 'admin@powerlink.com',
                    'password_hash' => password_hash('admin123', PASSWORD_DEFAULT),
                    'role' => 'admin'
                ],
                'user@powerlink.com' => [
                    'id' => 2,
                    'name' => 'Regular User',
                    'email' => 'user@powerlink.com',
                    'password_hash' => password_hash('user123', PASSWORD_DEFAULT),
                    'role' => 'user'
                ]
            ];
            
            if (isset($demoUsers[$email])) {
                $user = $demoUsers[$email];
            }
        }
        
        // Verify password
        if ($user && password_verify($password, $user['password_hash'] ?? $user['password'])) {
            
            // Prepare user data for session
            $sessionUser = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
            
            // Create session
            createUserSession($sessionUser);
            
            // Debug: You can remove this after testing
            error_log("User logged in: " . $email . " with role: " . $user['role']);
            
            // Redirect based on ROLE FROM DATABASE
            if ($user['role'] === 'admin') {
                header("Location: dashboard-admin.php");
            } else {
                header("Location: dashboard-user.php");
            }
            exit();

        } else {
            $error = "Invalid email or password!";
            // Debug: You can remove this after testing
            error_log("Failed login attempt for: " . $email);
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - PowerLink Rural</title>
    <style>
        body {
            font-family: Arial;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .login-box {
            background: white;
            padding: 30px;
            border-radius: 10px;
            width: 350px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }

        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 10px;
            background: #ff9800;
            border: none;
            border-radius: 4px;
            color: white;
            font-weight: bold;
            cursor: pointer;
            font-size: 16px;
            margin-top: 10px;
        }

        button:hover {
            background: #f57c00;
        }

        .error {
            color: red;
            text-align: center;
            background: #ffebee;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .demo {
            background: #f4f4f4;
            padding: 15px;
            margin-top: 20px;
            font-size: 14px;
            border-radius: 4px;
        }

        .demo strong {
            color: #ff9800;
        }
    </style>
</head>
<body>

<div class="login-box">
    <h2>🔌 PowerLink Login</h2>

    <?php if (!empty($error)): ?>
        <p class="error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="email" name="email" placeholder="Email" required 
               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        <input type="password" name="password" placeholder="Password" required>

        <button type="submit">Login</button>
    </form>

    <!-- Demo Credentials -->
    <div class="demo">
        <strong>📋 Demo Credentials:</strong><br><br>
        <strong>Admin:</strong> admin@powerlink.com / admin123 <br><br>
        <strong>User:</strong> user@powerlink.com / user123
    </div>
</div>

</body>
</html>