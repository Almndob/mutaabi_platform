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

// Get the list of trainees with their stats
$stmt = $pdo->prepare("
    SELECT 
        u.user_id, u.full_name, u.email, u.university_id,
        (SELECT COUNT(*) FROM tasks WHERE trainee_id = u.user_id) as total_tasks,
        (SELECT COUNT(*) FROM tasks WHERE trainee_id = u.user_id AND status = 'completed') as completed_tasks,
        (SELECT COUNT(*) FROM reports WHERE trainee_id = u.user_id) as total_reports
    FROM users u 
    JOIN trainees_supervisors ts ON u.user_id = ts.trainee_id 
    WHERE ts.supervisor_id = ?
");
$stmt->execute([$user_id]);
$trainees = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainees - Mutaabi Platform</title>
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
            <li><a href="supervisor_trainees.php" class="active"><i class="fas fa-users"></i> Trainees</a></li>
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
            <h1 class="page-title">Trainee List</h1>
            <p class="page-subtitle">View and manage the trainees you are supervising.</p>
        </div>
        
        <div class="card">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Task Progress</th>
                            <th>Reports Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($trainees)): ?>
                        <tr><td colspan="5" class="text-center">No trainees have been assigned to you yet</td></tr>
                        <?php else: ?>
                        <?php foreach ($trainees as $trainee): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($trainee['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($trainee['email']); ?></td>
                            <td>
                                <?php 
                                $progress = $trainee['total_tasks'] > 0 ? round(($trainee['completed_tasks'] / $trainee['total_tasks']) * 100) : 0;
                                ?>
                                <div class="progress-bar-container">
                                    <div class="progress-bar" style="width: <?php echo $progress; ?>%;"></div>
                                </div>
                                <span class="progress-text"><?php echo $progress; ?>% (<?php echo $trainee['completed_tasks']; ?>/<?php echo $trainee['total_tasks']; ?>)</span>
                            </td>
                            <td><?php echo $trainee['total_reports']; ?></td>
                            <td>
                                <a href="supervisor_chat.php" class="btn btn-sm"><i class="fas fa-comments"></i> Chat</a>
                                <!-- A link to a trainee detail page could be added here -->
                            </td>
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
