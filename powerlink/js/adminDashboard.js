// Admin Dashboard JavaScript
// Handles all admin functionality including reports, ideas, users, analytics, and logout

// Storage Keys
const STORAGE_KEYS = {
    ISSUES: 'powerlink_issues',
    IDEAS: 'powerlink_ideas',
    USERS: 'powerlink_users',
    CURRENT_USER: 'powerlink_current_user',
    ADMIN_ACTIVITY: 'admin_activity_log',
    SYSTEM_SETTINGS: 'system_settings'
};

// ==================== INITIALIZATION ====================
document.addEventListener('DOMContentLoaded', () => {
    // Check authentication
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    
    if (!currentUser || currentUser.role !== 'admin') {
        window.location.href = 'login.html';
        return;
    }
    
    // Initialize dashboard
    initializeAdminDashboard(currentUser);
    
    // Load all data
    loadAllReports();
    loadAllIdeas();
    loadAllUsers();
    updateAdminStats();
    loadAdminActivity();
    
    // Setup tab switching
    setupTabSwitching();
    
    // Setup logout with confirmation
    setupLogout();
    
    // Setup auto-refresh (every 30 seconds)
    startAutoRefresh();
    
    // Setup search and filters
    setupSearchAndFilters();
});

// ==================== DASHBOARD INITIALIZATION ====================
function initializeAdminDashboard(admin) {
    // Display admin info
    document.getElementById('adminEmail').textContent = admin.email;
    document.getElementById('adminName').textContent = admin.name || 'Admin';
    
    // Update welcome message
    updateWelcomeMessage(admin.name);
    
    // Update admin avatar
    updateAdminAvatar(admin);
    
    // Set last login info
    updateLastLoginInfo();
    
    // Log admin login
    logAdminActivity('login', 'Admin logged into dashboard');
}

function updateWelcomeMessage(adminName) {
    const hour = new Date().getHours();
    let greeting = '';
    
    if (hour < 12) greeting = 'Good Morning';
    else if (hour < 17) greeting = 'Good Afternoon';
    else greeting = 'Good Evening';
    
    const welcomeElement = document.getElementById('welcomeMessage');
    if (welcomeElement) {
        welcomeElement.textContent = `${greeting}, ${adminName || 'Admin'}!`;
    }
}

function updateAdminAvatar(admin) {
    const avatarElement = document.getElementById('adminAvatar');
    if (avatarElement) {
        const initials = (admin.name || 'Admin').split(' ').map(n => n[0]).join('').toUpperCase();
        avatarElement.textContent = initials;
    }
}

function updateLastLoginInfo() {
    const lastLogin = localStorage.getItem('admin_last_login');
    const lastLoginElement = document.getElementById('lastLoginInfo');
    
    if (lastLoginElement) {
        if (lastLogin) {
            const date = new Date(parseInt(lastLogin));
            lastLoginElement.textContent = `Last login: ${date.toLocaleString()}`;
        } else {
            lastLoginElement.textContent = 'First time logging in as Admin';
        }
    }
    
    // Update current login time
    localStorage.setItem('admin_last_login', Date.now().toString());
}

// ==================== TAB SWITCHING ====================
function setupTabSwitching() {
    const tabs = document.querySelectorAll('.sidebar-nav a');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', (e) => {
            e.preventDefault();
            const tabId = tab.getAttribute('data-tab');
            
            // Update active tab with animation
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            
            // Update active content with fade animation
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(content => {
                content.style.opacity = '0';
                content.classList.remove('active');
            });
            
            const activeContent = document.getElementById(`${tabId}Tab`);
            activeContent.classList.add('active');
            setTimeout(() => {
                activeContent.style.opacity = '1';
            }, 50);
            
            // Load tab-specific data
            if (tabId === 'analytics') {
                renderAdminChart();
                loadStatistics();
            } else if (tabId === 'settings') {
                loadSettings();
            } else if (tabId === 'activity') {
                loadAdminActivity();
            }
            
            // Log tab view
            logAdminActivity('view', `Viewed ${tabId} tab`);
        });
    });
}

// ==================== LOGOUT FUNCTIONALITY ====================
function setupLogout() {
    const logoutBtn = document.getElementById('adminLogoutBtn');
    if (logoutBtn) {
        // Remove any existing event listeners
        const newLogoutBtn = logoutBtn.cloneNode(true);
        logoutBtn.parentNode.replaceChild(newLogoutBtn, logoutBtn);
        
        newLogoutBtn.addEventListener('click', handleAdminLogout);
    }
}

function handleAdminLogout() {
    // Show confirmation dialog
    showLogoutConfirmation();
}

function showLogoutConfirmation() {
    // Create modal for logout confirmation
    const modal = document.createElement('div');
    modal.className = 'logout-modal';
    modal.innerHTML = `
        <div class="logout-modal-content">
            <div class="logout-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <h3>Confirm Logout</h3>
            <p>Are you sure you want to logout from Admin Dashboard?</p>
            <div class="logout-buttons">
                <button class="btn-cancel" onclick="closeLogoutModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button class="btn-confirm-logout" onclick="performLogout()">
                    <i class="fas fa-sign-out-alt"></i> Yes, Logout
                </button>
            </div>
        </div>
    `;
    
    // Add styles for modal
    const style = document.createElement('style');
    style.textContent = `
        .logout-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            animation: fadeIn 0.3s ease;
        }
        
        .logout-modal-content {
            background: white;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            max-width: 400px;
            width: 90%;
            animation: slideUp 0.3s ease;
        }
        
        .logout-icon {
            font-size: 60px;
            color: #e74c3c;
            margin-bottom: 20px;
        }
        
        .logout-modal-content h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: #1a2a3a;
        }
        
        .logout-modal-content p {
            color: #666;
            margin-bottom: 25px;
        }
        
        .logout-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        
        .btn-cancel, .btn-confirm-logout {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-cancel {
            background: #ecf0f1;
            color: #2c3e50;
        }
        
        .btn-cancel:hover {
            background: #bdc3c7;
        }
        
        .btn-confirm-logout {
            background: #e74c3c;
            color: white;
        }
        
        .btn-confirm-logout:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
    document.body.appendChild(modal);
    
    // Store modal reference globally
    window.logoutModal = modal;
}

function closeLogoutModal() {
    if (window.logoutModal) {
        window.logoutModal.remove();
        window.logoutModal = null;
    }
}

function performLogout() {
    // Log logout activity
    logAdminActivity('logout', 'Admin logged out');
    
    // Clear all admin-related storage
    localStorage.removeItem(STORAGE_KEYS.CURRENT_USER);
    localStorage.removeItem('admin_last_login');
    localStorage.removeItem('session_expiry');
    
    // Clear any admin-specific session data
    sessionStorage.clear();
    
    // Show logout success message
    showLogoutSuccess();
    
    // Redirect to home page after short delay
    setTimeout(() => {
        window.location.href = 'index.html';
    }, 1500);
}

function showLogoutSuccess() {
    const successDiv = document.createElement('div');
    successDiv.className = 'logout-success';
    successDiv.innerHTML = `
        <i class="fas fa-check-circle"></i>
        <span>Logged out successfully! Redirecting to home page...</span>
    `;
    
    const style = document.createElement('style');
    style.textContent = `
        .logout-success {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #27ae60;
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 10001;
            animation: slideInRight 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
    document.body.appendChild(successDiv);
    
    setTimeout(() => {
        successDiv.remove();
    }, 1500);
}

// ==================== REPORTS MANAGEMENT ====================
function loadAllReports(page = 1, filter = 'all', searchTerm = '') {
    let allIssues = getData(STORAGE_KEYS.ISSUES);
    
    // Apply filters
    if (filter !== 'all') {
        allIssues = allIssues.filter(issue => issue.status === filter);
    }
    
    // Apply search
    if (searchTerm) {
        allIssues = allIssues.filter(issue => 
            issue.location.toLowerCase().includes(searchTerm.toLowerCase()) ||
            issue.description.toLowerCase().includes(searchTerm.toLowerCase()) ||
            (issue.userName && issue.userName.toLowerCase().includes(searchTerm.toLowerCase())) ||
            issue.id.toLowerCase().includes(searchTerm.toLowerCase())
        );
    }
    
    // Sort by date (newest first)
    allIssues.sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
    
    // Pagination
    const itemsPerPage = 10;
    const totalPages = Math.ceil(allIssues.length / itemsPerPage);
    const startIndex = (page - 1) * itemsPerPage;
    const paginatedIssues = allIssues.slice(startIndex, startIndex + itemsPerPage);
    
    const reportsList = document.getElementById('allReportsList');
    
    if (allIssues.length === 0) {
        reportsList.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>No Reports Found</h3>
                <p>There are no power issue reports in the system.</p>
            </div>
        `;
        return;
    }
    
    reportsList.innerHTML = paginatedIssues.map(issue => `
        <div class="report-item" data-id="${issue.id}">
            <div class="report-header">
                <div>
                    <h4>
                        <i class="fas ${getIssueIcon(issue.type)}"></i>
                        ${issue.typeLabel || issue.type}
                    </h4>
                    <span class="report-id">ID: ${issue.id}</span>
                </div>
                <span class="status-badge status-${issue.status}">
                    <i class="fas ${getStatusIcon(issue.status)}"></i>
                    ${getStatusText(issue.status)}
                </span>
            </div>
            
            <div class="report-details">
                <p><i class="fas fa-user"></i> <strong>Reported by:</strong> ${issue.userName || 'Anonymous'}</p>
                <p><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> ${issue.location}</p>
                <p><i class="fas fa-align-left"></i> <strong>Description:</strong> ${issue.description.substring(0, 150)}${issue.description.length > 150 ? '...' : ''}</p>
                <p><i class="fas fa-phone"></i> <strong>Contact:</strong> ${issue.contact || 'Not provided'}</p>
                <div class="report-meta">
                    <span><i class="fas fa-calendar"></i> Reported: ${new Date(issue.createdAt).toLocaleString()}</span>
                    ${issue.resolvedAt ? `<span><i class="fas fa-check-circle"></i> Resolved: ${new Date(issue.resolvedAt).toLocaleString()}</span>` : ''}
                </div>
            </div>
            
            <div class="admin-actions">
                ${issue.status === 'pending' ? 
                    `<button class="resolve-btn" data-id="${issue.id}">
                        <i class="fas fa-check"></i> Mark Resolved
                    </button>` : 
                    `<button class="resolve-btn resolved" disabled>
                        <i class="fas fa-check-circle"></i> Resolved
                    </button>`
                }
                <button class="view-btn" data-id="${issue.id}" onclick="viewReportDetails('${issue.id}')">
                    <i class="fas fa-eye"></i> View Details
                </button>
                <button class="delete-btn" data-id="${issue.id}">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </div>
    `).join('');
    
    // Add event listeners for action buttons
    document.querySelectorAll('.resolve-btn').forEach(btn => {
        if (!btn.disabled) {
            btn.addEventListener('click', (e) => {
                const id = btn.getAttribute('data-id');
                resolveIssue(id);
            });
        }
    });
    
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const id = btn.getAttribute('data-id');
            confirmDeleteReport(id);
        });
    });
    
    // Add pagination controls
    if (totalPages > 1) {
        addAdminPagination(page, totalPages, 'reports', filter, searchTerm);
    }
}

function getIssueIcon(type) {
    const icons = {
        'power_outage': 'fa-bolt',
        'transformer_failure': 'fa-industry',
        'line_hazard': 'fa-exclamation-triangle',
        'voltage_fluctuation': 'fa-waveform',
        'streetlight': 'fa-lightbulb'
    };
    return icons[type] || 'fa-plug';
}

function getStatusIcon(status) {
    const icons = {
        'pending': 'fa-clock',
        'in_progress': 'fa-spinner fa-pulse',
        'resolved': 'fa-check-circle'
    };
    return icons[status] || 'fa-question';
}

function getStatusText(status) {
    const texts = {
        'pending': 'Pending',
        'in_progress': 'In Progress',
        'resolved': 'Resolved'
    };
    return texts[status] || status;
}

function addAdminPagination(currentPage, totalPages, type, filter, searchTerm) {
    const container = document.getElementById(`${type}Pagination`);
    if (!container) return;
    
    let paginationHTML = '<div class="pagination">';
    
    if (currentPage > 1) {
        paginationHTML += `<button onclick="loadAllReports(${currentPage - 1}, '${filter}', '${searchTerm}')" class="page-btn">
            <i class="fas fa-chevron-left"></i> Previous
        </button>`;
    }
    
    for (let i = 1; i <= Math.min(totalPages, 7); i++) {
        if (i === currentPage) {
            paginationHTML += `<button class="page-btn active">${i}</button>`;
        } else if (Math.abs(i - currentPage) <= 2 || i === 1 || i === totalPages) {
            paginationHTML += `<button onclick="loadAllReports(${i}, '${filter}', '${searchTerm}')" class="page-btn">${i}</button>`;
        } else if (i === currentPage - 3 || i === currentPage + 3) {
            paginationHTML += `<span class="page-dots">...</span>`;
        }
    }
    
    if (currentPage < totalPages) {
        paginationHTML += `<button onclick="loadAllReports(${currentPage + 1}, '${filter}', '${searchTerm}')" class="page-btn">
            Next <i class="fas fa-chevron-right"></i>
        </button>`;
    }
    
    paginationHTML += '</div>';
    container.innerHTML = paginationHTML;
}

function resolveIssue(id) {
    const issues = getData(STORAGE_KEYS.ISSUES);
    const issue = issues.find(i => i.id === id);
    
    if (issue) {
        issue.status = 'resolved';
        issue.resolvedAt = new Date().toISOString();
        issue.resolutionNotes = 'Resolved by admin';
        saveData(STORAGE_KEYS.ISSUES, issues);
        loadAllReports();
        updateAdminStats();
        showNotification('Issue marked as resolved!', 'success');
        logAdminActivity('resolve', `Resolved issue ${id}`);
    }
}

function confirmDeleteReport(id) {
    const modal = document.createElement('div');
    modal.className = 'confirm-modal';
    modal.innerHTML = `
        <div class="confirm-modal-content">
            <div class="confirm-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3>Delete Report</h3>
            <p>Are you sure you want to delete this report? This action cannot be undone.</p>
            <div class="confirm-buttons">
                <button class="btn-no" onclick="this.closest('.confirm-modal').remove()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button class="btn-yes" onclick="deleteReport('${id}')">
                    <i class="fas fa-trash"></i> Yes, Delete
                </button>
            </div>
        </div>
    `;
    
    const style = document.createElement('style');
    style.textContent = `
        .confirm-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
        }
        .confirm-modal-content {
            background: white;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            max-width: 400px;
        }
        .confirm-icon {
            font-size: 50px;
            color: #e74c3c;
            margin-bottom: 15px;
        }
        .confirm-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }
        .btn-no, .btn-yes {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }
        .btn-no {
            background: #ecf0f1;
            color: #2c3e50;
        }
        .btn-yes {
            background: #e74c3c;
            color: white;
        }
    `;
    document.head.appendChild(style);
    document.body.appendChild(modal);
}

function deleteReport(id) {
    const issues = getData(STORAGE_KEYS.ISSUES);
    const filtered = issues.filter(i => i.id !== id);
    saveData(STORAGE_KEYS.ISSUES, filtered);
    loadAllReports();
    updateAdminStats();
    showNotification('Report deleted successfully', 'success');
    logAdminActivity('delete', `Deleted report ${id}`);
    
    // Close modal
    const modal = document.querySelector('.confirm-modal');
    if (modal) modal.remove();
}

function viewReportDetails(reportId) {
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    const report = allIssues.find(i => i.id === reportId);
    
    if (!report) return;
    
    const modal = document.createElement('div');
    modal.className = 'details-modal';
    modal.innerHTML = `
        <div class="details-modal-content">
            <div class="details-header">
                <h3><i class="fas fa-file-alt"></i> Report Details: ${report.id}</h3>
                <button onclick="this.closest('.details-modal').remove()">&times;</button>
            </div>
            <div class="details-body">
                <div class="detail-row"><strong>Issue Type:</strong> ${report.typeLabel || report.type}</div>
                <div class="detail-row"><strong>Location:</strong> ${report.location}</div>
                <div class="detail-row"><strong>Description:</strong> ${report.description}</div>
                <div class="detail-row"><strong>Reported by:</strong> ${report.userName || 'Anonymous'}</div>
                <div class="detail-row"><strong>Contact:</strong> ${report.contact || 'Not provided'}</div>
                <div class="detail-row"><strong>Status:</strong> ${getStatusText(report.status)}</div>
                <div class="detail-row"><strong>Reported on:</strong> ${new Date(report.createdAt).toLocaleString()}</div>
                ${report.resolvedAt ? `<div class="detail-row"><strong>Resolved on:</strong> ${new Date(report.resolvedAt).toLocaleString()}</div>` : ''}
                ${report.resolutionNotes ? `<div class="detail-row"><strong>Resolution Notes:</strong> ${report.resolutionNotes}</div>` : ''}
            </div>
        </div>
    `;
    
    const style = document.createElement('style');
    style.textContent = `
        .details-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
        }
        .details-modal-content {
            background: white;
            border-radius: 20px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        .details-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        .details-header button {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #999;
        }
        .details-body {
            padding: 20px;
        }
        .detail-row {
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
    `;
    document.head.appendChild(style);
    document.body.appendChild(modal);
}

// ==================== IDEAS MANAGEMENT ====================
function loadAllIdeas() {
    const allIdeas = getData(STORAGE_KEYS.IDEAS);
    const ideasList = document.getElementById('allIdeasList');
    
    if (allIdeas.length === 0) {
        ideasList.innerHTML = '<div class="empty-state">No ideas submitted yet</div>';
        return;
    }
    
    // Sort by votes (highest first)
    allIdeas.sort((a, b) => b.votes - a.votes);
    
    ideasList.innerHTML = allIdeas.map(idea => `
        <div class="idea-item">
            <div class="idea-header">
                <h4><i class="fas fa-lightbulb"></i> ${idea.title}</h4>
                <span class="idea-category">${idea.category}</span>
            </div>
            <p class="idea-description">${idea.description}</p>
            <div class="idea-meta">
                <span><i class="fas fa-user"></i> ${idea.userName}</span>
                <span><i class="fas fa-thumbs-up"></i> ${idea.votes} votes</span>
                <span><i class="fas fa-calendar"></i> ${new Date(idea.createdAt).toLocaleDateString()}</span>
            </div>
            <div class="admin-actions">
                <button class="approve-idea-btn" data-id="${idea.id}" ${idea.status === 'approved' ? 'disabled' : ''}>
                    <i class="fas fa-check"></i> ${idea.status === 'approved' ? 'Approved' : 'Approve'}
                </button>
                <button class="delete-idea-btn" data-id="${idea.id}">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </div>
    `).join('');
    
    document.querySelectorAll('.approve-idea-btn').forEach(btn => {
        if (!btn.disabled) {
            btn.addEventListener('click', (e) => {
                const id = btn.getAttribute('data-id');
                approveIdea(id);
            });
        }
    });
    
    document.querySelectorAll('.delete-idea-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const id = btn.getAttribute('data-id');
            if (confirm('Delete this idea?')) {
                deleteIdea(id);
            }
        });
    });
}

function approveIdea(id) {
    const ideas = getData(STORAGE_KEYS.IDEAS);
    const idea = ideas.find(i => i.id === id);
    
    if (idea) {
        idea.status = 'approved';
        idea.approvedAt = new Date().toISOString();
        saveData(STORAGE_KEYS.IDEAS, ideas);
        loadAllIdeas();
        showNotification('Idea approved successfully!', 'success');
        logAdminActivity('approve', `Approved idea ${idea.title}`);
    }
}

function deleteIdea(id) {
    const ideas = getData(STORAGE_KEYS.IDEAS);
    const filtered = ideas.filter(i => i.id !== id);
    saveData(STORAGE_KEYS.IDEAS, filtered);
    loadAllIdeas();
    showNotification('Idea deleted successfully', 'success');
    logAdminActivity('delete', `Deleted idea ${id}`);
}

// ==================== USERS MANAGEMENT ====================
function loadAllUsers() {
    const users = getData(STORAGE_KEYS.USERS);
    const usersList = document.getElementById('usersList');
    
    if (users.length === 0) {
        usersList.innerHTML = '<div class="empty-state">No users found</div>';
        return;
    }
    
    usersList.innerHTML = users.map(user => `
        <div class="user-item">
            <div class="user-avatar">
                <i class="fas ${user.role === 'admin' ? 'fa-user-shield' : 'fa-user-circle'}"></i>
            </div>
            <div class="user-info">
                <h4>${user.name}</h4>
                <p><i class="fas fa-envelope"></i> ${user.email}</p>
                <p><i class="fas fa-tag"></i> Role: ${user.role}</p>
                ${user.village ? `<p><i class="fas fa-map-marker-alt"></i> Village: ${user.village}</p>` : ''}
                <p><small>Joined: ${new Date(user.createdAt).toLocaleDateString()}</small></p>
            </div>
            <div class="user-actions">
                ${user.role !== 'admin' ? `
                    <button class="btn-make-admin" data-id="${user.id}">
                        <i class="fas fa-user-shield"></i> Make Admin
                    </button>
                ` : ''}
            </div>
        </div>
    `).join('');
}

// ==================== STATISTICS ====================
function updateAdminStats() {
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    const total = allIssues.length;
    const pending = allIssues.filter(i => i.status === 'pending').length;
    const inProgress = allIssues.filter(i => i.status === 'in_progress').length;
    const resolved = allIssues.filter(i => i.status === 'resolved').length;
    
    // Animate numbers
    animateNumber('totalIssues', total);
    animateNumber('pendingIssues', pending);
    animateNumber('inProgressIssues', inProgress);
    animateNumber('resolvedIssues', resolved);
    
    // Calculate resolution rate
    const resolutionRate = total > 0 ? ((resolved / total) * 100).toFixed(1) : 0;
    document.getElementById('resolutionRate').textContent = `${resolutionRate}%`;
    
    // Update progress bar
    const progressBar = document.getElementById('resolutionProgress');
    if (progressBar) {
        progressBar.style.width = `${resolutionRate}%`;
    }
}

function animateNumber(elementId, targetValue) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const startValue = parseInt(element.textContent) || 0;
    const duration = 500;
    const stepTime = 20;
    const steps = duration / stepTime;
    const increment = (targetValue - startValue) / steps;
    let currentStep = 0;
    
    const timer = setInterval(() => {
        currentStep++;
        const newValue = Math.round(startValue + (increment * currentStep));
        if (currentStep >= steps) {
            element.textContent = targetValue;
            clearInterval(timer);
        } else {
            element.textContent = newValue;
        }
    }, stepTime);
}

// ==================== CHARTS & ANALYTICS ====================
function renderAdminChart() {
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    const last30Days = [];
    const counts = [];
    
    for (let i = 29; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        last30Days.push(date.toLocaleDateString());
        
        const count = allIssues.filter(issue => {
            const issueDate = new Date(issue.createdAt);
            return issueDate.toLocaleDateString() === date.toLocaleDateString();
        }).length;
        counts.push(count);
    }
    
    const ctx = document.getElementById('issuesChart').getContext('2d');
    
    // Destroy existing chart if any
    if (window.adminChart) {
        window.adminChart.destroy();
    }
    
    window.adminChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: last30Days,
            datasets: [{
                label: 'Issues Reported',
                data: counts,
                backgroundColor: '#f39c12',
                borderRadius: 8,
                barPercentage: 0.7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { position: 'top' },
                title: { display: true, text: 'Issue Reports Trend (Last 30 Days)', font: { size: 14 } },
                tooltip: { callbacks: { label: (ctx) => `${ctx.raw} issues reported` } }
            },
            scales: {
                y: { 
                    beginAtZero: true, 
                    title: { display: true, text: 'Number of Issues', font: { weight: 'bold' } },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                x: { 
                    title: { display: true, text: 'Date', font: { weight: 'bold' } },
                    ticks: { maxRotation: 45, minRotation: 45 }
                }
            }
        }
    });
}

function loadStatistics() {
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    
    // Issue type distribution
    const typeCounts = {};
    allIssues.forEach(issue => {
        const type = issue.typeLabel || issue.type;
        typeCounts[type] = (typeCounts[type] || 0) + 1;
    });
    
    const pieCtx = document.getElementById('typeDistributionChart')?.getContext('2d');
    if (pieCtx && Object.keys(typeCounts).length > 0) {
        if (window.typeChart) window.typeChart.destroy();
        
        window.typeChart = new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: Object.keys(typeCounts),
                datasets: [{
                    data: Object.values(typeCounts),
                    backgroundColor: ['#f39c12', '#e74c3c', '#3498db', '#27ae60', '#9b59b6', '#1abc9c'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' },
                    title: { display: true, text: 'Issue Type Distribution' }
                }
            }
        });
    }
}

// ==================== ADMIN ACTIVITY LOGGING ====================
function logAdminActivity(action, details) {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    if (!currentUser) return;
    
    const activityLog = JSON.parse(localStorage.getItem(STORAGE_KEYS.ADMIN_ACTIVITY)) || [];
    activityLog.unshift({
        adminId: currentUser.id,
        adminName: currentUser.name,
        action: action,
        details: details,
        timestamp: new Date().toISOString()
    });
    
    // Keep only last 200 activities
    const trimmedLog = activityLog.slice(0, 200);
    localStorage.setItem(STORAGE_KEYS.ADMIN_ACTIVITY, JSON.stringify(trimmedLog));
}

function loadAdminActivity() {
    const activityLog = JSON.parse(localStorage.getItem(STORAGE_KEYS.ADMIN_ACTIVITY)) || [];
    const activityList = document.getElementById('adminActivityList');
    
    if (!activityList) return;
    
    if (activityLog.length === 0) {
        activityList.innerHTML = '<div class="empty-state">No recent activity</div>';
        return;
    }
    
    activityList.innerHTML = activityLog.slice(0, 20).map(activity => `
        <div class="activity-item">
            <div class="activity-icon">
                <i class="fas ${getActivityIcon(activity.action)}"></i>
            </div>
            <div class="activity-details">
                <p class="activity-message">
                    <strong>${activity.adminName}</strong> ${activity.details}
                </p>
                <span class="activity-time">${getTimeAgo(new Date(activity.timestamp))}</span>
            </div>
        </div>
    `).join('');
}

function getActivityIcon(action) {
    const icons = {
        'login': 'fa-sign-in-alt',
        'logout': 'fa-sign-out-alt',
        'resolve': 'fa-check-circle',
        'delete': 'fa-trash',
        'approve': 'fa-thumbs-up',
        'view': 'fa-eye'
    };
    return icons[action] || 'fa-clock';
}

function getTimeAgo(date) {
    const seconds = Math.floor((new Date() - date) / 1000);
    if (seconds < 60) return 'just now';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes} minute${minutes >