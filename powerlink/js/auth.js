// Login functionality
document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    const tabBtns = document.querySelectorAll('.tab-btn');
    let selectedRole = 'user';
    
    // Tab switching
    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            tabBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            selectedRole = btn.getAttribute('data-role');
            
            // Update demo credentials
            const demoDiv = document.getElementById('demoCreds');
            if (selectedRole === 'admin') {
                demoDiv.innerHTML = '<p><strong>Demo Admin:</strong> admin@powerlink.com / admin123</p>';
            } else {
                demoDiv.innerHTML = '<p><strong>Demo User:</strong> user@powerlink.com / user123</p><p><strong>Demo Admin:</strong> admin@powerlink.com / admin123</p>';
            }
        });
    });
    
    // Handle login
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const errorMsg = document.getElementById('errorMsg');
            
            const users = getData(STORAGE_KEYS.USERS);
            const user = users.find(u => u.email === email && u.password === password);
            
            if (!user) {
                errorMsg.textContent = 'Invalid email or password';
                return;
            }
            
            if (user.role !== selectedRole) {
                errorMsg.textContent = `This account is not registered as a ${selectedRole}`;
                return;
            }
            
            // Store current user
            localStorage.setItem(STORAGE_KEYS.CURRENT_USER, JSON.stringify({
                id: user.id,
                name: user.name,
                email: user.email,
                role: user.role
            }));
            
            // Redirect based on role
            if (user.role === 'admin') {
                window.location.href = 'dashboard-admin.html';
            } else {
                window.location.href = 'dashboard-user.html';
            }
        });
    }
    
    // Auto-redirect if already logged in
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    if (currentUser && (window.location.pathname.includes('login.html') || window.location.pathname === '/login.html')) {
        if (currentUser.role === 'admin') {
            window.location.href = 'dashboard-admin.html';
        } else {
            window.location.href = 'dashboard-user.html';
        }
    }
});