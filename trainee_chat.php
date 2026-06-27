<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/auth_check.php';

// Check if user is trainee
if ($_SESSION['user_role'] !== 'trainee') {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get supervisor information
$stmt = $pdo->prepare("
    SELECT u.user_id, u.full_name, u.avatar_url 
    FROM users u 
    JOIN trainees_supervisors ts ON u.user_id = ts.supervisor_id 
    WHERE ts.trainee_id = ?
");
$stmt->execute([$user_id]);
$supervisor = $stmt->fetch();

if (!$supervisor) {
    $error_message = "No supervisor assigned to you yet. Please contact the administrator.";
}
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
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-content">
                <a href="trainee_dashboard.php" class="navbar-brand">Mutaabi</a>
                
                <div class="navbar-right">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    
                    <div class="user-menu">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                        </div>
                        <span><?php echo $_SESSION['user_name']; ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <ul class="sidebar-menu">
            <li><a href="trainee_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="trainee_chat.php" class="active"><i class="fas fa-comments"></i> Chat</a></li>
            <li><a href="trainee_reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="trainee_tasks.php"><i class="fas fa-tasks"></i> Tasks</a></li>
            <li><a href="trainee_profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="#" id="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Chat with Supervisor</h1>
            <p class="page-subtitle">Communicate with your field supervisor in real-time.</p>
        </div>
        
        <?php if (isset($error_message)): ?>
        <div class="card">
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #f39c12; margin-bottom: 20px;"></i>
                <h3>No Supervisor Assigned</h3>
                <p><?php echo $error_message; ?></p>
            </div>
        </div>
        <?php else: ?>
        
        <!-- Chat Container -->
        <div class="chat-container" id="chat-container">
            <!-- Chat Header -->
            <div class="chat-header">
                <div class="chat-user-info">
                    <div class="chat-user-avatar">
                        <?php echo strtoupper(substr($supervisor['full_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <div class="chat-user-name"><?php echo htmlspecialchars($supervisor['full_name']); ?></div>
                        <div style="font-size: 0.9rem; color: #666;">Field Supervisor</div>
                    </div>
                </div>
                
                <button onclick="loadMessages()" class="btn" style="width: auto; padding: 8px 15px; font-size: 0.9rem;">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
            
            <!-- Chat Messages -->
            <div class="chat-messages" id="chat-messages" data-receiver-id="<?php echo $supervisor['user_id']; ?>">
                <!-- Messages will be loaded here -->
            </div>
            
            <!-- Chat Input -->
            <div class="chat-input">
                <form id="chat-form" style="display: flex; width: 100%; gap: 10px;">
                    <input type="hidden" name="action" value="send_message">
                    <input type="hidden" name="receiver_id" value="<?php echo $supervisor['user_id']; ?>">
                    
                    <input type="text" name="message" placeholder="Type your message..." required style="flex: 1; padding: 12px 15px; border: 1px solid #e1e5e9; border-radius: 25px; outline: none;">
                    
                    <label for="attachment" style="cursor: pointer; padding: 12px; background: #f8f9fa; border: 1px solid #e1e5e9; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-paperclip"></i>
                    </label>
                    <input type="file" id="attachment" name="attachment" style="display: none;" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                    
                    <button type="submit" style="padding: 12px 20px; background: #667eea; color: white; border: none; border-radius: 25px; cursor: pointer;">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
        
        <?php endif; ?>
    </main>
    
    <script src="js/main.js"></script>
    <script>
        // Set current user for chat functionality
        if (typeof currentUser === 'undefined') {
            currentUser = {
                user_id: <?php echo $_SESSION['user_id']; ?>,
                name: '<?php echo $_SESSION['user_name']; ?>'
            };
        }
    </script>
</body>
</html>
