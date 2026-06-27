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

// Get reports
$stmt = $pdo->prepare("
    SELECT report_id, title, file_url, submission_date, status, supervisor_comment 
    FROM reports 
    WHERE trainee_id = ? 
    ORDER BY submission_date DESC
");
$stmt->execute([$user_id]);
$reports = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Mutaabi Platform</title>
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
            <li><a href="trainee_reports.php" class="active"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="trainee_tasks.php"><i class="fas fa-tasks"></i> Tasks</a></li>
            <li><a href="trainee_profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="#" id="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Monthly Reports</h1>
            <p class="page-subtitle">Upload and manage your training reports.</p>
        </div>
        
        <!-- Upload New Report -->
        <div class="card">
            <h3 style="margin-bottom: 20px;">
                <i class="fas fa-upload"></i> Upload New Report
            </h3>
            
            <form id="report-upload-form" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_report">
                
                <div class="form-group">
                    <label for="report-title">Report Title</label>
                    <input type="text" id="report-title" name="title" class="form-control" 
                           placeholder="e.g., Monthly Report - January 2025" required>
                </div>
                
                <div class="form-group">
                    <label for="report-file">Select File (PDF, DOC, DOCX)</label>
                    <input type="file" id="report-file" name="report_file" class="form-control" 
                           accept=".pdf,.doc,.docx" required>
                    <div id="file-info" style="margin-top: 10px; color: #666; font-size: 0.9rem; display: none;"></div>
                </div>
                
                <div class="form-group">
                    <label for="report-notes">Additional Notes (Optional)</label>
                    <textarea id="report-notes" name="notes" class="form-control" rows="3" 
                              placeholder="Any additional information about this report..."></textarea>
                </div>
                
                <button type="submit" class="btn">
                    <i class="fas fa-upload"></i> Upload Report
                </button>
            </form>
        </div>
        
        <!-- Reports History -->
        <div class="card">
            <h3 style="margin-bottom: 20px;">
                <i class="fas fa-history"></i> Reports History
            </h3>
            
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Submission Date</th>
                            <th>Status</th>
                            <th>Supervisor Comments</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reports)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No reports uploaded yet</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($reports as $index => $report): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($report['title']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($report['submission_date'])); ?></td>
                            <td>
                                <?php
                                $status_class = '';
                                $status_text = '';
                                switch($report['status']) {
                                    case 'approved':
                                        $status_class = 'approved';
                                        $status_text = 'Approved';
                                        break;
                                    case 'needs_revision':
                                        $status_class = 'revision';
                                        $status_text = 'Needs Revision';
                                        break;
                                    case 'in_review':
                                        $status_class = 'pending';
                                        $status_text = 'In Review';
                                        break;
                                    default:
                                        $status_class = 'pending';
                                        $status_text = 'Submitted';
                                }
                                ?>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($report['supervisor_comment']): ?>
                                    <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" 
                                         title="<?php echo htmlspecialchars($report['supervisor_comment']); ?>">
                                        <?php echo htmlspecialchars($report['supervisor_comment']); ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: #999;">No comments yet</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo htmlspecialchars($report['file_url']); ?>" 
                                   target="_blank" class="btn" style="width: auto; padding: 5px 10px; font-size: 0.8rem;">
                                    <i class="fas fa-download"></i> Download
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Report Guidelines -->
        <div class="card">
            <h3 style="margin-bottom: 20px;">
                <i class="fas fa-info-circle"></i> Report Guidelines
            </h3>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                <h4 style="color: #667eea; margin-bottom: 15px;">What to include in your monthly report:</h4>
                <ul style="margin-left: 20px; line-height: 1.6;">
                    <li>Summary of activities completed during the month</li>
                    <li>Skills learned and knowledge gained</li>
                    <li>Challenges faced and how they were addressed</li>
                    <li>Goals for the upcoming month</li>
                    <li>Any feedback or suggestions for improvement</li>
                </ul>
                
                <h4 style="color: #667eea; margin: 20px 0 15px 0;">File Requirements:</h4>
                <ul style="margin-left: 20px; line-height: 1.6;">
                    <li>Accepted formats: PDF, DOC, DOCX</li>
                    <li>Maximum file size: 10MB</li>
                    <li>Use clear and professional formatting</li>
                    <li>Include your name and student ID in the document</li>
                </ul>
            </div>
        </div>
    </main>
    
    <script src="js/main.js"></script>
</body>
</html>
