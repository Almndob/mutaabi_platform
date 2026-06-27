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

// Get user information
$stmt = $pdo->prepare("SELECT full_name, email, position, created_at FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $full_name = trim($_POST['full_name']);
    $position = trim($_POST['position']);
    
    if (!empty($full_name)) {
        $update_stmt = $pdo->prepare("UPDATE users SET full_name = ?, position = ? WHERE user_id = ?");
        $update_stmt->execute([$full_name, $position, $user_id]);
        $_SESSION['user_name'] = $full_name; // Update session name
        header("Location: supervisor_profile.php?success=1"); // Redirect to avoid form resubmission
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Mutaabi Platform</title>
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
            <li><a href="supervisor_chat.php"><i class="fas fa-comments"></i> Chat</a></li>
            <li><a href="supervisor_reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="supervisor_tasks.php"><i class="fas fa-tasks"></i> Tasks</a></li>
            <li><a href="supervisor_profile.php" class="active"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="#" id="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">My Profile</h1>
            <p class="page-subtitle">Manage your personal information and account settings.</p>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
            <!-- Personal Information -->
            <div class="card">
                <h3 style="margin-bottom: 20px;"><i class="fas fa-user-edit"></i> Personal Information</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label for="position">Position</label>
                        <input type="text" id="position" name="position" class="form-control" value="<?php echo htmlspecialchars($user['position'] ?? ''); ?>" placeholder="e.g., Field Supervisor">
                    </div>
                    <button type="submit" class="btn"><i class="fas fa-save"></i> Update Profile</button>
                </form>
            </div>
            
            <!-- Account Information -->
            <div class="card">
                <h3 style="margin-bottom: 20px;"><i class="fas fa-info-circle"></i> Account Information</h3>
                <div class="info-group">
                    <label>Account Type</label>
                    <p><i class="fas fa-user-tie"></i> Supervisor Account</p>
                </div>
                <div class="info-group">
                    <label>Member Since</label>
                    <p><i class="fas fa-calendar-alt"></i> <?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Change Password -->
        <div class="card mt-20">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-lock"></i> Change Password</h3>
            <form id="change-password-form" style="max-width: 500px;">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-danger"><i class="fas fa-key"></i> Change Password</button>
            </form>
        </div>
    </main>
    
    <script src="js/main.js"></script>
    <script>
    // JavaScript to handle password change
    // This should be compatible with your auth.php file
    document.getElementById('change-password-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (newPassword !== confirmPassword) {
            alert('New passwords do not match!');
            return;
        }
        
        const formData = new FormData(this);
        fetch('includes/auth.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Password changed successfully!');
                this.reset();
            } else {
                alert('Error: ' + data.message);
            }
        });
    });
    </script>
</body>
</html>
