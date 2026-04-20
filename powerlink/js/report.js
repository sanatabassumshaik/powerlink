document.addEventListener('DOMContentLoaded', () => {
    const reportForm = document.getElementById('reportForm');
    const successMsg = document.getElementById('successMsg');
    
    if (reportForm) {
        reportForm.addEventListener('submit', (e) => {
            e.preventDefault();
            
            const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
            
            if (!currentUser) {
                alert('Please login to submit a report');
                window.location.href = 'login.html';
                return;
            }
            
            const issueType = document.getElementById('issueType').value;
            const location = document.getElementById('location').value;
            const description = document.getElementById('description').value;
            const contact = document.getElementById('contact').value;
            
            const issueTypes = {
                'power_outage': 'Power Outage',
                'transformer_failure': 'Transformer Failure',
                'line_hazard': 'Line Hazard',
                'voltage_fluctuation': 'Voltage Fluctuation',
                'streetlight': 'Streetlight Not Working'
            };
            
            const newIssue = {
                id: generateId('ISS'),
                type: issueType,
                typeLabel: issueTypes[issueType],
                location: location,
                description: description,
                contact: contact,
                status: 'pending',
                userId: currentUser.id,
                userName: currentUser.name,
                createdAt: new Date().toISOString()
            };
            
            const issues = getData(STORAGE_KEYS.ISSUES);
            issues.push(newIssue);
            saveData(STORAGE_KEYS.ISSUES, issues);
            
            successMsg.textContent = 'Report submitted successfully! Our team will address it soon.';
            reportForm.reset();
            
            setTimeout(() => {
                if (confirm('Report submitted! Would you like to view your dashboard?')) {
                    window.location.href = 'dashboard-user.html';
                }
            }, 1000);
        });
    }
});