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

// Get tasks for this trainee
$stmt = $pdo->prepare("
    SELECT t.task_id, t.task_description, t.status, t.created_at, t.completed_at,
           u.full_name as supervisor_name
    FROM tasks t
    JOIN users u ON t.supervisor_id = u.user_id
    WHERE t.trainee_id = ?
    ORDER BY t.created_at DESC
");
$stmt->execute([$user_id]);
$tasks = $stmt->fetchAll();

// Get task statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_tasks,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tasks
    FROM tasks 
    WHERE trainee_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasks - Mutaabi Platform</title>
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
            <li><a href="trainee_chat.php"><i class="fas fa-comments"></i> Chat</a></li>
            <li><a href="trainee_reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="trainee_tasks.php" class="active"><i class="fas fa-tasks"></i> Tasks</a></li>
            <li><a href="trainee_profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="#" id="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">My Tasks</h1>
            <p class="page-subtitle">Track and manage your assigned training tasks.</p>
        </div>
        
        <!-- Task Statistics -->
        <div class="cards-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 30px;">
            <div class="card">
                <div class="card-header">
                    <div class="card-icon blue">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div class="card-title">Total Tasks</div>
                </div>
                <div class="card-value"><?php echo $stats['total_tasks']; ?></div>
                <div class="card-description">All assigned tasks</div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div class="card-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="card-title">Completed</div>
                </div>
                <div class="card-value"><?php echo $stats['completed_tasks']; ?></div>
                <div class="card-description">Successfully completed</div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div class="card-icon orange">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="card-title">Pending</div>
                </div>
                <div class="card-value"><?php echo $stats['pending_tasks']; ?></div>
                <div class="card-description">Awaiting completion</div>
            </div>
        </div>
        
        <!-- Progress Bar -->
        <?php if ($stats['total_tasks'] > 0): ?>
        <div class="card mb-20">
            <h3 style="margin-bottom: 15px;">
                <i class="fas fa-chart-line"></i> Progress Overview
            </h3>
            
            <?php 
            $completion_percentage = round(($stats['completed_tasks'] / $stats['total_tasks']) * 100);
            ?>
            
            <div style="background: #f8f9fa; border-radius: 10px; padding: 3px; margin-bottom: 10px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); height: 20px; border-radius: 8px; width: <?php echo $completion_percentage; ?>%; transition: width 0.3s ease;"></div>
            </div>
            
            <div style="display: flex; justify-content: space-between; font-size: 0.9rem; color: #666;">
                <span><?php echo $completion_percentage; ?>% Complete</span>
                <span><?php echo $stats['completed_tasks']; ?> of <?php echo $stats['total_tasks']; ?> tasks</span>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Tasks List -->
        <div class="card">
            <h3 style="margin-bottom: 20px;">
                <i class="fas fa-list"></i> Task List
            </h3>
            
            <?php if (empty($tasks)): ?>
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-tasks" style="font-size: 3rem; color: #ddd; margin-bottom: 20px;"></i>
                <h3 style="color: #999;">No Tasks Assigned Yet</h3>
                <p style="color: #666;">Your supervisor will assign tasks for you to complete during your training.</p>
            </div>
            <?php else: ?>
            
            <div class="tasks-container">
                <?php foreach ($tasks as $task): ?>
                <div class="task-item" style="border: 1px solid #e1e5e9; border-radius: 8px; padding: 20px; margin-bottom: 15px; background: <?php echo $task['status'] === 'completed' ? '#f8fff8' : 'white'; ?>;">
                    <div style="display: flex; align-items: flex-start; gap: 15px;">
                        <div style="margin-top: 5px;">
                            <input type="checkbox" 
                                   class="task-checkbox" 
                                   data-task-id="<?php echo $task['task_id']; ?>"
                                   <?php echo $task['status'] === 'completed' ? 'checked' : ''; ?>
                                   style="width: 18px; height: 18px; cursor: pointer;">
                        </div>
                        
                        <div style="flex: 1;">
                            <div class="task-description" style="font-size: 1.1rem; font-weight: 500; margin-bottom: 10px; <?php echo $task['status'] === 'completed' ? 'text-decoration: line-through; color: #666;' : 'color: #333;'; ?>">
                                <?php echo htmlspecialchars($task['task_description']); ?>
                            </div>
                            
                            <div style="display: flex; align-items: center; gap: 20px; font-size: 0.9rem; color: #666;">
                                <span>
                                    <i class="fas fa-user"></i> 
                                    Assigned by: <?php echo htmlspecialchars($task['supervisor_name']); ?>
                                </span>
                                
                                <span>
                                    <i class="fas fa-calendar-plus"></i> 
                                    Created: <?php echo date('M j, Y', strtotime($task['created_at'])); ?>
                                </span>
                                
                                <?php if ($task['completed_at']): ?>
                                <span style="color: #2ecc71;">
                                    <i class="fas fa-check-circle"></i> 
                                    Completed: <?php echo date('M j, Y', strtotime($task['completed_at'])); ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="task-status">
                            <?php if ($task['status'] === 'completed'): ?>
                            <span class="status-badge approved">
                                <i class="fas fa-check"></i> Completed
                            </span>
                            <?php else: ?>
                            <span class="status-badge pending">
                                <i class="fas fa-clock"></i> Pending
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php endif; ?>
        </div>
        
        <!-- Task Guidelines -->
        <div class="card">
            <h3 style="margin-bottom: 20px;">
                <i class="fas fa-info-circle"></i> Task Guidelines
            </h3>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                <h4 style="color: #667eea; margin-bottom: 15px;">How to manage your tasks:</h4>
                <ul style="margin-left: 20px; line-height: 1.8;">
                    <li><strong>Review tasks regularly:</strong> Check this page frequently for new assignments from your supervisor.</li>
                    <li><strong>Mark as complete:</strong> Click the checkbox next to a task when you have finished it.</li>
                    <li><strong>Ask for clarification:</strong> If you're unsure about a task, use the chat feature to ask your supervisor.</li>
                    <li><strong>Stay organized:</strong> Complete tasks in order of priority and deadline.</li>
                    <li><strong>Document your work:</strong> Keep records of your completed tasks for your monthly reports.</li>
                </ul>
                
                <div style="margin-top: 20px; padding: 15px; background: #e3f2fd; border-radius: 8px; border-left: 4px solid #2196f3;">
                    <strong>💡 Tip:</strong> Your task completion rate is tracked and will be part of your overall training evaluation. Stay on top of your assignments!
                </div>
            </div>
        </div>
    </main>
    
    <script src="js/main.js"></script>
</body>
</html>
