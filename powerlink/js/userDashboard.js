// User Dashboard JavaScript
// Handles all user-specific functionality including login, reports, ideas, and analytics

// Storage Keys (if not already defined in storage.js)
const STORAGE_KEYS = {
    ISSUES: 'powerlink_issues',
    IDEAS: 'powerlink_ideas',
    USERS: 'powerlink_users',
    CURRENT_USER: 'powerlink_current_user',
    USER_ACTIVITY: 'user_activity_log',
    USER_PREFERENCES: 'user_preferences'
};

// Initialize dashboard when page loads
document.addEventListener('DOMContentLoaded', () => {
    // Check authentication
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    
    if (!currentUser || currentUser.role !== 'user') {
        window.location.href = 'login.html';
        return;
    }
    
    // Initialize dashboard
    initializeDashboard(currentUser);
    
    // Setup event listeners
    setupEventListeners();
    
    // Load all data
    loadUserReports();
    loadUserIdeas();
    updateStats();
    loadUserActivity();
    checkNotifications();
    
    // Tab switching
    setupTabSwitching();
    
    // Logout handler
    document.getElementById('logoutBtn').addEventListener('click', handleLogout);
});

// Initialize dashboard with user info
function initializeDashboard(user) {
    // Display user information
    document.getElementById('userName').textContent = user.name || user.fullName || 'User';
    document.getElementById('userEmail').textContent = user.email;
    
    // Update welcome message based on time
    updateWelcomeMessage(user.name);
    
    // Load user avatar/initials
    updateUserAvatar(user);
    
    // Set last login info
    updateLastLoginInfo();
}

// Update welcome message based on time of day
function updateWelcomeMessage(userName) {
    const hour = new Date().getHours();
    let greeting = '';
    
    if (hour < 12) greeting = 'Good Morning';
    else if (hour < 17) greeting = 'Good Afternoon';
    else greeting = 'Good Evening';
    
    const welcomeElement = document.getElementById('welcomeMessage');
    if (welcomeElement) {
        welcomeElement.textContent = `${greeting}, ${userName.split(' ')[0]}!`;
    }
}

// Update user avatar with initials or image
function updateUserAvatar(user) {
    const avatarElement = document.getElementById('userAvatar');
    if (avatarElement) {
        const initials = user.name.split(' ').map(n => n[0]).join('').toUpperCase();
        avatarElement.textContent = initials;
        avatarElement.style.backgroundColor = getRandomColor(user.id);
    }
}

// Generate consistent color for user
function getRandomColor(userId) {
    const colors = ['#f39c12', '#e74c3c', '#27ae60', '#3498db', '#9b59b6'];
    const index = userId.length % colors.length;
    return colors[index];
}

// Update last login information
function updateLastLoginInfo() {
    const lastLogin = localStorage.getItem('last_login_time');
    const lastLoginElement = document.getElementById('lastLoginInfo');
    
    if (lastLoginElement) {
        if (lastLogin) {
            const date = new Date(parseInt(lastLogin));
            lastLoginElement.textContent = `Last login: ${date.toLocaleString()}`;
        } else {
            lastLoginElement.textContent = 'First time logging in! Welcome!';
        }
    }
    
    // Update current login time
    localStorage.setItem('last_login_time', Date.now().toString());
}

// Setup event listeners for interactive elements
function setupEventListeners() {
    // Search functionality
    const searchInput = document.getElementById('searchReports');
    if (searchInput) {
        searchInput.addEventListener('input', filterReports);
    }
    
    // Filter by status
    const statusFilter = document.getElementById('statusFilter');
    if (statusFilter) {
        statusFilter.addEventListener('change', filterReports);
    }
    
    // Refresh button
    const refreshBtn = document.getElementById('refreshData');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', refreshDashboard);
    }
    
    // Export data button
    const exportBtn = document.getElementById('exportData');
    if (exportBtn) {
        exportBtn.addEventListener('click', exportUserData);
    }
}

// Setup tab switching with animation
function setupTabSwitching() {
    const tabs = document.querySelectorAll('.sidebar-nav a');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', (e) => {
            e.preventDefault();
            const tabId = tab.getAttribute('data-tab');
            
            // Update active tab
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
            if (tabId === 'stats') {
                renderChart();
                loadStatistics();
            } else if (tabId === 'activity') {
                loadActivityLog();
            } else if (tabId === 'notifications') {
                loadNotifications();
            }
        });
    });
}

// Load user reports with filtering and pagination
function loadUserReports(page = 1, filter = 'all', searchTerm = '') {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    let userIssues = allIssues.filter(issue => issue.userId === currentUser.id);
    
    // Apply filters
    if (filter !== 'all') {
        userIssues = userIssues.filter(issue => issue.status === filter);
    }
    
    // Apply search
    if (searchTerm) {
        userIssues = userIssues.filter(issue => 
            issue.location.toLowerCase().includes(searchTerm.toLowerCase()) ||
            issue.description.toLowerCase().includes(searchTerm.toLowerCase()) ||
            (issue.typeLabel && issue.typeLabel.toLowerCase().includes(searchTerm.toLowerCase()))
        );
    }
    
    // Pagination
    const itemsPerPage = 5;
    const totalPages = Math.ceil(userIssues.length / itemsPerPage);
    const startIndex = (page - 1) * itemsPerPage;
    const paginatedIssues = userIssues.slice(startIndex, startIndex + itemsPerPage);
    
    const reportsList = document.getElementById('reportsList');
    
    if (userIssues.length === 0) {
        reportsList.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>No Reports Found</h3>
                <p>You haven't submitted any reports yet.</p>
                <a href="report.html" class="btn-primary">Report an Issue</a>
            </div>
        `;
        return;
    }
    
    // Generate reports HTML with enhanced styling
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
                <p><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> ${issue.location}</p>
                <p><i class="fas fa-align-left"></i> <strong>Description:</strong> ${issue.description.substring(0, 100)}${issue.description.length > 100 ? '...' : ''}</p>
                <div class="report-meta">
                    <span><i class="fas fa-calendar"></i> Reported: ${new Date(issue.createdAt).toLocaleDateString()}</span>
                    ${issue.resolvedAt ? `<span><i class="fas fa-check-circle"></i> Resolved: ${new Date(issue.resolvedAt).toLocaleDateString()}</span>` : ''}
                </div>
            </div>
            
            ${issue.status !== 'resolved' ? `
                <div class="report-actions">
                    <button class="btn-view" onclick="viewReportDetails('${issue.id}')">
                        <i class="fas fa-eye"></i> View Details
                    </button>
                    <button class="btn-track" onclick="trackReport('${issue.id}')">
                        <i class="fas fa-chart-line"></i> Track Progress
                    </button>
                </div>
            ` : `
                <div class="report-resolved">
                    <i class="fas fa-smile-wink"></i> Issue Resolved! Thank you for your patience.
                </div>
            `}
        </div>
    `).join('');
    
    // Add pagination controls
    if (totalPages > 1) {
        addPaginationControls(page, totalPages, 'reports');
    }
}

// Get icon for issue type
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

// Get status icon
function getStatusIcon(status) {
    const icons = {
        'pending': 'fa-clock',
        'in_progress': 'fa-spinner fa-pulse',
        'resolved': 'fa-check-circle'
    };
    return icons[status] || 'fa-question';
}

// Get status text
function getStatusText(status) {
    const texts = {
        'pending': 'Pending Review',
        'in_progress': 'In Progress',
        'resolved': 'Resolved'
    };
    return texts[status] || status;
}

// Filter reports based on search and status
function filterReports() {
    const searchTerm = document.getElementById('searchReports')?.value || '';
    const statusFilter = document.getElementById('statusFilter')?.value || 'all';
    loadUserReports(1, statusFilter, searchTerm);
}

// Add pagination controls
function addPaginationControls(currentPage, totalPages, type) {
    const container = document.getElementById(`${type}Pagination`);
    if (!container) return;
    
    let paginationHTML = '<div class="pagination">';
    
    // Previous button
    if (currentPage > 1) {
        paginationHTML += `<button onclick="loadUserReports(${currentPage - 1})" class="page-btn"><i class="fas fa-chevron-left"></i> Previous</button>`;
    }
    
    // Page numbers
    for (let i = 1; i <= totalPages; i++) {
        if (i === currentPage) {
            paginationHTML += `<button class="page-btn active">${i}</button>`;
        } else if (Math.abs(i - currentPage) <= 2) {
            paginationHTML += `<button onclick="loadUserReports(${i})" class="page-btn">${i}</button>`;
        }
    }
    
    // Next button
    if (currentPage < totalPages) {
        paginationHTML += `<button onclick="loadUserReports(${currentPage + 1})" class="page-btn">Next <i class="fas fa-chevron-right"></i></button>`;
    }
    
    paginationHTML += '</div>';
    container.innerHTML = paginationHTML;
}

// Load user submitted ideas
function loadUserIdeas() {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    const allIdeas = getData(STORAGE_KEYS.IDEAS);
    const userIdeas = allIdeas.filter(idea => idea.userId === currentUser.id);
    
    const ideasList = document.getElementById('userIdeasList');
    
    if (userIdeas.length === 0) {
        ideasList.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-lightbulb"></i>
                <h3>No Ideas Shared Yet</h3>
                <p>Have an idea to improve power supply in your area?</p>
                <a href="ideas.html" class="btn-primary">Share Your Idea</a>
            </div>
        `;
        return;
    }
    
    ideasList.innerHTML = userIdeas.map(idea => `
        <div class="idea-item">
            <div class="idea-header">
                <h4><i class="fas fa-lightbulb"></i> ${idea.title}</h4>
                <span class="idea-category">${idea.category}</span>
            </div>
            <p class="idea-description">${idea.description}</p>
            <div class="idea-footer">
                <div class="idea-stats">
                    <span><i class="fas fa-thumbs-up"></i> ${idea.votes} votes</span>
                    <span><i class="fas fa-calendar"></i> ${new Date(idea.createdAt).toLocaleDateString()}</span>
                </div>
                <div class="idea-status ${idea.status || 'pending'}">
                    <i class="fas ${idea.status === 'approved' ? 'fa-check-circle' : 'fa-clock'}"></i>
                    ${idea.status === 'approved' ? 'Approved' : 'Under Review'}
                </div>
            </div>
        </div>
    `).join('');
}

// Update statistics cards
function updateStats() {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    const userIssues = allIssues.filter(issue => issue.userId === currentUser.id);
    
    const total = userIssues.length;
    const resolved = userIssues.filter(i => i.status === 'resolved').length;
    const pending = userIssues.filter(i => i.status === 'pending').length;
    const inProgress = userIssues.filter(i => i.status === 'in_progress').length;
    
    // Update stats with animation
    animateNumber('totalReports', total);
    animateNumber('resolvedCount', resolved);
    animateNumber('pendingCount', pending);
    document.getElementById('inProgressCount').textContent = inProgress;
    
    // Calculate resolution rate
    const resolutionRate = total > 0 ? ((resolved / total) * 100).toFixed(1) : 0;
    document.getElementById('resolutionRate').textContent = `${resolutionRate}%`;
    
    // Update progress bar
    const progressBar = document.getElementById('resolutionProgress');
    if (progressBar) {
        progressBar.style.width = `${resolutionRate}%`;
    }
}

// Animate number counting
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

// Render activity chart
function renderChart() {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    const userIssues = allIssues.filter(issue => issue.userId === currentUser.id);
    
    // Get last 7 days data
    const last7Days = [];
    const reportCounts = [];
    const resolvedCounts = [];
    
    for (let i = 6; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        const dateStr = date.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
        last7Days.push(dateStr);
        
        const reportsOnDay = userIssues.filter(issue => {
            const issueDate = new Date(issue.createdAt);
            return issueDate.toLocaleDateString() === date.toLocaleDateString();
        }).length;
        reportCounts.push(reportsOnDay);
        
        const resolvedOnDay = userIssues.filter(issue => {
            if (!issue.resolvedAt) return false;
            const resolvedDate = new Date(issue.resolvedAt);
            return resolvedDate.toLocaleDateString() === date.toLocaleDateString();
        }).length;
        resolvedCounts.push(resolvedOnDay);
    }
    
    const ctx = document.getElementById('activityChart').getContext('2d');
    
    // Destroy existing chart if any
    if (window.activityChart) {
        window.activityChart.destroy();
    }
    
    window.activityChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: last7Days,
            datasets: [
                {
                    label: 'Reports Submitted',
                    data: reportCounts,
                    borderColor: '#f39c12',
                    backgroundColor: 'rgba(243, 156, 18, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#f39c12',
                    pointBorderColor: 'white',
                    pointRadius: 5,
                    pointHoverRadius: 7
                },
                {
                    label: 'Issues Resolved',
                    data: resolvedCounts,
                    borderColor: '#27ae60',
                    backgroundColor: 'rgba(39, 174, 96, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#27ae60',
                    pointBorderColor: 'white',
                    pointRadius: 5,
                    pointHoverRadius: 7
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        font: { size: 12, weight: 'bold' },
                        usePointStyle: true
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: 'white',
                    bodyColor: '#ddd'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Reports',
                        font: { weight: 'bold' }
                    },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Date',
                        font: { weight: 'bold' }
                    },
                    grid: { display: false }
                }
            },
            interaction: {
                mode: 'nearest',
                axis: 'x',
                intersect: false
            }
        }
    });
}

// Load statistics data
function loadStatistics() {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    const userIssues = allIssues.filter(issue => issue.userId === currentUser.id);
    
    // Calculate average resolution time
    const resolvedIssues = userIssues.filter(i => i.resolvedAt);
    const totalResolutionTime = resolvedIssues.reduce((sum, issue) => {
        const created = new Date(issue.createdAt);
        const resolved = new Date(issue.resolvedAt);
        const days = Math.ceil((resolved - created) / (1000 * 60 * 60 * 24));
        return sum + days;
    }, 0);
    
    const avgResolutionDays = resolvedIssues.length > 0 ? (totalResolutionTime / resolvedIssues.length).toFixed(1) : 0;
    document.getElementById('avgResolutionTime').textContent = `${avgResolutionDays} days`;
    
    // Issue type distribution
    const typeCounts = {};
    userIssues.forEach(issue => {
        const type = issue.typeLabel || issue.type;
        typeCounts[type] = (typeCounts[type] || 0) + 1;
    });
    
    // Create pie chart for issue distribution
    const pieCtx = document.getElementById('typeDistributionChart')?.getContext('2d');
    if (pieCtx && Object.keys(typeCounts).length > 0) {
        if (window.typeChart) window.typeChart.destroy();
        
        window.typeChart = new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: Object.keys(typeCounts),
                datasets: [{
                    data: Object.values(typeCounts),
                    backgroundColor: ['#f39c12', '#e74c3c', '#3498db', '#27ae60', '#9b59b6'],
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

// Load user activity log
function loadActivityLog() {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    const activityLog = JSON.parse(localStorage.getItem(STORAGE_KEYS.USER_ACTIVITY)) || [];
    const userActivity = activityLog.filter(log => log.userId === currentUser.id).slice(-10);
    
    const activityList = document.getElementById('activityList');
    
    if (userActivity.length === 0) {
        activityList.innerHTML = '<div class="empty-state"><p>No recent activity</p></div>';
        return;
    }
    
    activityList.innerHTML = userActivity.reverse().map(activity => `
        <div class="activity-item">
            <div class="activity-icon">
                <i class="fas ${getActivityIcon(activity.type)}"></i>
            </div>
            <div class="activity-details">
                <p class="activity-message">${activity.message}</p>
                <span class="activity-time">${new Date(activity.timestamp).toLocaleString()}</span>
            </div>
        </div>
    `).join('');
}

// Get activity icon
function getActivityIcon(type) {
    const icons = {
        'report': 'fa-file-alt',
        'idea': 'fa-lightbulb',
        'login': 'fa-sign-in-alt',
        'logout': 'fa-sign-out-alt',
        'vote': 'fa-thumbs-up'
    };
    return icons[type] || 'fa-clock';
}

// Load user activity
function loadUserActivity() {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    const activityLog = JSON.parse(localStorage.getItem(STORAGE_KEYS.USER_ACTIVITY)) || [];
    const userActivity = activityLog.filter(log => log.userId === currentUser.id);
    
    // Log current page view
    logActivity('page_view', 'Viewed dashboard');
}

// Log user activity
function logActivity(type, message) {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    if (!currentUser) return;
    
    const activityLog = JSON.parse(localStorage.getItem(STORAGE_KEYS.USER_ACTIVITY)) || [];
    activityLog.push({
        userId: currentUser.id,
        type: type,
        message: message,
        timestamp: new Date().toISOString()
    });
    
    // Keep only last 100 activities
    const trimmedLog = activityLog.slice(-100);
    localStorage.setItem(STORAGE_KEYS.USER_ACTIVITY, JSON.stringify(trimmedLog));
}

// Check for notifications
function checkNotifications() {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    const userIssues = allIssues.filter(issue => issue.userId === currentUser.id);
    
    // Check for status updates
    const updatedIssues = userIssues.filter(issue => {
        const lastChecked = localStorage.getItem(`last_checked_${issue.id}`);
        const issueUpdated = new Date(issue.updatedAt || issue.createdAt);
        return !lastChecked || issueUpdated > new Date(parseInt(lastChecked));
    });
    
    if (updatedIssues.length > 0) {
        showNotification(`You have ${updatedIssues.length} report update(s)`, 'info');
        updatedIssues.forEach(issue => {
            localStorage.setItem(`last_checked_${issue.id}`, Date.now().toString());
        });
    }
}

// Show notification
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-info-circle'}"></i>
        <span>${message}</span>
        <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
    `;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}

// View report details
function viewReportDetails(reportId) {
    const modal = document.getElementById('reportModal');
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    const report = allIssues.find(i => i.id === reportId);
    
    if (!report) return;
    
    const modalContent = document.getElementById('reportModalContent');
    modalContent.innerHTML = `
        <h3>Report Details: ${report.id}</h3>
        <div class="detail-row"><strong>Issue Type:</strong> ${report.typeLabel}</div>
        <div class="detail-row"><strong>Location:</strong> ${report.location}</div>
        <div class="detail-row"><strong>Description:</strong> ${report.description}</div>
        <div class="detail-row"><strong>Status:</strong> ${getStatusText(report.status)}</div>
        <div class="detail-row"><strong>Reported:</strong> ${new Date(report.createdAt).toLocaleString()}</div>
        ${report.resolvedAt ? `<div class="detail-row"><strong>Resolved:</strong> ${new Date(report.resolvedAt).toLocaleString()}</div>` : ''}
        ${report.resolutionNotes ? `<div class="detail-row"><strong>Resolution Notes:</strong> ${report.resolutionNotes}</div>` : ''}
    `;
    
    modal.style.display = 'flex';
}

// Track report progress
function trackReport(reportId) {
    // Scroll to tracking section or open tracking modal
    const trackTab = document.querySelector('.sidebar-nav a[data-tab="track"]');
    if (trackTab) {
        trackTab.click();
        document.getElementById('trackingId').value = reportId;
        trackReportStatus();
    }
}

// Track report status function
function trackReportStatus() {
    const trackingId = document.getElementById('trackingId')?.value;
    if (!trackingId) return;
    
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    const report = allIssues.find(i => i.id === trackingId);
    
    const resultDiv = document.getElementById('trackingResult');
    if (!report) {
        resultDiv.innerHTML = '<div class="error-message">Report not found</div>';
        return;
    }
    
    resultDiv.innerHTML = `
        <div class="tracking-card">
            <h4>${report.typeLabel}</h4>
            <div class="tracking-status">Status: ${getStatusText(report.status)}</div>
            <div class="tracking-timeline">
                ${report.statusHistory?.map(step => `
                    <div class="timeline-step ${step.status === report.status ? 'active' : 'completed'}">
                        <div class="step-icon"><i class="fas ${step.status === 'pending' ? 'fa-clock' : step.status === 'in_progress' ? 'fa-spinner' : 'fa-check'}"></i></div>
                        <div class="step-content">
                            <div class="step-title">${step.message}</div>
                            <div class="step-date">${new Date(step.date).toLocaleString()}</div>
                        </div>
                    </div>
                `).join('')}
            </div>
        </div>
    `;
}

// Refresh dashboard
function refreshDashboard() {
    showNotification('Refreshing dashboard...', 'info');
    setTimeout(() => {
        loadUserReports();
        loadUserIdeas();
        updateStats();
        if (document.querySelector('.sidebar-nav a[data-tab="stats"]').classList.contains('active')) {
            renderChart();
        }
        showNotification('Dashboard refreshed!', 'success');
    }, 500);
}

// Export user data
function exportUserData() {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    const allIssues = getData(STORAGE_KEYS.ISSUES);
    const allIdeas = getData(STORAGE_KEYS.IDEAS);
    
    const userData = {
        user: currentUser,
        reports: allIssues.filter(i => i.userId === currentUser.id),
        ideas: allIdeas.filter(i => i.userId === currentUser.id),
        exportDate: new Date().toISOString()
    };
    
    const dataStr = JSON.stringify(userData, null, 2);
    const dataBlob = new Blob([dataStr], { type: 'application/json' });
    const url = URL.createObjectURL(dataBlob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `powerlink_${currentUser.id}_data.json`;
    link.click();
    URL.revokeObjectURL(url);
    
    showNotification('Data exported successfully!', 'success');
    logActivity('export', 'Exported user data');
}

// Handle logout
function handleLogout() {
    logActivity('logout', 'User logged out');
    localStorage.removeItem(STORAGE_KEYS.CURRENT_USER);
    window.location.href = 'index.html';
}

// Load notifications
function loadNotifications() {
    const notifications = JSON.parse(localStorage.getItem('user_notifications')) || [];
    const notificationList = document.getElementById('notificationsList');
    
    if (notifications.length === 0) {
        notificationList.innerHTML = '<div class="empty-state"><p>No new notifications</p></div>';
        return;
    }
    
    notificationList.innerHTML = notifications.map(notif => `
        <div class="notification-item ${notif.read ? 'read' : 'unread'}">
            <div class="notification-icon"><i class="fas ${notif.icon || 'fa-bell'}"></i></div>
            <div class="notification-content">
                <p>${notif.message}</p>
                <small>${new Date(notif.timestamp).toLocaleString()}</small>
            </div>
        </div>
    `).join('');
}

// Helper function to get data from storage
function getData(key) {
    const data = localStorage.getItem(key);
    return data ? JSON.parse(data) : [];
}

// Make functions global for HTML onclick handlers
window.loadUserReports = loadUserReports;
window.viewReportDetails = viewReportDetails;
window.trackReport = trackReport;
window.trackReportStatus = trackReportStatus;
window.filterReports = filterReports;
window.exportUserData = exportUserData;
window.refreshDashboard = refreshDashboard;