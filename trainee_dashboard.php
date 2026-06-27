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

// Get dashboard data
$stmt = $pdo->prepare("
    SELECT 
        (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND timestamp > COALESCE((SELECT last_login FROM users WHERE user_id = ?), '1970-01-01')) as new_messages,
        (SELECT COUNT(*) FROM tasks WHERE trainee_id = ? AND status = 'completed') as completed_tasks,
        (SELECT COUNT(*) FROM tasks WHERE trainee_id = ?) as total_tasks,
        (SELECT COUNT(*) FROM reports WHERE trainee_id = ?) as total_reports
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id]);
$dashboard_data = $stmt->fetch();

// Get recent activities
$stmt = $pdo->prepare("
    SELECT 'message' as type, message_content as content, timestamp 
    FROM messages 
    WHERE receiver_id = ? 
    UNION ALL
    SELECT 'report' as type, CONCAT('Report \"', title, '\" status: ', status) as content, submission_date as timestamp
    FROM reports 
    WHERE trainee_id = ?
    ORDER BY timestamp DESC 
    LIMIT 5
");
$stmt->execute([$user_id, $user_id]);
$recent_activities = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainee Dashboard - Mutaabi Platform</title>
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
                        <?php if ($dashboard_data['new_messages'] > 0): ?>
                        <span class="notification-badge"><?php echo $dashboard_data['new_messages']; ?></span>
                        <?php endif; ?>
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
            <li><a href="trainee_dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="trainee_chat.php"><i class="fas fa-comments"></i> Chat</a></li>
            <li><a href="trainee_reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="trainee_tasks.php"><i class="fas fa-tasks"></i> Tasks</a></li>
            <li><a href="trainee_profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="#" id="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Welcome back, <?php echo $_SESSION['user_name']; ?>! Here's your training overview.</p>
        </div>
        
        <!-- Dashboard Cards -->
        <div class="cards-grid">
            <div class="card">
                <div class="card-header">
                    <div class="card-icon blue">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="card-title">New Messages</div>
                </div>
                <div class="card-value"><?php echo $dashboard_data['new_messages']; ?></div>
                <div class="card-description">Unread messages from supervisor</div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div class="card-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="card-title">Completed Tasks</div>
                </div>
                <div class="card-value"><?php echo $dashboard_data['completed_tasks']; ?>/<?php echo $dashboard_data['total_tasks']; ?></div>
                <div class="card-description">Tasks completion progress</div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div class="card-icon orange">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="card-title">Reports Submitted</div>
                </div>
                <div class="card-value"><?php echo $dashboard_data['total_reports']; ?></div>
                <div class="card-description">Monthly reports submitted</div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div class="card-icon red">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="card-title">Training Progress</div>
                </div>
                <div class="card-value"><?php echo $dashboard_data['total_tasks'] > 0 ? round(($dashboard_data['completed_tasks'] / $dashboard_data['total_tasks']) * 100) : 0; ?>%</div>
                <div class="card-description">Overall training completion</div>
            </div>
        </div>
        
        <!-- Quick Access -->
        <div class="card">
            <h3 style="margin-bottom: 20px;">Quick Access</h3>
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <a href="trainee_chat.php" class="btn" style="width: auto; display: inline-block;">
                    <i class="fas fa-comments"></i> Chat with Supervisor
                </a>
                <a href="trainee_reports.php" class="btn" style="width: auto; display: inline-block; background: #2ecc71;">
                    <i class="fas fa-upload"></i> Upload Report
                </a>
                <a href="trainee_tasks.php" class="btn" style="width: auto; display: inline-block; background: #f39c12;">
                    <i class="fas fa-tasks"></i> View Tasks
                </a>
                <a href="trainee_profile.php" class="btn" style="width: auto; display: inline-block; background: #9b59b6;">
                    <i class="fas fa-user"></i> Update Profile
                </a>
            </div>
        </div>
        
        <!-- Recent Activities -->
        <div class="card">
            <h3 style="margin-bottom: 20px;">Recent Activities</h3>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Activity</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_activities)): ?>
                        <tr>
                            <td colspan="2" class="text-center">No recent activities</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($recent_activities as $activity): ?>
                        <tr>
                            <td>
                                <i class="fas fa-<?php echo $activity['type'] === 'message' ? 'comment' : 'file-alt'; ?>"></i>
                                <?php echo htmlspecialchars($activity['content']); ?>
                            </td>
                            <td><?php echo date('M j, Y g:i A', strtotime($activity['timestamp'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    
    <script src="js/main.js"></script>
</body>
</html>
