<?php
require_once 'db.php';
startSecureSession();

$current_user = null;
if (isLoggedIn()) {
    $current_user = getCurrentUser();
}

$success_message = '';
$error_message = '';
$report_data = [];

// Handle report submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'submit_report') {
        // Validate if user is logged in
        if (!$current_user) {
            $error_message = 'Please login to submit a report';
        } else {
            $title = sanitizeInput($_POST['title'] ?? '');
            $location = sanitizeInput($_POST['location'] ?? '');
            $village = sanitizeInput($_POST['village'] ?? '');
            $issue_type = sanitizeInput($_POST['issue_type'] ?? '');
            $description = sanitizeInput($_POST['description'] ?? '');
            $urgency = sanitizeInput($_POST['urgency'] ?? 'medium');
            
            // Validation
            if (empty($title) || empty($location) || empty($village) || empty($issue_type) || empty($description)) {
                $error_message = 'Please fill in all required fields';
            } elseif (strlen($description) < 10) {
                $error_message = 'Please provide a detailed description (minimum 10 characters)';
            } else {
                try {
                    $db = getDB();
                    
                    // Create reports table if not exists
                    $db->exec("CREATE TABLE IF NOT EXISTS `power_reports` (
                        `id` INT(11) NOT NULL AUTO_INCREMENT,
                        `report_id` VARCHAR(50) NOT NULL,
                        `user_id` VARCHAR(50) NOT NULL,
                        `user_name` VARCHAR(100) NOT NULL,
                        `title` VARCHAR(200) NOT NULL,
                        `location` VARCHAR(200) NOT NULL,
                        `village` VARCHAR(100) NOT NULL,
                        `issue_type` ENUM('power_outage', 'voltage_fluctuation', 'equipment_damage', 'line_fault', 'transformer_issue', 'billing_issue', 'other') NOT NULL,
                        `description` TEXT NOT NULL,
                        `urgency` ENUM('low', 'medium', 'high', 'emergency') DEFAULT 'medium',
                        `status` ENUM('pending', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending',
                        `assigned_to` VARCHAR(100) DEFAULT NULL,
                        `resolution_notes` TEXT DEFAULT NULL,
                        `resolved_at` DATETIME DEFAULT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        PRIMARY KEY (`id`),
                        INDEX `idx_report_id` (`report_id`),
                        INDEX `idx_user_id` (`user_id`),
                        INDEX `idx_status` (`status`),
                        INDEX `idx_village` (`village`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    
                    // Generate unique report ID
                    $report_id = 'RPT_' . date('Ymd') . '_' . strtoupper(substr(uniqid(), -6));
                    
                    $query = "INSERT INTO power_reports (report_id, user_id, user_name, title, location, village, issue_type, description, urgency, created_at) 
                              VALUES (:report_id, :user_id, :user_name, :title, :location, :village, :issue_type, :description, :urgency, NOW())";
                    
                    $stmt = $db->prepare($query);
                    $stmt->execute([
                        ':report_id' => $report_id,
                        ':user_id' => $current_user['user_id'],
                        ':user_name' => $current_user['name'],
                        ':title' => $title,
                        ':location' => $location,
                        ':village' => $village,
                        ':issue_type' => $issue_type,
                        ':description' => $description,
                        ':urgency' => $urgency
                    ]);
                    
                    // Log activity
                    logActivity($current_user['user_id'], 'report_submitted', "Submitted power report: $title");
                    
                    $success_message = "Report submitted successfully! Your report ID is: $report_id";
                    $report_data = [];
                    
                } catch(PDOException $e) {
                    error_log("Report submission error: " . $e->getMessage());
                    $error_message = 'Failed to submit report. Please try again later.';
                }
            }
        }
        $report_data = ['title' => $title ?? '', 'location' => $location ?? '', 'village' => $village ?? '', 'issue_type' => $issue_type ?? '', 'description' => $description ?? '', 'urgency' => $urgency ?? 'medium'];
    }
}

// Fetch user's reports if logged in
$user_reports = [];
if ($current_user) {
    try {
        $db = getDB();
        $query = "SELECT * FROM power_reports WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 10";
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $current_user['user_id']]);
        $user_reports = $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Fetch reports error: " . $e->getMessage());
    }
}

// Get statistics for dashboard
$stats = [
    'total' => 0,
    'pending' => 0,
    'in_progress' => 0,
    'resolved' => 0
];

if ($current_user) {
    try {
        $db = getDB();
        $query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
                  FROM power_reports WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $current_user['user_id']]);
        $stats = $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Stats error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Issue - PowerLink Rural</title>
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

        /* Main Container */
        .report-container {
            max-width: 1400px;
            margin: 100px auto 60px;
            padding: 0 20px;
        }

        /* Report Header */
        .report-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .report-header h1 {
            font-size: 2.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 15px;
        }

        .report-header p {
            color: #666;
            font-size: 1.1rem;
        }

        /* Two Column Layout */
        .report-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        /* Report Form */
        .report-form-container {
            background: white;
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .report-form-container h2 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: #1a2a3a;
        }

        .form-subtitle {
            color: #666;
            margin-bottom: 25px;
            font-size: 0.9rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #1a2a3a;
        }

        .form-group label .required {
            color: #e74c3c;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #f39c12;
            box-shadow: 0 0 0 3px rgba(243, 156, 18, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .urgency-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .urgency-option {
            flex: 1;
            text-align: center;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .urgency-option input {
            display: none;
        }

        .urgency-option label {
            cursor: pointer;
            display: block;
            margin: 0;
        }

        .urgency-option i {
            font-size: 1.2rem;
            margin-bottom: 5px;
            display: block;
        }

        .urgency-option.low:hover,
        .urgency-option.low.active {
            border-color: #27ae60;
            background: #e8f8f5;
        }

        .urgency-option.medium:hover,
        .urgency-option.medium.active {
            border-color: #f39c12;
            background: #fef5e7;
        }

        .urgency-option.high:hover,
        .urgency-option.high.active {
            border-color: #e67e22;
            background: #fdf2e9;
        }

        .urgency-option.emergency:hover,
        .urgency-option.emergency.active {
            border-color: #e74c3c;
            background: #fdecea;
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(243, 156, 18, 0.3);
        }

        /* Stats Cards */
        .stats-section {
            margin-bottom: 30px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .stat-card i {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .stat-card .stat-value {
            font-size: 1.8rem;
            font-weight: 800;
            color: #1a2a3a;
        }

        .stat-card .stat-label {
            color: #666;
            font-size: 0.85rem;
        }

        .stat-card.pending i { color: #f39c12; }
        .stat-card.in-progress i { color: #3498db; }
        .stat-card.resolved i { color: #27ae60; }
        .stat-card.total i { color: #667eea; }

        /* Recent Reports */
        .recent-reports {
            background: white;
            border-radius: 24px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .recent-reports h3 {
            margin-bottom: 20px;
            font-size: 1.3rem;
        }

        .report-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .report-item {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            transition: background 0.3s;
        }

        .report-item:hover {
            background: #f8f9fa;
        }

        .report-header-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .report-title {
            font-weight: 600;
            color: #1a2a3a;
        }

        .report-id {
            font-size: 0.75rem;
            color: #999;
            font-family: monospace;
        }

        .report-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .status-pending {
            background: #fef5e7;
            color: #f39c12;
        }

        .status-in_progress {
            background: #e8f0fe;
            color: #3498db;
        }

        .status-resolved {
            background: #e8f8f5;
            color: #27ae60;
        }

        .status-rejected {
            background: #fdecea;
            color: #e74c3c;
        }

        .report-desc {
            color: #666;
            font-size: 0.85rem;
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .report-meta {
            display: flex;
            gap: 15px;
            font-size: 0.7rem;
            color: #999;
        }

        .report-meta i {
            margin-right: 4px;
        }

        .empty-reports {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Login Required */
        .login-required {
            background: white;
            border-radius: 24px;
            padding: 60px 40px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .login-required i {
            font-size: 4rem;
            color: #f39c12;
            margin-bottom: 20px;
        }

        .login-required h2 {
            margin-bottom: 15px;
        }

        .login-required p {
            color: #666;
            margin-bottom: 25px;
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

        /* Loading Spinner */
        .loading-spinner {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid white;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 0.6s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 968px) {
            .report-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .report-header h1 {
                font-size: 1.8rem;
            }
            
            .report-form-container,
            .recent-reports {
                padding: 25px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .urgency-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">PowerLink <span>Rural</span></div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="solutions.php">Solutions</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="ideas.php">Ideas</a></li>
                <li><a href="report.php" class="active">Report Issue</a></li>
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

    <div class="report-container">
        <div class="report-header">
            <h1>Report a Power Issue</h1>
            <p>Help us serve you better by reporting electrical problems in your area</p>
        </div>

        <?php if (!$current_user): ?>
            <!-- Login Required Message -->
            <div class="login-required">
                <i class="fas fa-lock"></i>
                <h2>Login Required</h2>
                <p>Please login to report power issues and track your complaints.</p>
                <a href="login.php" class="btn-login-nav" style="display: inline-block;">Login Now</a>
                <a href="register.php" class="btn-login-nav" style="background: transparent; border: 2px solid #f39c12; color: #f39c12; margin-left: 10px;">Create Account</a>
            </div>
        <?php else: ?>
            <!-- Report Form and Stats -->
            <div class="report-grid">
                <!-- Left Column - Report Form -->
                <div>
                    <!-- Stats Cards -->
                    <div class="stats-section">
                        <div class="stats-grid">
                            <div class="stat-card total">
                                <i class="fas fa-clipboard-list"></i>
                                <div class="stat-value"><?php echo $stats['total'] ?? 0; ?></div>
                                <div class="stat-label">Total Reports</div>
                            </div>
                            <div class="stat-card pending">
                                <i class="fas fa-clock"></i>
                                <div class="stat-value"><?php echo $stats['pending'] ?? 0; ?></div>
                                <div class="stat-label">Pending</div>
                            </div>
                            <div class="stat-card in-progress">
                                <i class="fas fa-spinner fa-pulse"></i>
                                <div class="stat-value"><?php echo $stats['in_progress'] ?? 0; ?></div>
                                <div class="stat-label">In Progress</div>
                            </div>
                            <div class="stat-card resolved">
                                <i class="fas fa-check-circle"></i>
                                <div class="stat-value"><?php echo $stats['resolved'] ?? 0; ?></div>
                                <div class="stat-label">Resolved</div>
                            </div>
                        </div>
                    </div>

                    <!-- Report Form -->
                    <div class="report-form-container">
                        <h2>Submit New Report</h2>
                        <p class="form-subtitle">Fill in the details below to report a power issue</p>

                        <?php if ($success_message): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i>
                                <span><?php echo htmlspecialchars($success_message); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($error_message): ?>
                            <div class="alert alert-error">
                                <i class="fas fa-exclamation-circle"></i>
                                <span><?php echo htmlspecialchars($error_message); ?></span>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="reportForm">
                            <input type="hidden" name="action" value="submit_report">
                            
                            <div class="form-group">
                                <label>Report Title <span class="required">*</span></label>
                                <input type="text" name="title" placeholder="e.g., No power in my area since morning" 
                                       value="<?php echo htmlspecialchars($report_data['title'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Location/Address <span class="required">*</span></label>
                                <input type="text" name="location" placeholder="Specific location or landmark" 
                                       value="<?php echo htmlspecialchars($report_data['location'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Village Name <span class="required">*</span></label>
                                <input type="text" name="village" placeholder="Enter your village name" 
                                       value="<?php echo htmlspecialchars($report_data['village'] ?? ($current_user['village'] ?? '')); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Issue Type <span class="required">*</span></label>
                                <select name="issue_type" required>
                                    <option value="">Select issue type</option>
                                    <option value="power_outage" <?php echo (isset($report_data['issue_type']) && $report_data['issue_type'] == 'power_outage') ? 'selected' : ''; ?>>Power Outage</option>
                                    <option value="voltage_fluctuation" <?php echo (isset($report_data['issue_type']) && $report_data['issue_type'] == 'voltage_fluctuation') ? 'selected' : ''; ?>>Voltage Fluctuation</option>
                                    <option value="equipment_damage" <?php echo (isset($report_data['issue_type']) && $report_data['issue_type'] == 'equipment_damage') ? 'selected' : ''; ?>>Equipment Damage</option>
                                    <option value="line_fault" <?php echo (isset($report_data['issue_type']) && $report_data['issue_type'] == 'line_fault') ? 'selected' : ''; ?>>Line/Wire Fault</option>
                                    <option value="transformer_issue" <?php echo (isset($report_data['issue_type']) && $report_data['issue_type'] == 'transformer_issue') ? 'selected' : ''; ?>>Transformer Issue</option>
                                    <option value="billing_issue" <?php echo (isset($report_data['issue_type']) && $report_data['issue_type'] == 'billing_issue') ? 'selected' : ''; ?>>Billing Issue</option>
                                    <option value="other" <?php echo (isset($report_data['issue_type']) && $report_data['issue_type'] == 'other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Urgency Level <span class="required">*</span></label>
                                <div class="urgency-buttons" id="urgencyButtons">
                                    <div class="urgency-option low <?php echo (!isset($report_data['urgency']) || $report_data['urgency'] == 'low') ? 'active' : ''; ?>">
                                        <input type="radio" name="urgency" value="low" id="urgency_low" <?php echo (!isset($report_data['urgency']) || $report_data['urgency'] == 'low') ? 'checked' : ''; ?>>
                                        <label for="urgency_low">
                                            <i class="fas fa-thermometer-low"></i>
                                            Low
                                        </label>
                                    </div>
                                    <div class="urgency-option medium <?php echo (isset($report_data['urgency']) && $report_data['urgency'] == 'medium') ? 'active' : ''; ?>">
                                        <input type="radio" name="urgency" value="medium" id="urgency_medium" <?php echo (isset($report_data['urgency']) && $report_data['urgency'] == 'medium') ? 'checked' : ''; ?>>
                                        <label for="urgency_medium">
                                            <i class="fas fa-thermometer-half"></i>
                                            Medium
                                        </label>
                                    </div>
                                    <div class="urgency-option high <?php echo (isset($report_data['urgency']) && $report_data['urgency'] == 'high') ? 'active' : ''; ?>">
                                        <input type="radio" name="urgency" value="high" id="urgency_high" <?php echo (isset($report_data['urgency']) && $report_data['urgency'] == 'high') ? 'checked' : ''; ?>>
                                        <label for="urgency_high">
                                            <i class="fas fa-thermometer-three-quarters"></i>
                                            High
                                        </label>
                                    </div>
                                    <div class="urgency-option emergency <?php echo (isset($report_data['urgency']) && $report_data['urgency'] == 'emergency') ? 'active' : ''; ?>">
                                        <input type="radio" name="urgency" value="emergency" id="urgency_emergency" <?php echo (isset($report_data['urgency']) && $report_data['urgency'] == 'emergency') ? 'checked' : ''; ?>>
                                        <label for="urgency_emergency">
                                            <i class="fas fa-exclamation-triangle"></i>
                                            Emergency
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Detailed Description <span class="required">*</span></label>
                                <textarea name="description" placeholder="Please provide detailed information about the issue..." required><?php echo htmlspecialchars($report_data['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <button type="submit" class="btn-submit" id="submitBtn">
                                <i class="fas fa-paper-plane"></i> Submit Report
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Right Column - Recent Reports -->
                <div class="recent-reports">
                    <h3><i class="fas fa-history"></i> Your Recent Reports</h3>
                    <div class="report-list">
                        <?php if (empty($user_reports)): ?>
                            <div class="empty-reports">
                                <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 15px; display: block;"></i>
                                <p>No reports submitted yet</p>
                                <p style="font-size: 0.85rem;">Submit your first report using the form</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($user_reports as $report): ?>
                                <div class="report-item">
                                    <div class="report-header-info">
                                        <span class="report-title"><?php echo htmlspecialchars($report['title']); ?></span>
                                        <span class="report-id">ID: <?php echo htmlspecialchars($report['report_id']); ?></span>
                                    </div>
                                    <div class="report-header-info">
                                        <span class="report-status status-<?php echo str_replace('_', '', $report['status']); ?>">
                                            <?php 
                                                $status_labels = [
                                                    'pending' => '⏳ Pending',
                                                    'in_progress' => '🔄 In Progress',
                                                    'resolved' => '✅ Resolved',
                                                    'rejected' => '❌ Rejected'
                                                ];
                                                echo $status_labels[$report['status']] ?? $report['status'];
                                            ?>
                                        </span>
                                        <span class="report-meta">
                                            <span><i class="fas fa-calendar"></i> <?php echo date('d M Y', strtotime($report['created_at'])); ?></span>
                                        </span>
                                    </div>
                                    <div class="report-desc">
                                        <?php echo htmlspecialchars(substr($report['description'], 0, 100)) . (strlen($report['description']) > 100 ? '...' : ''); ?>
                                    </div>
                                    <div class="report-meta">
                                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($report['village']); ?></span>
                                        <span><i class="fas fa-tag"></i> <?php echo str_replace('_', ' ', ucfirst($report['issue_type'])); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 PowerLink Rural. Empowering rural communities with reliable electricity.</p>
            <p>
                <i class="fas fa-phone"></i> Helpline: 1800-123-4567 | 
                <i class="fas fa-envelope"></i> <a href="mailto:support@powerlinkrural.org">support@powerlinkrural.org</a>
            </p>
        </div>
    </footer>

    <script>
        // Urgency button selection
        document.querySelectorAll('.urgency-option').forEach(option => {
            option.addEventListener('click', function() {
                const radio = this.querySelector('input[type="radio"]');
                if (radio) {
                    radio.checked = true;
                    document.querySelectorAll('.urgency-option').forEach(opt => opt.classList.remove('active'));
                    this.classList.add('active');
                }
            });
        });

        // Form submission loading state
        document.getElementById('reportForm')?.addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            if (submitBtn) {
                submitBtn.innerHTML = '<span class="loading-spinner"></span> Submitting...';
                submitBtn.disabled = true;
            }
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 300);
            });
        }, 5000);
    </script>
</body>
</html>