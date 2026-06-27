<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/auth_check.php';

// Check if user is a supervisor
if ($_SESSION['user_role'] !== 'supervisor') {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get the list of trainees for this supervisor
$stmt = $pdo->prepare("
    SELECT u.user_id, u.full_name, u.avatar_url, 
           (SELECT COUNT(*) FROM messages m WHERE m.sender_id = u.user_id AND m.receiver_id = ? AND m.is_read = 0) as unread_count
    FROM users u 
    JOIN trainees_supervisors ts ON u.user_id = ts.trainee_id 
    WHERE ts.supervisor_id = ?
");
$stmt->execute([$user_id, $user_id]);
$trainees = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - Mutaabi Platform</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dashboard">
    <!-- Navigation Bar & Sidebar (same as previous code) -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-content">
                <a href="supervisor_dashboard.php" class="navbar-brand">Mutaabi</a>
                <div class="navbar-right">
                    <div class="user-menu">
                        <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
                        <span><?php echo $_SESSION['user_name']; ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
            </div>
        </div>
    </nav>
    
    <aside class="sidebar" id="sidebar">
        <ul class="sidebar-menu">
            <li><a href="supervisor_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="supervisor_trainees.php"><i class="fas fa-users"></i> Trainees</a></li>
            <li><a href="supervisor_chat.php" class="active"><i class="fas fa-comments"></i> Chat</a></li>
            <li><a href="supervisor_reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="supervisor_tasks.php"><i class="fas fa-tasks"></i> Tasks</a></li>
            <li><a href="supervisor_profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="#" id="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Chat</h1>
            <p class="page-subtitle">Communicate with your trainees in real-time.</p>
        </div>
        
        <div class="chat-layout">
            <!-- Trainee List -->
            <div class="chat-sidebar">
                <div class="chat-sidebar-header">
                    <h3>Trainees</h3>
                </div>
                <ul class="chat-user-list">
                    <?php if (empty($trainees)): ?>
                        <li class="no-trainees">No trainees assigned to you yet.</li>
                    <?php else: ?>
                        <?php foreach ($trainees as $trainee): ?>
                        <li class="chat-user-item" data-user-id="<?php echo $trainee['user_id']; ?>" data-user-name="<?php echo htmlspecialchars($trainee['full_name']); ?>">
                            <div class="chat-user-avatar"><?php echo strtoupper(substr($trainee['full_name'], 0, 1)); ?></div>
                            <div class="chat-user-details">
                                <div class="chat-user-name"><?php echo htmlspecialchars($trainee['full_name']); ?></div>
                            </div>
                            <?php if ($trainee['unread_count'] > 0): ?>
                            <span class="unread-badge"><?php echo $trainee['unread_count']; ?></span>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
            
            <!-- Chat Container -->
            <div class="chat-container" id="chat-container" style="display: none;">
                <div class="chat-header">
                    <div class="chat-user-info">
                        <div class="chat-user-avatar" id="chat-header-avatar"></div>
                        <div>
                            <div class="chat-user-name" id="chat-header-name"></div>
                            <div style="font-size: 0.9rem; color: #666;">Trainee</div>
                        </div>
                    </div>
                </div>
                <div class="chat-messages" id="chat-messages" data-receiver-id=""></div>
                <div class="chat-input">
                    <form id="chat-form" style="display: flex; width: 100%; gap: 10px;">
                        <input type="hidden" name="action" value="send_message">
                        <input type="hidden" name="receiver_id" id="receiver_id">
                        <input type="text" name="message" placeholder="Type your message..." required>
                        <button type="submit"><i class="fas fa-paper-plane"></i></button>
                    </form>
                </div>
            </div>
            
            <!-- Initial Placeholder -->
            <div id="chat-placeholder" class="card" style="flex: 1; display: flex; align-items: center; justify-content: center; text-align: center;">
                <div>
                    <i class="fas fa-comments" style="font-size: 4rem; color: #ccc;"></i>
                    <h3 style="margin-top: 20px;">Select a trainee to start chatting</h3>
                </div>
            </div>
        </div>
    </main>
    
    <script src="js/main.js"></script>
    <script>
        // JavaScript to manage chat functionality
        document.addEventListener('DOMContentLoaded', function() {
            const userItems = document.querySelectorAll('.chat-user-item');
            const chatContainer = document.getElementById('chat-container');
            const chatPlaceholder = document.getElementById('chat-placeholder');
            
            // userItems.forEach(item => {
            //     item.addEventListener('click', function() {
            //         const userId = this.dataset.userId;
            //         const userName = this.dataset.userName;
                    
            //         chatContainer.style.display = 'flex';
            //         chatPlaceholder.style.display = 'none';
                    
            //         document.getElementById('chat-header-avatar').textContent = userName.charAt(0).toUpperCase();
            //         document.getElementById('chat-header-name').textContent = userName;
            //         document.getElementById('receiver_id').value = userId;
                    
            //         // This function should be in main.js to load messages via AJAX
            //         if (typeof loadMessages === 'function') {
            //             loadMessages(userId);
            //         }
            //     });
            // });
            userItems.forEach(item => {
    item.addEventListener('click', function() {
        const userId = this.dataset.userId;
        const userName = this.dataset.userName;
        
        chatContainer.style.display = 'flex';
        chatPlaceholder.style.display = 'none';
        
        document.getElementById('chat-header-avatar').textContent = userName.charAt(0).toUpperCase();
        document.getElementById('chat-header-name').textContent = userName;
        document.getElementById('receiver_id').value = userId;
        document.getElementById('chat-messages').dataset.receiverId = userId; // ✅ مضافة
        
        if (typeof loadMessages === 'function') {
            loadMessages(userId);
        }
    });
});

        });
    </script>
</body>
</html>
