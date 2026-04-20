<?php
require_once 'db.php';

startSecureSession();
if (!isLoggedIn() || getCurrentUser()['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$admin = getCurrentUser();
$db = getDB();
$message = '';
$error = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update complaint status & response
    if (isset($_POST['update_complaint'])) {
        $complaint_id = $_POST['complaint_id'];
        $status = $_POST['status'];
        $response = trim($_POST['admin_response']);
        $stmt = $db->prepare("UPDATE complaints SET status = ?, admin_response = ?, resolved_at = IF(? = 'resolved', NOW(), NULL) WHERE id = ?");
        $stmt->execute([$status, $response, $status, $complaint_id]);
        $message = "Complaint updated.";
    }
    // Update connection request
    elseif (isset($_POST['update_connection'])) {
        $req_id = $_POST['req_id'];
        $status = $_POST['status'];
        $stmt = $db->prepare("UPDATE connection_requests SET status = ?, approved_date = IF(? = 'approved', NOW(), NULL) WHERE id = ?");
        $stmt->execute([$status, $status, $req_id]);
        $message = "Connection request updated.";
    }
    // Send notification
    elseif (isset($_POST['send_notification'])) {
        $user_id = $_POST['user_id'];
        $title = trim($_POST['title']);
        $msg = trim($_POST['message']);
        if ($user_id && $title && $msg) {
            $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $title, $msg]);
            $message = "Notification sent.";
        } else {
            $error = "All fields required.";
        }
    }
    // Add bill
    elseif (isset($_POST['add_bill'])) {
        $user_id = $_POST['user_id'];
        $month = $_POST['month'];
        $amount = $_POST['amount'];
        $due_date = $_POST['due_date'];
        $stmt = $db->prepare("INSERT INTO bills (user_id, month, amount, due_date, status) VALUES (?, ?, ?, ?, 'unpaid')");
        $stmt->execute([$user_id, $month, $amount, $due_date]);
        $message = "Bill added.";
    }
    // Mark bill as paid
    elseif (isset($_POST['mark_paid'])) {
        $bill_id = $_POST['bill_id'];
        $stmt = $db->prepare("UPDATE bills SET status = 'paid', paid_date = NOW() WHERE id = ?");
        $stmt->execute([$bill_id]);
        $message = "Bill marked as paid.";
    }
    // Delete user
    elseif (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        // Prevent admin from deleting themselves
        if ($user_id != $admin['id']) {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $message = "User deleted.";
        } else {
            $error = "You cannot delete your own admin account.";
        }
    }
    // Update user profile (admin edit)
    elseif (isset($_POST['edit_user'])) {
        $user_id = $_POST['user_id'];
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        $village = trim($_POST['village']);
        $role = $_POST['role'];
        $stmt = $db->prepare("UPDATE users SET name = ?, phone = ?, village = ?, role = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $village, $role, $user_id]);
        $message = "User updated.";
    }
}

// Fetch statistics
$totalUsers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalComplaints = $db->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
$pendingComplaints = $db->query("SELECT COUNT(*) FROM complaints WHERE status = 'pending'")->fetchColumn();
$pendingConnections = $db->query("SELECT COUNT(*) FROM connection_requests WHERE status = 'pending'")->fetchColumn();
$unpaidBills = $db->query("SELECT COUNT(*) FROM bills WHERE status = 'unpaid'")->fetchColumn();

// Fetch data tables
$users = $db->query("SELECT id, name, email, phone, village, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();
$complaints = $db->query("SELECT c.*, u.name as user_name, u.email FROM complaints c JOIN users u ON c.user_id = u.id ORDER BY c.created_at DESC")->fetchAll();
$connections = $db->query("SELECT r.*, u.name as user_name, u.email FROM connection_requests r JOIN users u ON r.user_id = u.id ORDER BY r.request_date DESC")->fetchAll();
$bills = $db->query("SELECT b.*, u.name as user_name FROM bills b JOIN users u ON b.user_id = u.id ORDER BY b.due_date DESC")->fetchAll();
$notifications = $db->query("SELECT n.*, u.name as user_name FROM notifications n JOIN users u ON n.user_id = u.id ORDER BY n.created_at DESC LIMIT 30")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - PowerLink Rural</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Inter', sans-serif; background: #f0f2f5; }
        /* Sidebar */
        .sidebar {
            position: fixed; left:0; top:0; width:260px; height:100%;
            background: linear-gradient(135deg, #2c3e50, #1a252f);
            color: white; padding:20px 0; transition:0.3s; z-index:100;
        }
        .sidebar-header { text-align:center; padding:20px; border-bottom:1px solid rgba(255,255,255,0.1); }
        .sidebar-header h3 { font-size:1.5rem; }
        .sidebar-header p { font-size:0.8rem; opacity:0.8; }
        .sidebar-menu { list-style:none; margin-top:20px; }
        .sidebar-menu li {
            padding:12px 25px; margin:5px 0; cursor:pointer; display:flex; align-items:center; gap:12px;
            transition:0.3s;
        }
        .sidebar-menu li:hover, .sidebar-menu li.active { background:rgba(255,255,255,0.1); border-left:4px solid #ff9800; }
        .sidebar-menu li i { width:24px; }
        /* Main content */
        .main-content { margin-left:260px; padding:20px; }
        .top-bar {
            background:white; padding:15px 25px; border-radius:12px;
            display:flex; justify-content:space-between; align-items:center; margin-bottom:25px;
            box-shadow:0 2px 5px rgba(0,0,0,0.05);
        }
        .page-title { font-size:1.5rem; font-weight:600; }
        .user-info { display:flex; align-items:center; gap:15px; }
        .avatar {
            width:40px; height:40px; background:#ff9800; border-radius:50%;
            display:flex; align-items:center; justify-content:center; font-weight:bold; color:white;
        }
        /* Stats cards */
        .stats-grid {
            display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:20px; margin-bottom:30px;
        }
        .stat-card {
            background:white; padding:20px; border-radius:16px; display:flex; justify-content:space-between;
            align-items:center; box-shadow:0 2px 8px rgba(0,0,0,0.05); transition:transform 0.2s;
        }
        .stat-card:hover { transform:translateY(-3px); }
        .stat-info h4 { font-size:0.85rem; color:#666; margin-bottom:8px; }
        .stat-info .value { font-size:1.8rem; font-weight:700; color:#2c3e50; }
        .stat-icon { font-size:2.5rem; color:#ff9800; opacity:0.7; }
        /* Sections */
        .section {
            background:white; border-radius:20px; padding:25px; margin-bottom:30px; display:none;
            box-shadow:0 2px 10px rgba(0,0,0,0.05);
        }
        .section.active-section { display:block; }
        .section-title {
            font-size:1.3rem; font-weight:600; margin-bottom:20px; padding-bottom:10px;
            border-bottom:2px solid #ff9800; display:inline-block;
        }
        /* Forms & tables */
        .form-group { margin-bottom:15px; }
        label { display:block; margin-bottom:8px; font-weight:500; color:#333; }
        input, textarea, select {
            width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;
            font-family:inherit; font-size:0.95rem;
        }
        button, .btn {
            background:#ff9800; color:white; border:none; padding:8px 20px; border-radius:8px;
            cursor:pointer; font-weight:600; transition:0.3s;
        }
        button:hover, .btn:hover { background:#f57c00; }
        .data-table { width:100%; border-collapse:collapse; overflow-x:auto; display:block; }
        .data-table th, .data-table td { padding:12px; text-align:left; border-bottom:1px solid #eee; }
        .data-table th { background:#f8f9fa; font-weight:600; }
        .badge {
            padding:4px 10px; border-radius:20px; font-size:0.75rem; font-weight:600; display:inline-block;
        }
        .badge.pending { background:#fff3cd; color:#856404; }
        .badge.in-progress { background:#cce5ff; color:#004085; }
        .badge.resolved, .badge.approved, .badge.paid { background:#d4edda; color:#155724; }
        .badge.rejected, .badge.unpaid { background:#f8d7da; color:#721c24; }
        .message {
            padding:12px; border-radius:10px; margin-bottom:20px;
        }
        .message.success { background:#e8f5e9; color:#2e7d32; border-left:4px solid #2e7d32; }
        .message.error { background:#ffebee; color:#c62828; border-left:4px solid #c62828; }
        .action-buttons { display:flex; gap:5px; flex-wrap:wrap; }
        /* Modal */
        .modal {
            display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%;
            background:rgba(0,0,0,0.5); justify-content:center; align-items:center;
        }
        .modal-content {
            background:white; padding:25px; border-radius:16px; width:500px; max-width:90%;
        }
        .modal-header { display:flex; justify-content:space-between; margin-bottom:20px; }
        .close { cursor:pointer; font-size:24px; }
        /* Responsive */
        .menu-toggle { display:none; position:fixed; top:15px; left:15px; z-index:101; background:#ff9800; padding:10px; border-radius:8px; color:white; cursor:pointer; }
        @media (max-width:768px) {
            .sidebar { left:-260px; }
            .main-content { margin-left:0; }
            .sidebar.open { left:0; }
            .menu-toggle { display:block; }
            .data-table { display:block; overflow-x:auto; }
        }
    </style>
</head>
<body>

<div class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></div>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-bolt"></i> PowerLink</h3>
        <p>Admin Panel</p>
    </div>
    <ul class="sidebar-menu">
        <li data-section="overview" class="active"><i class="fas fa-tachometer-alt"></i> Overview</li>
        <li data-section="users"><i class="fas fa-users"></i> Users</li>
        <li data-section="complaints"><i class="fas fa-exclamation-triangle"></i> Complaints</li>
        <li data-section="connections"><i class="fas fa-plug"></i> Connections</li>
        <li data-section="bills"><i class="fas fa-file-invoice-dollar"></i> Bills</li>
        <li data-section="notifications"><i class="fas fa-bell"></i> Notifications</li>
        <li onclick="window.location.href='logout.php'"><i class="fas fa-sign-out-alt"></i> Logout</li>
    </ul>
</div>

<div class="main-content">
    <div class="top-bar">
        <div class="page-title" id="pageTitle">Overview</div>
        <div class="user-info">
            <span><?php echo htmlspecialchars($admin['name']); ?></span>
            <div class="avatar"><?php echo strtoupper(substr($admin['name'],0,1)); ?></div>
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
                <div class="stat-info"><h4>Total Users</h4><div class="value"><?php echo $totalUsers; ?></div></div>
                <div class="stat-icon"><i class="fas fa-users"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info"><h4>Total Complaints</h4><div class="value"><?php echo $totalComplaints; ?></div></div>
                <div class="stat-icon"><i class="fas fa-headset"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info"><h4>Pending Complaints</h4><div class="value"><?php echo $pendingComplaints; ?></div></div>
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info"><h4>Pending Connections</h4><div class="value"><?php echo $pendingConnections; ?></div></div>
                <div class="stat-icon"><i class="fas fa-plug"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info"><h4>Unpaid Bills</h4><div class="value"><?php echo $unpaidBills; ?></div></div>
                <div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
            </div>
        </div>
        <p style="color:#666; text-align:center;">Welcome to the admin dashboard. Use the sidebar to manage users, complaints, connections, bills, and notifications.</p>
    </div>

    <!-- Users Section -->
    <div id="users-section" class="section">
        <h3 class="section-title">Manage Users</h3>
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Village</th><th>Role</th><th>Registered</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo $u['id']; ?></td>
                        <td><?php echo htmlspecialchars($u['name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo htmlspecialchars($u['phone'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($u['village'] ?? '-'); ?></td>
                        <td><span class="badge <?php echo $u['role']; ?>"><?php echo ucfirst($u['role']); ?></span></td>
                        <td><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                        <td class="action-buttons">
                            <button class="btn edit-user" data-id="<?php echo $u['id']; ?>" data-name="<?php echo htmlspecialchars($u['name']); ?>" data-phone="<?php echo htmlspecialchars($u['phone']??''); ?>" data-village="<?php echo htmlspecialchars($u['village']??''); ?>" data-role="<?php echo $u['role']; ?>"><i class="fas fa-edit"></i> Edit</button>
                            <?php if ($u['id'] != $admin['id']): ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this user?');">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <button type="submit" name="delete_user" style="background:#dc3545;"><i class="fas fa-trash"></i> Delete</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Complaints Section -->
    <div id="complaints-section" class="section">
        <h3 class="section-title">Manage Complaints</h3>
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead><tr><th>ID</th><th>User</th><th>Subject</th><th>Description</th><th>Status</th><th>Response</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($complaints as $c): ?>
                    <tr>
                        <td><?php echo $c['id']; ?></td>
                        <td><?php echo htmlspecialchars($c['user_name']); ?></td>
                        <td><?php echo htmlspecialchars($c['subject']); ?></td>
                        <td><?php echo htmlspecialchars(substr($c['description'],0,50)) . (strlen($c['description'])>50?'...':''); ?></td>
                        <td><span class="badge <?php echo $c['status']; ?>"><?php echo ucfirst($c['status']); ?></span></td>
                        <td><?php echo htmlspecialchars($c['admin_response'] ?? '-'); ?></td>
                        <td>
                            <form method="POST" style="display:flex; gap:5px; flex-wrap:wrap;">
                                <input type="hidden" name="complaint_id" value="<?php echo $c['id']; ?>">
                                <select name="status">
                                    <option value="pending" <?php echo $c['status']=='pending'?'selected':''; ?>>Pending</option>
                                    <option value="in-progress" <?php echo $c['status']=='in-progress'?'selected':''; ?>>In Progress</option>
                                    <option value="resolved" <?php echo $c['status']=='resolved'?'selected':''; ?>>Resolved</option>
                                </select>
                                <input type="text" name="admin_response" placeholder="Response" value="<?php echo htmlspecialchars($c['admin_response']??''); ?>">
                                <button type="submit" name="update_complaint">Update</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Connections Section -->
    <div id="connections-section" class="section">
        <h3 class="section-title">Connection Requests</h3>
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead><tr><th>ID</th><th>User</th><th>Village</th><th>House No</th><th>Phone</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($connections as $req): ?>
                    <tr>
                        <td><?php echo $req['id']; ?></td>
                        <td><?php echo htmlspecialchars($req['user_name']); ?></td>
                        <td><?php echo htmlspecialchars($req['village']); ?></td>
                        <td><?php echo htmlspecialchars($req['house_number']); ?></td>
                        <td><?php echo htmlspecialchars($req['phone']); ?></td>
                        <td><span class="badge <?php echo $req['status']; ?>"><?php echo ucfirst($req['status']); ?></span></td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="req_id" value="<?php echo $req['id']; ?>">
                                <select name="status">
                                    <option value="pending" <?php echo $req['status']=='pending'?'selected':''; ?>>Pending</option>
                                    <option value="approved" <?php echo $req['status']=='approved'?'selected':''; ?>>Approve</option>
                                    <option value="rejected" <?php echo $req['status']=='rejected'?'selected':''; ?>>Reject</option>
                                </select>
                                <button type="submit" name="update_connection">Update</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bills Section -->
    <div id="bills-section" class="section">
        <h3 class="section-title">Bills Management</h3>
        <form method="POST" style="background:#f8f9fa; padding:20px; border-radius:12px; margin-bottom:25px;">
            <h4>Add New Bill</h4>
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px;">
                <select name="user_id" required>
                    <option value="">Select User</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name']); ?> (<?php echo $u['email']; ?>)</option>
                    <?php endforeach; ?>
                </select>
                <input type="month" name="month" required>
                <input type="number" step="0.01" name="amount" placeholder="Amount (₹)" required>
                <input type="date" name="due_date" required>
                <button type="submit" name="add_bill">Add Bill</button>
            </div>
        </form>
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead><tr><th>User</th><th>Month</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($bills as $b): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($b['user_name']); ?></td>
                        <td><?php echo date('F Y', strtotime($b['month'])); ?></td>
                        <td>₹<?php echo number_format($b['amount'],2); ?></td>
                        <td><?php echo date('d M Y', strtotime($b['due_date'])); ?></td>
                        <td><span class="badge <?php echo $b['status']; ?>"><?php echo ucfirst($b['status']); ?></span></td>
                        <td>
                            <?php if ($b['status'] == 'unpaid'): ?>
                            <form method="POST">
                                <input type="hidden" name="bill_id" value="<?php echo $b['id']; ?>">
                                <button type="submit" name="mark_paid">Mark Paid</button>
                            </form>
                            <?php else: ?>-<?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Notifications Section -->
    <div id="notifications-section" class="section">
        <h3 class="section-title">Send Notification</h3>
        <form method="POST" style="background:#f8f9fa; padding:20px; border-radius:12px; margin-bottom:25px;">
            <div class="form-group">
                <label>Select User</label>
                <select name="user_id" required>
                    <option value="">-- Select User --</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name']); ?> (<?php echo $u['email']; ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Title</label><input type="text" name="title" required></div>
            <div class="form-group"><label>Message</label><textarea name="message" rows="3" required></textarea></div>
            <button type="submit" name="send_notification">Send Notification</button>
        </form>
        <h3 class="section-title">Recent Notifications</h3>
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead><tr><th>To User</th><th>Title</th><th>Message</th><th>Sent On</th></tr></thead>
                <tbody>
                    <?php foreach ($notifications as $n): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($n['user_name']); ?></td>
                        <td><?php echo htmlspecialchars($n['title']); ?></td>
                        <td><?php echo htmlspecialchars($n['message']); ?></td>
                        <td><?php echo date('d M Y H:i', strtotime($n['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header"><h3>Edit User</h3><span class="close">&times;</span></div>
        <form method="POST" id="editUserForm">
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="form-group"><label>Name</label><input type="text" name="name" id="edit_name" required></div>
            <div class="form-group"><label>Phone</label><input type="text" name="phone" id="edit_phone"></div>
            <div class="form-group"><label>Village</label><input type="text" name="village" id="edit_village"></div>
            <div class="form-group"><label>Role</label>
                <select name="role" id="edit_role">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <button type="submit" name="edit_user">Update User</button>
        </form>
    </div>
</div>

<script>
    // Sidebar navigation
    const sections = document.querySelectorAll('.section');
    const menuItems = document.querySelectorAll('.sidebar-menu li');
    const pageTitle = document.getElementById('pageTitle');
    function showSection(sectionId) {
        sections.forEach(sec => sec.classList.remove('active-section'));
        document.getElementById(sectionId + '-section').classList.add('active-section');
        menuItems.forEach(item => item.classList.remove('active'));
        const activeItem = Array.from(menuItems).find(item => item.getAttribute('data-section') === sectionId);
        if (activeItem) activeItem.classList.add('active');
        const titles = { overview:'Overview', users:'Users', complaints:'Complaints', connections:'Connections', bills:'Bills', notifications:'Notifications' };
        pageTitle.innerText = titles[sectionId] || 'Dashboard';
    }
    menuItems.forEach(item => {
        const sec = item.getAttribute('data-section');
        if (sec) item.addEventListener('click', () => showSection(sec));
    });

    // Mobile menu toggle
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    if (menuToggle) {
        menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    }

    // Edit user modal
    const modal = document.getElementById('editUserModal');
    const closeModal = document.querySelector('.close');
    const editButtons = document.querySelectorAll('.edit-user');
    editButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('edit_user_id').value = btn.dataset.id;
            document.getElementById('edit_name').value = btn.dataset.name;
            document.getElementById('edit_phone').value = btn.dataset.phone;
            document.getElementById('edit_village').value = btn.dataset.village;
            document.getElementById('edit_role').value = btn.dataset.role;
            modal.style.display = 'flex';
        });
    });
    if (closeModal) closeModal.onclick = () => modal.style.display = 'none';
    window.onclick = (e) => { if (e.target == modal) modal.style.display = 'none'; };
</script>
</body>
</html>