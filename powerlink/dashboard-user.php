<?php
require_once 'db.php';

// Check if user is logged in
startSecureSession();
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user = getCurrentUser();

// Ensure user array has 'id' key
if (!$user || !isset($user['id'])) {
    // Something wrong with session, logout and redirect
    destroyUserSession();
    header('Location: login.php?error=session_expired');
    exit();
}

// Check if user is admin (should not access user dashboard)
if ($user['role'] === 'admin') {
    header('Location: dashboard-admin.php');
    exit();
}

// Handle form submissions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    // Submit complaint
    if (isset($_POST['submit_complaint'])) {
        $subject = trim($_POST['subject']);
        $description = trim($_POST['description']);
        if (empty($subject) || empty($description)) {
            $error = "Please fill all complaint fields.";
        } else {
            $stmt = $db->prepare("INSERT INTO complaints (user_id, subject, description, status, created_at) VALUES (?, ?, ?, 'pending', NOW())");
            $stmt->execute([$user['id'], $subject, $description]);
            $message = "Complaint submitted successfully.";
        }
    }
    
    // Request new connection
    if (isset($_POST['submit_connection'])) {
        $village = trim($_POST['village']);
        $house_number = trim($_POST['house_number']);
        $phone = trim($_POST['phone']);
        if (empty($village) || empty($house_number) || empty($phone)) {
            $error = "All fields are required for connection request.";
        } else {
            $stmt = $db->prepare("INSERT INTO connection_requests (user_id, village, house_number, phone, status, request_date) VALUES (?, ?, ?, ?, 'pending', NOW())");
            $stmt->execute([$user['id'], $village, $house_number, $phone]);
            $message = "Connection request submitted. Our team will contact you.";
        }
    }
    
    // Update profile
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        $village = trim($_POST['village']);
        if (empty($name)) {
            $error = "Name cannot be empty.";
        } else {
            $stmt = $db->prepare("UPDATE users SET name = ?, phone = ?, village = ? WHERE id = ?");
            $stmt->execute([$name, $phone, $village, $user['id']]);
            $_SESSION['user_name'] = $name;
            $user['name'] = $name;
            $message = "Profile updated successfully.";
        }
    }
}

// Fetch user data from database (to get phone, village, etc.)
$db = getDB();
$userData = [];
try {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $userData = $stmt->fetch() ?: [];
} catch (PDOException $e) {
    // Table might not have extra columns, ignore
}

// Fetch complaints
$complaints = [];
try {
    $stmt = $db->prepare("SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user['id']]);
    $complaints = $stmt->fetchAll();
} catch (PDOException $e) {
    // Table may not exist yet
}

// Fetch connection requests
$requests = [];
try {
    $stmt = $db->prepare("SELECT * FROM connection_requests WHERE user_id = ? ORDER BY request_date DESC");
    $stmt->execute([$user['id']]);
    $requests = $stmt->fetchAll();
} catch (PDOException $e) {}

// Fetch bills
$bills = [];
try {
    $stmt = $db->prepare("SELECT * FROM bills WHERE user_id = ? ORDER BY due_date DESC");
    $stmt->execute([$user['id']]);
    $bills = $stmt->fetchAll();
} catch (PDOException $e) {}

// Demo usage data (replace with real meter reading if available)
$current_usage = 234;
$previous_usage = 210;
$bill_amount = 845;
$due_date = '2025-05-10';
$connection_status = 'Active';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - PowerLink Rural</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: #f0f2f5;
        }
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100%;
            width: 260px;
            background: linear-gradient(135deg, #2c3e50, #1a252f);
            color: white;
            padding: 20px 0;
            transition: all 0.3s;
            z-index: 100;
        }
        .sidebar-header {
            text-align: center;
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        .sidebar-header h3 {
            font-size: 1.5rem;
        }
        .sidebar-header p {
            font-size: 0.8rem;
            opacity: 0.8;
        }
        .sidebar-menu {
            list-style: none;
        }
        .sidebar-menu li {
            padding: 12px 25px;
            margin: 5px 0;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .sidebar-menu li:hover, .sidebar-menu li.active {
            background: rgba(255,255,255,0.1);
            border-left: 4px solid #ff9800;
        }
        .sidebar-menu li i {
            width: 24px;
        }
        .main-content {
            margin-left: 260px;
            padding: 20px;
        }
        .top-bar {
            background: white;
            padding: 15px 25px;
            border-radius: 12px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .avatar {
            width: 40px;
            height: 40px;
            background: #ff9800;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-3px);
        }
        .stat-info h4 {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 8px;
        }
        .stat-info .value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2c3e50;
        }
        .stat-icon {
            font-size: 2.5rem;
            color: #ff9800;
            opacity: 0.7;
        }
        .section {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: none;
        }
        .section.active-section {
            display: block;
        }
        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ff9800;
            display: inline-block;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.95rem;
        }
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        button {
            background: #ff9800;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
        }
        button:hover {
            background: #f57c00;
        }
        .message {
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .message.success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }
        .message.error {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #c62828;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th, .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .data-table th {
            background: #f8f9fa;
            font-weight: 600;
        }
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge.pending { background: #fff3cd; color: #856404; }
        .badge.resolved { background: #d4edda; color: #155724; }
        .badge.active { background: #d1ecf1; color: #0c5460; }
        .menu-toggle {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 101;
            background: #ff9800;
            padding: 10px;
            border-radius: 8px;
            color: white;
            cursor: pointer;
        }
        @media (max-width: 768px) {
            .sidebar {
                left: -260px;
            }
            .main-content {
                margin-left: 0;
            }
            .sidebar.open {
                left: 0;
            }
            .menu-toggle {
                display: block;
            }
        }
    </style>
</head>
<body>

<div class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></div>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-bolt"></i> PowerLink</h3>
        <p>Rural Energy Solutions</p>
    </div>
    <ul class="sidebar-menu">
        <li data-section="overview" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</li>
        <li data-section="usage"><i class="fas fa-chart-line"></i> Usage & Bills</li>
        <li data-section="complaints"><i class="fas fa-exclamation-triangle"></i> Complaints</li>
        <li data-section="connection"><i class="fas fa-plug"></i> New Connection</li>
        <li data-section="profile"><i class="fas fa-user-circle"></i> My Profile</li>
        <li data-section="notifications"><i class="fas fa-bell"></i> Notifications</li>
        <li onclick="window.location.href='logout.php'"><i class="fas fa-sign-out-alt"></i> Logout</li>
    </ul>
</div>

<div class="main-content">
    <div class="top-bar">
        <div class="page-title" id="pageTitle">Dashboard</div>
        <div class="user-info">
            <span><?php echo htmlspecialchars($user['name']); ?></span>
            <div class="avatar"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="message success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Overview Section -->
    <div id="overview-section" class="section active-section">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Current Usage (kWh)</h4>
                    <div class="value"><?php echo $current_usage; ?> kWh</div>
                    <small>⬆️ <?php echo round(($current_usage - $previous_usage)/max($previous_usage,1)*100); ?>% from last month</small>
                </div>
                <div class="stat-icon"><i class="fas fa-charging-station"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Current Bill</h4>
                    <div class="value">₹<?php echo number_format($bill_amount); ?></div>
                    <small>Due: <?php echo date('d M Y', strtotime($due_date)); ?></small>
                </div>
                <div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Connection Status</h4>
                    <div class="value" style="color: #2e7d32;"><?php echo $connection_status; ?></div>
                    <small>Active since <?php echo isset($userData['created_at']) ? date('M Y', strtotime($userData['created_at'])) : 'Jan 2025'; ?></small>
                </div>
                <div class="stat-icon"><i class="fas fa-plug"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4>Open Complaints</h4>
                    <div class="value"><?php echo count(array_filter($complaints, fn($c) => $c['status'] == 'pending')); ?></div>
                    <small>Resolved: <?php echo count(array_filter($complaints, fn($c) => $c['status'] == 'resolved')); ?></small>
                </div>
                <div class="stat-icon"><i class="fas fa-headset"></i></div>
            </div>
        </div>
        <h3 class="section-title">Recent Bills</h3>
        <table class="data-table">
            <thead><tr><th>Month</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php if (count($bills) > 0): ?>
                    <?php foreach (array_slice($bills, 0, 5) as $bill): ?>
                    <tr>
                        <td><?php echo date('F Y', strtotime($bill['month'] ?? $bill['due_date'])); ?></td>
                        <td>₹<?php echo number_format($bill['amount']); ?></td>
                        <td><?php echo date('d M Y', strtotime($bill['due_date'])); ?></td>
                        <td><span class="badge <?php echo $bill['status'] == 'paid' ? 'resolved' : 'pending'; ?>"><?php echo ucfirst($bill['status']); ?></span></td>
                        <td><?php if ($bill['status'] != 'paid'): ?><button onclick="alert('Payment gateway coming soon')">Pay Now</button><?php else: ?>-<?php endif; ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5">No bills found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Usage & Bills Section -->
    <div id="usage-section" class="section">
        <h3 class="section-title">Usage & Billing</h3>
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-info"><h4>This Month Usage</h4><div class="value"><?php echo $current_usage; ?> kWh</div></div></div>
            <div class="stat-card"><div class="stat-info"><h4>Last Month Usage</h4><div class="value"><?php echo $previous_usage; ?> kWh</div></div></div>
            <div class="stat-card"><div class="stat-info"><h4>Average Daily</h4><div class="value"><?php echo round($current_usage/30); ?> kWh</div></div></div>
        </div>
        <canvas id="usageChart" style="max-height: 300px; width:100%;"></canvas>
        <h3 class="section-title" style="margin-top: 30px;">Bill History</h3>
        <table class="data-table">
            <thead><tr><th>Month</th><th>Amount</th><th>Due Date</th><th>Status</th></tr></thead>
            <tbody>
                <?php if (count($bills) > 0): ?>
                    <?php foreach ($bills as $bill): ?>
                    <tr>
                        <td><?php echo date('F Y', strtotime($bill['month'] ?? $bill['due_date'])); ?></td>
                        <td>₹<?php echo number_format($bill['amount']); ?></td>
                        <td><?php echo date('d M Y', strtotime($bill['due_date'])); ?></td>
                        <td><span class="badge <?php echo $bill['status'] == 'paid' ? 'resolved' : 'pending'; ?>"><?php echo ucfirst($bill['status']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4">No billing history.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Complaints Section -->
    <div id="complaints-section" class="section">
        <h3 class="section-title">Raise a Complaint</h3>
        <form method="POST">
            <input type="hidden" name="submit_complaint" value="1">
            <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" required placeholder="e.g., Power outage, Voltage fluctuation">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" required placeholder="Please describe your issue in detail..."></textarea>
            </div>
            <button type="submit"><i class="fas fa-paper-plane"></i> Submit Complaint</button>
        </form>
        <h3 class="section-title" style="margin-top: 30px;">Your Complaints</h3>
        <?php if (count($complaints) > 0): ?>
            <table class="data-table">
                <thead><tr><th>Date</th><th>Subject</th><th>Status</th><th>Response</th></tr></thead>
                <tbody>
                    <?php foreach ($complaints as $c): ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($c['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($c['subject']); ?></td>
                        <td><span class="badge <?php echo $c['status'] == 'pending' ? 'pending' : 'resolved'; ?>"><?php echo ucfirst($c['status']); ?></span></td>
                        <td><?php echo htmlspecialchars($c['admin_response'] ?? 'Awaiting response'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No complaints raised yet.</p>
        <?php endif; ?>
    </div>

    <!-- New Connection Section -->
    <div id="connection-section" class="section">
        <h3 class="section-title">Request New Connection</h3>
        <form method="POST">
            <input type="hidden" name="submit_connection" value="1">
            <div class="form-group">
                <label>Village / Locality</label>
                <input type="text" name="village" required value="<?php echo htmlspecialchars($userData['village'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>House / Door Number</label>
                <input type="text" name="house_number" required>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone" required value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>">
            </div>
            <button type="submit"><i class="fas fa-bolt"></i> Submit Request</button>
        </form>
        <h3 class="section-title" style="margin-top: 30px;">Previous Requests</h3>
        <?php if (count($requests) > 0): ?>
            <table class="data-table">
                <thead><tr><th>Request Date</th><th>Village</th><th>Status</th><th>Approved Date</th></tr></thead>
                <tbody>
                    <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($req['request_date'])); ?></td>
                        <td><?php echo htmlspecialchars($req['village']); ?></td>
                        <td><span class="badge <?php echo $req['status'] == 'pending' ? 'pending' : 'resolved'; ?>"><?php echo ucfirst($req['status']); ?></span></td>
                        <td><?php echo $req['approved_date'] ? date('d M Y', strtotime($req['approved_date'])) : '-'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No connection requests yet.</p>
        <?php endif; ?>
    </div>

    <!-- Profile Section -->
    <div id="profile-section" class="section">
        <h3 class="section-title">My Profile</h3>
        <form method="POST">
            <input type="hidden" name="update_profile" value="1">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" required value="<?php echo htmlspecialchars($user['name']); ?>">
            </div>
            <div class="form-group">
                <label>Email (cannot be changed)</label>
                <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone" value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Village / Area</label>
                <input type="text" name="village" value="<?php echo htmlspecialchars($userData['village'] ?? ''); ?>">
            </div>
            <button type="submit"><i class="fas fa-save"></i> Update Profile</button>
        </form>
    </div>

    <!-- Notifications Section -->
    <div id="notifications-section" class="section">
        <h3 class="section-title">Notifications</h3>
        <?php
        $notifications = [];
        try {
            $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$user['id']]);
            $notifications = $stmt->fetchAll();
        } catch (Exception $e) {}
        ?>
        <?php if (count($notifications) > 0): ?>
            <?php foreach ($notifications as $notif): ?>
                <div class="stat-card" style="margin-bottom: 15px;">
                    <div class="stat-info">
                        <strong><?php echo htmlspecialchars($notif['title']); ?></strong>
                        <p><?php echo htmlspecialchars($notif['message']); ?></p>
                        <small><?php echo date('d M Y h:i A', strtotime($notif['created_at'])); ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="stat-card">
                <p><i class="fas fa-bell-slash"></i> No notifications yet.</p>
            </div>
            <div class="stat-card">
                <h4>Sample Notifications</h4>
                <ul>
                    <li>🔔 Your bill for April 2025 is due on 10th May.</li>
                    <li>⚡ Scheduled maintenance in your area on 15th May, 9am-12pm.</li>
                    <li>✅ Your complaint #C123 has been resolved.</li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    const sections = document.querySelectorAll('.section');
    const menuItems = document.querySelectorAll('.sidebar-menu li');
    const pageTitle = document.getElementById('pageTitle');

    function showSection(sectionId) {
        sections.forEach(sec => sec.classList.remove('active-section'));
        document.getElementById(sectionId + '-section').classList.add('active-section');
        menuItems.forEach(item => item.classList.remove('active'));
        const activeItem = Array.from(menuItems).find(item => item.getAttribute('data-section') === sectionId);
        if (activeItem) activeItem.classList.add('active');
        let title = { overview:'Dashboard', usage:'Usage & Bills', complaints:'Complaints', connection:'New Connection', profile:'My Profile', notifications:'Notifications' }[sectionId] || 'Dashboard';
        pageTitle.innerText = title;
    }

    menuItems.forEach(item => {
        const sec = item.getAttribute('data-section');
        if (sec) item.addEventListener('click', () => showSection(sec));
    });

    const ctx = document.getElementById('usageChart')?.getContext('2d');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Electricity Usage (kWh)',
                    data: [180, 195, 210, 225, 234, 240],
                    borderColor: '#ff9800',
                    backgroundColor: 'rgba(255,152,0,0.1)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: { responsive: true }
        });
    }

    document.getElementById('menuToggle').addEventListener('click', () => {
        document.getElementById('sidebar').classList.toggle('open');
    });
</script>
</body>
</html>