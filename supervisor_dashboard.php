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

// Get dashboard data
$stmt = $pdo->prepare("
    SELECT 
        (SELECT COUNT(*) FROM trainees_supervisors WHERE supervisor_id = ?) as total_trainees,
        (SELECT COUNT(*) FROM reports r JOIN trainees_supervisors ts ON r.trainee_id = ts.trainee_id WHERE ts.supervisor_id = ? AND r.status IN ('submitted', 'in_review')) as pending_reports,
        (SELECT COUNT(*) FROM tasks WHERE supervisor_id = ?) as total_tasks,
        (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0) as unread_messages
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id]);
$dashboard_data = $stmt->fetch();

// Get recent activities (submitted reports, completed tasks)
$stmt = $pdo->prepare("
    SELECT 'report' as type, CONCAT(u.full_name, ' submitted a report: ', r.title) as content, r.submission_date as timestamp
    FROM reports r
    JOIN users u ON r.trainee_id = u.user_id
    WHERE r.trainee_id IN (SELECT trainee_id FROM trainees_supervisors WHERE supervisor_id = ?)
    UNION ALL
    SELECT 'task' as type, CONCAT(u.full_name, ' completed a task: ', t.task_description) as content, t.completed_at as timestamp
    FROM tasks t
    JOIN users u ON t.trainee_id = u.user_id
    WHERE t.supervisor_id = ? AND t.status = 'completed'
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
    <title>Supervisor Dashboard - Mutaabi Platform</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dashboard">
    <!-- Navigation Bar -->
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
    
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <ul class="sidebar-menu">
            <li><a href="supervisor_dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="supervisor_trainees.php"><i class="fas fa-users"></i> Trainees</a></li>
            <li><a href="supervisor_chat.php"><i class="fas fa-comments"></i> Chat</a></li>
            <li><a href="supervisor_reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="supervisor_tasks.php"><i class="fas fa-tasks"></i> Tasks</a></li>
            <li><a href="supervisor_profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="#" id="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Welcome back, <?php echo $_SESSION['user_name']; ?>! Here's an overview of your trainees.</p>
        </div>
        
        <!-- Dashboard Cards -->
        <div class="cards-grid">
            <div class="card">
                <div class="card-header"><div class="card-icon blue"><i class="fas fa-users"></i></div><div class="card-title">Total Trainees</div></div>
                <div class="card-value"><?php echo $dashboard_data['total_trainees']; ?></div>
            </div>
            <div class="card">
                <div class="card-header"><div class="card-icon orange"><i class="fas fa-file-alt"></i></div><div class="card-title">Pending Reports</div></div>
                <div class="card-value"><?php echo $dashboard_data['pending_reports']; ?></div>
            </div>
            <div class="card">
                <div class="card-header"><div class="card-icon green"><i class="fas fa-tasks"></i></div><div class="card-title">Total Tasks Assigned</div></div>
                <div class="card-value"><?php echo $dashboard_data['total_tasks']; ?></div>
            </div>
            <div class="card">
                <div class="card-header"><div class="card-icon red"><i class="fas fa-comments"></i></div><div class="card-title">Unread Messages</div></div>
                <div class="card-value"><?php echo $dashboard_data['unread_messages']; ?></div>
            </div>
        </div>
        
        <!-- Recent Activities -->
        <div class="card">
            <h3 style="margin-bottom: 20px;">Recent Activities</h3>
            <div class="table-container">
                <table class="table">
                    <thead><tr><th>Activity</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php if (empty($recent_activities)): ?>
                        <tr><td colspan="2" class="text-center">No recent activities</td></tr>
                        <?php else: ?>
                        <?php foreach ($recent_activities as $activity): ?>
                        <tr>
                            <td><i class="fas fa-<?php echo $activity['type'] === 'report' ? 'file-alt' : 'check-circle'; ?>"></i> <?php echo htmlspecialchars($activity['content']); ?></td>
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
