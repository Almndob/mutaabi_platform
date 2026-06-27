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

// Get the list of trainees for this supervisor (to assign tasks)
$stmt_trainees = $pdo->prepare("
    SELECT u.user_id, u.full_name 
    FROM users u 
    JOIN trainees_supervisors ts ON u.user_id = ts.trainee_id 
    WHERE ts.supervisor_id = ?
");
$stmt_trainees->execute([$user_id]);
$trainees = $stmt_trainees->fetchAll();

// Get all tasks created by this supervisor
$stmt_tasks = $pdo->prepare("
    SELECT t.task_id, t.task_description, t.status, t.created_at, t.completed_at,
           u.full_name as trainee_name
    FROM tasks t
    JOIN users u ON t.trainee_id = u.user_id
    WHERE t.supervisor_id = ?
    ORDER BY t.created_at DESC
");
$stmt_tasks->execute([$user_id]);
$tasks = $stmt_tasks->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Management - Mutaabi Platform</title>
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
            <li><a href="supervisor_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="supervisor_trainees.php"><i class="fas fa-users"></i> Trainees</a></li>
            <li><a href="supervisor_chat.php"><i class="fas fa-comments"></i> Chat</a></li>
            <li><a href="supervisor_reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="supervisor_tasks.php" class="active"><i class="fas fa-tasks"></i> Tasks</a></li>
            <li><a href="supervisor_profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="#" id="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Task Management</h1>
            <p class="page-subtitle">Create and track tasks for your trainees.</p>
        </div>
        
        <!-- Create New Task -->
        <div class="card">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-plus-circle"></i> Create New Task</h3>
            <form id="create-task-form">
                <input type="hidden" name="action" value="create_task">
                <div class="form-group">
                    <label for="trainee_id">Assign to Trainee</label>
                    <select id="trainee_id" name="trainee_id" class="form-control" required>
                        <option value="">-- Select a Trainee --</option>
                        <?php foreach ($trainees as $trainee): ?>
                        <option value="<?php echo $trainee['user_id']; ?>"><?php echo htmlspecialchars($trainee['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="task_description">Task Description</label>
                    <textarea id="task_description" name="task_description" class="form-control" rows="3" placeholder="e.g., Prepare a report on the first week's visit" required></textarea>
                </div>
                <button type="submit" class="btn"><i class="fas fa-paper-plane"></i> Create & Assign Task</button>
            </form>
        </div>
        
        <!-- Assigned Tasks List -->
        <div class="card">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-list-ul"></i> Assigned Tasks List</h3>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Trainee</th>
                            <th>Date Created</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tasks)): ?>
                        <tr><td colspan="5" class="text-center">You have not created any tasks yet</td></tr>
                        <?php else: ?>
                        <?php foreach ($tasks as $task): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($task['task_description']); ?></td>
                            <td><?php echo htmlspecialchars($task['trainee_name']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($task['created_at'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo $task['status'] === 'completed' ? 'approved' : 'pending'; ?>">
                                    <?php echo $task['status'] === 'completed' ? 'Completed' : 'Pending'; ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-danger" onclick="deleteTask(<?php echo $task['task_id']; ?>)">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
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
    <script>
    // JavaScript to handle task creation and deletion
    // This should be added to main.js or here
    document.getElementById('create-task-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        fetch('includes/tasks.php', { // Assuming your API file is in includes/tasks.php
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Task created successfully!');
                location.reload(); // Simple reload to show the new task
            } else {
                alert('Error: ' + data.message);
            }
        });
    });

    function deleteTask(taskId) {
        if (confirm('Are you sure you want to delete this task?')) {
            const formData = new FormData();
            formData.append('action', 'delete_task');
            formData.append('task_id', taskId);
            
            fetch('includes/tasks.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Task deleted successfully!');
                    location.reload(); // Simple reload to remove the task
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
    }
    </script>
</body>
</html>
