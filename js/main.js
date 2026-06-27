// Main JavaScript file for Mutaabi Platform

// Global variables
let currentUser = null;
let chatRefreshInterval = null;

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

function initializeApp() {
    // Check if user is logged in
    checkAuthStatus();
    
    // Initialize event listeners
    initializeEventListeners();
    
    // Initialize chat if on chat page
    if (document.getElementById('chat-container')) {
        initializeChat();
    }
    
    // Initialize file upload if on reports page
    if (document.getElementById('report-upload-form')) {
        initializeFileUpload();
    }
}

function checkAuthStatus() {
    // This would typically check session or token
    // For now, we'll use localStorage for demo purposes
    const user = localStorage.getItem('currentUser');
    if (user) {
        currentUser = JSON.parse(user);
    }
}

function initializeEventListeners() {
    // Login form
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }
    
    // Logout button
    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', handleLogout);
    }
    
    // Chat form
    const chatForm = document.getElementById('chat-form');
    if (chatForm) {
        chatForm.addEventListener('submit', sendMessage);
    }
    
    // Report upload form
    const reportForm = document.getElementById('report-upload-form');
    if (reportForm) {
        reportForm.addEventListener('submit', uploadReport);
    }
    
    // Task status updates
    const taskCheckboxes = document.querySelectorAll('.task-checkbox');
    taskCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateTaskStatus);
    });
    
    // Mobile menu toggle
    const menuToggle = document.getElementById('menu-toggle');
    const sidebar = document.getElementById('sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    }
}

// Authentication functions
function handleLogin(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const email = formData.get('email');
    const password = formData.get('password');
    
    // Show loading state
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Logging in...';
    submitBtn.disabled = true;
    
    // Send login request
    fetch('includes/auth.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=login&email=${encodeURIComponent(email)}&password=${encodeURIComponent(password)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store user data
            localStorage.setItem('currentUser', JSON.stringify(data.user));
            
            // Redirect based on role
            switch(data.user.role) {
                case 'trainee':
                    window.location.href = 'trainee_dashboard.php';
                    break;
                case 'supervisor':
                    window.location.href = 'supervisor_dashboard.php';
                    break;
                case 'admin':
                    window.location.href = 'admin_dashboard.php';
                    break;
            }
        } else {
            showAlert('Login failed: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Login error:', error);
        showAlert('An error occurred during login. Please try again.', 'error');
    })
    .finally(() => {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
}

function handleLogout() {
    if (confirm('Are you sure you want to logout?')) {
        localStorage.removeItem('currentUser');
        
        fetch('includes/auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=logout'
        })
        .then(() => {
            window.location.href = 'index.php';
        });
    }
}

// Chat functions
function initializeChat() {
    loadMessages();
    
    // Set up auto-refresh for messages
    chatRefreshInterval = setInterval(loadMessages, 5000); // Refresh every 5 seconds
}

function loadMessages() {
    const chatMessages = document.getElementById('chat-messages');
    if (!chatMessages) return;
    
    const receiverId = chatMessages.dataset.receiverId;
    
    fetch(`includes/chat.php?action=get_messages&receiver_id=${receiverId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayMessages(data.messages);
        }
    })
    .catch(error => {
        console.error('Error loading messages:', error);
    });
}

function displayMessages(messages) {
    const chatMessages = document.getElementById('chat-messages');
    chatMessages.innerHTML = '';
    
    messages.forEach(message => {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${message.sender_id == currentUser.user_id ? 'sent' : 'received'}`;
        
        messageDiv.innerHTML = `
            <div class="message-bubble">
                <div class="message-content">${escapeHtml(message.message_content)}</div>
                ${message.attachment_url ? `<div class="message-attachment"><a href="${message.attachment_url}" target="_blank">📎 Attachment</a></div>` : ''}
                <div class="message-time">${formatTime(message.timestamp)}</div>
            </div>
        `;
        
        chatMessages.appendChild(messageDiv);
    });
    
    // Scroll to bottom
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

function sendMessage(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const messageContent = formData.get('message');
    const receiverId = formData.get('receiver_id');
    
    if (!messageContent.trim()) return;
    
    // Show sending state
    const messageInput = e.target.querySelector('input[name="message"]');
    const sendBtn = e.target.querySelector('button[type="submit"]');
    
    messageInput.disabled = true;
    sendBtn.disabled = true;
    
    fetch('includes/chat.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            messageInput.value = '';
            loadMessages(); // Refresh messages
        } else {
            showAlert('Failed to send message: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error sending message:', error);
        showAlert('An error occurred while sending the message.', 'error');
    })
    .finally(() => {
        messageInput.disabled = false;
        sendBtn.disabled = false;
        messageInput.focus();
    });
}

// Report functions
function initializeFileUpload() {
    const fileInput = document.getElementById('report-file');
    const fileInfo = document.getElementById('file-info');
    
    if (fileInput && fileInfo) {
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                fileInfo.textContent = `Selected: ${file.name} (${formatFileSize(file.size)})`;
                fileInfo.style.display = 'block';
            } else {
                fileInfo.style.display = 'none';
            }
        });
    }
}

function uploadReport(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const fileInput = e.target.querySelector('input[type="file"]');
    
    if (!fileInput.files[0]) {
        showAlert('Please select a file to upload.', 'error');
        return;
    }
    
    // Show upload progress
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Uploading...';
    submitBtn.disabled = true;
    
    fetch('includes/reports.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Report uploaded successfully!', 'success');
            e.target.reset();
            document.getElementById('file-info').style.display = 'none';
            
            // Refresh reports table if it exists
            if (typeof loadReports === 'function') {
                loadReports();
            }
        } else {
            showAlert('Upload failed: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Upload error:', error);
        showAlert('An error occurred during upload.', 'error');
    })
    .finally(() => {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
}

// Task functions
function updateTaskStatus(e) {
    const taskId = e.target.dataset.taskId;
    const isCompleted = e.target.checked;
    
    fetch('includes/tasks.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=update_status&task_id=${taskId}&status=${isCompleted ? 'completed' : 'pending'}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Task status updated successfully!', 'success');
        } else {
            showAlert('Failed to update task status.', 'error');
            e.target.checked = !isCompleted; // Revert checkbox
        }
    })
    .catch(error => {
        console.error('Error updating task:', error);
        showAlert('An error occurred while updating the task.', 'error');
        e.target.checked = !isCompleted; // Revert checkbox
    });
}

// Utility functions
function showAlert(message, type = 'info') {
    // Create alert element
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.innerHTML = `
        <span>${message}</span>
        <button onclick="this.parentElement.remove()">&times;</button>
    `;
    
    // Add styles
    alert.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        color: white;
        z-index: 10000;
        max-width: 400px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        animation: slideIn 0.3s ease;
    `;
    
    // Set background color based on type
    switch(type) {
        case 'success':
            alert.style.background = '#2ecc71';
            break;
        case 'error':
            alert.style.background = '#e74c3c';
            break;
        case 'warning':
            alert.style.background = '#f39c12';
            break;
        default:
            alert.style.background = '#667eea';
    }
    
    document.body.appendChild(alert);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (alert.parentElement) {
            alert.remove();
        }
    }, 5000);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatTime(timestamp) {
    const date = new Date(timestamp);
    return date.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Add CSS for animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    .alert button {
        background: none;
        border: none;
        color: white;
        font-size: 18px;
        cursor: pointer;
        margin-left: 10px;
        padding: 0;
        width: 20px;
        height: 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
`;
document.head.appendChild(style);

// Clean up intervals when page unloads
window.addEventListener('beforeunload', function() {
    if (chatRefreshInterval) {
        clearInterval(chatRefreshInterval);
    }
});

