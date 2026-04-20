// Storage Keys
const STORAGE_KEYS = {
    ISSUES: 'powerlink_issues',
    IDEAS: 'powerlink_ideas',
    USERS: 'powerlink_users',
    CURRENT_USER: 'powerlink_current_user',
    CONTACT_MESSAGES: 'powerlink_contact_messages'
};

// Initialize default data
function initStorage() {
    // Initialize issues if empty
    if (!localStorage.getItem(STORAGE_KEYS.ISSUES)) {
        const defaultIssues = [
            {
                id: 'ISS001',
                type: 'power_outage',
                location: 'Ramnagar Village',
                description: 'No power since yesterday evening',
                contact: '9876543210',
                status: 'resolved',
                userId: 'user1',
                userName: 'Rajesh Kumar',
                createdAt: new Date('2024-01-15').toISOString(),
                resolvedAt: new Date('2024-01-17').toISOString()
            },
            {
                id: 'ISS002',
                type: 'transformer_failure',
                location: 'Shantipur, Near Temple',
                description: 'Transformer making loud noise and sparking',
                contact: '9876543211',
                status: 'pending',
                userId: 'user2',
                userName: 'Meera Devi',
                createdAt: new Date('2024-01-20').toISOString()
            }
        ];
        localStorage.setItem(STORAGE_KEYS.ISSUES, JSON.stringify(defaultIssues));
    }

    // Initialize ideas if empty
    if (!localStorage.getItem(STORAGE_KEYS.IDEAS)) {
        const defaultIdeas = [
            {
                id: 'IDE001',
                title: 'Solar Street Lights',
                description: 'Install solar-powered street lights in all village lanes',
                category: 'Infrastructure',
                votes: 45,
                userId: 'user1',
                userName: 'Rajesh Kumar',
                createdAt: new Date('2024-01-10').toISOString()
            },
            {
                id: 'IDE002',
                title: 'Community Voltage Stabilizer',
                description: 'Install a central voltage stabilizer for the village',
                category: 'Renewable Energy',
                votes: 32,
                userId: 'user2',
                userName: 'Meera Devi',
                createdAt: new Date('2024-01-12').toISOString()
            }
        ];
        localStorage.setItem(STORAGE_KEYS.IDEAS, JSON.stringify(defaultIdeas));
    }

    // Initialize users if empty
    if (!localStorage.getItem(STORAGE_KEYS.USERS)) {
        const defaultUsers = [
            {
                id: 'user1',
                name: 'Rajesh Kumar',
                email: 'user@powerlink.com',
                password: 'user123',
                role: 'user',
                createdAt: new Date().toISOString()
            },
            {
                id: 'admin1',
                name: 'Admin User',
                email: 'admin@powerlink.com',
                password: 'admin123',
                role: 'admin',
                createdAt: new Date().toISOString()
            }
        ];
        localStorage.setItem(STORAGE_KEYS.USERS, JSON.stringify(defaultUsers));
    }

    // Initialize contact messages if empty
    if (!localStorage.getItem(STORAGE_KEYS.CONTACT_MESSAGES)) {
        localStorage.setItem(STORAGE_KEYS.CONTACT_MESSAGES, JSON.stringify([]));
    }
}

// Generic CRUD operations
function getData(key) {
    const data = localStorage.getItem(key);
    return data ? JSON.parse(data) : [];
}

function saveData(key, data) {
    localStorage.setItem(key, JSON.stringify(data));
}

function addItem(key, item) {
    const items = getData(key);
    items.push(item);
    saveData(key, items);
    return item;
}

function updateItem(key, id, updates) {
    const items = getData(key);
    const index = items.findIndex(item => item.id === id);
    if (index !== -1) {
        items[index] = { ...items[index], ...updates };
        saveData(key, items);
        return items[index];
    }
    return null;
}

function deleteItem(key, id) {
    const items = getData(key);
    const filtered = items.filter(item => item.id !== id);
    saveData(key, filtered);
    return filtered;
}

// Generate unique ID
function generateId(prefix) {
    return prefix + Date.now() + Math.floor(Math.random() * 1000);
}

// Call init on load
initStorage();