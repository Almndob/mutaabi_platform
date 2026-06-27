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
$action = $_POST['action'] ?? '';
// --- upload a picture
function upload_avatar($file, $user_id) {
    $targetDir = "uploads/avatars/";
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $fileName = $user_id . "_" . basename($file['name']);
    $targetFile = $targetDir . $fileName;
    $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($fileType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }

    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return ['success' => true, 'file_path' => $targetFile];
    } else {
        return ['success' => false, 'message' => 'Failed to upload file'];
    }
}

// Get user information
$stmt = $pdo->prepare("
    SELECT full_name, email, university_id, training_entity, avatar_url, created_at
    FROM users 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get supervisor information
$stmt = $pdo->prepare("
    SELECT u.full_name as supervisor_name, u.email as supervisor_email, u.position
    FROM users u 
    JOIN trainees_supervisors ts ON u.user_id = ts.supervisor_id 
    WHERE ts.trainee_id = ?
");
$stmt->execute([$user_id]);
$supervisor = $stmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   
    
    if ($action === 'update_profile') {
        $full_name = sanitize_input($_POST['full_name'] ?? '');
        $university_id = sanitize_input($_POST['university_id'] ?? '');
        $training_entity = sanitize_input($_POST['training_entity'] ?? '');
        
        if (!empty($full_name)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = ?, university_id = ?, training_entity = ? 
                    WHERE user_id = ?
                ");
                $stmt->execute([$full_name, $university_id, $training_entity, $user_id]);
                
                $_SESSION['user_name'] = $full_name;
                $success_message = "Profile updated successfully!";
                
                // Refresh user data
                $stmt = $pdo->prepare("
                    SELECT full_name, email, university_id, training_entity, avatar_url, created_at
                    FROM users 
                    WHERE user_id = ?
                ");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
            } catch (PDOException $e) {
                $error_message = "Error updating profile. Please try again.";
            }
        } else {
            $error_message = "Full name is required.";
        }
    }
}

   if ($action === 'update_avatar' && isset($_FILES['avatar'])) {
        $result = upload_avatar($_FILES['avatar'], $user_id);
        if ($result['success']) {
            $stmt = $pdo->prepare("UPDATE users SET avatar_url = ? WHERE user_id = ?");
            $stmt->execute([$result['file_path'], $user_id]);
            $user['avatar_url'] = $result['file_path'];
            $success_message = "Profile picture updated successfully!";
        } else {
            $error_message = $result['message'];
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
            <li><a href="trainee_tasks.php"><i class="fas fa-tasks"></i> Tasks</a></li>
            <li><a href="trainee_profile.php" class="active"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="#" id="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">My Profile</h1>
            <p class="page-subtitle">Manage your personal information and account settings.</p>
        </div>
        
        <?php if (isset($success_message)): ?>
        <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
        </div>
        <?php endif; ?>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
            <!-- Personal Information -->
            <div class="card">
                <h3 style="margin-bottom: 20px;">
                    <i class="fas fa-user"></i> Personal Information
                </h3>
                
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" 
                               value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" readonly 
                               style="background: #f8f9fa; cursor: not-allowed;">
                        <small style="color: #666; font-size: 0.8rem;">Email cannot be changed. Contact administrator if needed.</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="university_id">University ID</label>
                        <input type="text" id="university_id" name="university_id" class="form-control" 
                               value="<?php echo htmlspecialchars($user['university_id'] ?? ''); ?>" 
                               placeholder="e.g., 202102401">
                    </div>
                    
                    <div class="form-group">
                        <label for="training_entity">Training Entity</label>
                        <input type="text" id="training_entity" name="training_entity" class="form-control" 
                               value="<?php echo htmlspecialchars($user['training_entity'] ?? ''); ?>" 
                               placeholder="e.g., Ministry of Education">
                    </div>
                    
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </form>
            </div>
            
            <!-- Account Information -->
            <div class="card">
                <h3 style="margin-bottom: 20px;">
                    <i class="fas fa-info-circle"></i> Account Information
                </h3>
                
                <div style="space-y: 15px;">
                    <div style="margin-bottom: 20px;">
                        <label style="font-weight: 600; color: #333; display: block; margin-bottom: 5px;">Account Type</label>
                        <div style="padding: 10px; background: #e3f2fd; border-radius: 6px; color: #1976d2;">
                            <i class="fas fa-graduation-cap"></i> Trainee Account
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="font-weight: 600; color: #333; display: block; margin-bottom: 5px;">Member Since</label>
                        <div style="padding: 10px; background: #f8f9fa; border-radius: 6px; color: #666;">
                            <i class="fas fa-calendar-alt"></i> <?php echo date('F j, Y', strtotime($user['created_at'])); ?>
                        </div>
                    </div>
                    
                    <?php if ($supervisor): ?>
                    <div style="margin-bottom: 20px;">
                        <label style="font-weight: 600; color: #333; display: block; margin-bottom: 5px;">Assigned Supervisor</label>
                        <div style="padding: 15px; background: #f8f9fa; border-radius: 6px; border-left: 4px solid #667eea;">
                            <div style="font-weight: 500; color: #333; margin-bottom: 5px;">
                                <i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($supervisor['supervisor_name']); ?>
                            </div>
                            <div style="font-size: 0.9rem; color: #666; margin-bottom: 3px;">
                                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($supervisor['supervisor_email']); ?>
                            </div>
                            <?php if ($supervisor['position']): ?>
                            <div style="font-size: 0.9rem; color: #666;">
                                <i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($supervisor['position']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div style="margin-bottom: 20px;">
                        <label style="font-weight: 600; color: #333; display: block; margin-bottom: 5px;">Assigned Supervisor</label>
                        <div style="padding: 15px; background: #fff3cd; border-radius: 6px; border-left: 4px solid #ffc107; color: #856404;">
                            <i class="fas fa-exclamation-triangle"></i> No supervisor assigned yet
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Change Password -->
        <div class="card mt-20">
            <h3 style="margin-bottom: 20px;">
                <i class="fas fa-lock"></i> Change Password
            </h3>
            
            <form id="change-password-form" style="max-width: 500px;">
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" 
                           minlength="6" required>
                    <small style="color: #666; font-size: 0.8rem;">Password must be at least 6 characters long.</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
                
                <button type="submit" class="btn" style="background: #e74c3c;">
                    <i class="fas fa-key"></i> Change Password
                </button>
                
            </form>
        </div>
        
        <!-- Profile Avatar -->
        <div class="card mt-20">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-image"></i> Profile Picture</h3>

            <form method="POST" enctype="multipart/form-data" style="display: flex; align-items: center; gap: 20px;">
                <input type="hidden" name="action" value="update_avatar">

                <div class="user-avatar" style="width: 80px; height: 80px; font-size: 2rem;">
                    <?php if(!empty($user['avatar_url'])): ?>
                        <img src="<?php echo htmlspecialchars($user['avatar_url']); ?>" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%;">
                    <?php else: ?>
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    <?php endif; ?>
                </div>

                <div>
                    <input type="file" name="avatar" accept="image/*" required>
                    <button type="submit" class="btn" style="width: auto; background: #6c757d; margin-top: 5px;">
                        <i class="fas fa-upload"></i> Upload Picture
                    </button>
                </div>
            </form>
        </div>
    </main>
    
    <script src="js/main.js"></script>
    <script>
        // Handle password change form
        document.getElementById('change-password-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                showAlert('New passwords do not match!', 'error');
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
                    showAlert('Password changed successfully!', 'success');
                    this.reset();
                } else {
                    showAlert('Error: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred while changing password.', 'error');
            });
        });
    </script>
</body>
</html>
