// Load navbar and footer components
async function loadComponent(componentName, targetId) {
    try {
        const response = await fetch(`components/${componentName}.html`);
        const html = await response.text();
        document.getElementById(targetId).innerHTML = html;
    } catch (error) {
        console.log(`Could not load ${componentName}`);
        // Fallback navbar if component not found
        if (componentName === 'navbar') {
            document.getElementById(targetId).innerHTML = getFallbackNavbar();
        }
        if (componentName === 'footer') {
            document.getElementById(targetId).innerHTML = getFallbackFooter();
        }
    }
}

function getFallbackNavbar() {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    const isLoggedIn = currentUser !== null;
    
    return `
        <nav class="navbar">
            <div class="nav-container">
                <div class="logo">PowerLink <span>Rural</span></div>
                <ul class="nav-links">
                    <li><a href="index.html" class="${window.location.pathname.includes('index') ? 'active' : ''}">Home</a></li>
                    <li><a href="solutions.html">Solutions</a></li>
                    <li><a href="about.html">About</a></li>
                    <li><a href="contact.html">Contact</a></li>
                    ${isLoggedIn ? 
                        `<li><a href="${currentUser.role === 'admin' ? 'dashboard-admin.html' : 'dashboard-user.html'}">Dashboard</a></li>
                         <li><a href="#" id="navLogoutBtn">Logout</a></li>` : 
                        `<li><a href="login.html" class="btn-login-nav">Login</a></li>`
                    }
                </ul>
            </div>
        </nav>
    `;
}

function getFallbackFooter() {
    return `
        <footer class="footer">
            <div class="container">
                <p>&copy; 2024 PowerLink Rural. Empowering rural communities with reliable electricity.</p>
                <p><i class="fas fa-phone"></i> Helpline: 1800-123-4567 | <i class="fas fa-envelope"></i> support@powerlinkrural.org</p>
            </div>
        </footer>
    `;
}

// Check authentication status
function checkAuth(requiredRole = null) {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    
    if (!currentUser) {
        window.location.href = 'login.html';
        return false;
    }
    
    if (requiredRole && currentUser.role !== requiredRole) {
        if (currentUser.role === 'admin') {
            window.location.href = 'dashboard-admin.html';
        } else {
            window.location.href = 'dashboard-user.html';
        }
        return false;
    }
    
    return true;
}

// Logout function
function logout() {
    localStorage.removeItem(STORAGE_KEYS.CURRENT_USER);
    window.location.href = 'index.html';
}

// Update navbar with logout functionality
function updateNavbarWithLogout() {
    const logoutBtn = document.getElementById('navLogoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', (e) => {
            e.preventDefault();
            logout();
        });
    }
}

// Load components on page load
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('navbar')) {
        // Try to load from components, fallback to inline
        fetch('components/navbar.html')
            .then(response => response.text())
            .then(html => {
                document.getElementById('navbar').innerHTML = html;
                updateNavbarWithLogout();
            })
            .catch(() => {
                document.getElementById('navbar').innerHTML = getFallbackNavbar();
                updateNavbarWithLogout();
            });
    }
    
    if (document.getElementById('footer')) {
        fetch('components/footer.html')
            .then(response => response.text())
            .then(html => document.getElementById('footer').innerHTML = html)
            .catch(() => document.getElementById('footer').innerHTML = getFallbackFooter());
    }
});

// Export for use in other files
window.storageAPI = { getData, saveData, addItem, updateItem, deleteItem, generateId };