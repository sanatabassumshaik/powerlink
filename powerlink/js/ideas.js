document.addEventListener('DOMContentLoaded', () => {
    const ideaForm = document.getElementById('ideaForm');
    const ideaSuccess = document.getElementById('ideaSuccess');
    
    loadRecentIdeas();
    
    if (ideaForm) {
        ideaForm.addEventListener('submit', (e) => {
            e.preventDefault();
            
            const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
            
            if (!currentUser) {
                alert('Please login to submit an idea');
                window.location.href = 'login.html';
                return;
            }
            
            const title = document.getElementById('ideaTitle').value;
            const description = document.getElementById('ideaDesc').value;
            const category = document.getElementById('ideaCategory').value;
            
            const newIdea = {
                id: generateId('IDE'),
                title: title,
                description: description,
                category: category,
                votes: 0,
                userId: currentUser.id,
                userName: currentUser.name,
                createdAt: new Date().toISOString()
            };
            
            const ideas = getData(STORAGE_KEYS.IDEAS);
            ideas.push(newIdea);
            saveData(STORAGE_KEYS.IDEAS, ideas);
            
            ideaSuccess.textContent = 'Idea submitted successfully! Your idea is now open for voting.';
            ideaForm.reset();
            loadRecentIdeas();
            
            setTimeout(() => {
                ideaSuccess.style.display = 'none';
            }, 3000);
        });
    }
});

function loadRecentIdeas() {
    const ideasList = document.getElementById('recentIdeasList');
    if (!ideasList) return;
    
    const allIdeas = getData(STORAGE_KEYS.IDEAS);
    const recentIdeas = [...allIdeas].sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt)).slice(0, 5);
    
    if (recentIdeas.length === 0) {
        ideasList.innerHTML = '<p>No ideas yet. Be the first to share one!</p>';
        return;
    }
    
    ideasList.innerHTML = recentIdeas.map(idea => `
        <div class="report-item" style="margin-bottom: 15px;">
            <h4>${idea.title}</h4>
            <p>${idea.description.substring(0, 100)}${idea.description.length > 100 ? '...' : ''}</p>
            <p><strong>Category:</strong> ${idea.category}</p>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                <span><i class="fas fa-thumbs-up"></i> ${idea.votes} votes</span>
                <button class="vote-btn" data-id="${idea.id}" style="background: #f39c12; border: none; padding: 5px 15px; border-radius: 20px; cursor: pointer;">
                    <i class="fas fa-arrow-up"></i> Vote
                </button>
            </div>
            <small>By ${idea.userName} • ${new Date(idea.createdAt).toLocaleDateString()}</small>
        </div>
    `).join('');
    
    // Add vote functionality
    document.querySelectorAll('.vote-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const ideaId = btn.getAttribute('data-id');
            voteIdea(ideaId);
        });
    });
}

function voteIdea(ideaId) {
    const currentUser = JSON.parse(localStorage.getItem(STORAGE_KEYS.CURRENT_USER));
    
    if (!currentUser) {
        alert('Please login to vote');
        window.location.href = 'login.html';
        return;
    }
    
    const ideas = getData(STORAGE_KEYS.IDEAS);
    const idea = ideas.find(i => i.id === ideaId);
    
    if (idea) {
        idea.votes += 1;
        saveData(STORAGE_KEYS.IDEAS, ideas);
        loadRecentIdeas();
        
        // Also update admin dashboard if open
        if (typeof loadAllIdeas === 'function') {
            loadAllIdeas();
        }
        
        showVoteNotification('Thank you for voting!');
    }
}

function showVoteNotification(message) {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: #27ae60;
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        z-index: 9999;
    `;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 2000);
}

// Export for admin dashboard
window.refreshIdeas = loadRecentIdeas;