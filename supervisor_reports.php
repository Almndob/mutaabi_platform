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

// Get reports from trainees under this supervisor
$stmt = $pdo->prepare("
    SELECT r.report_id, r.title, r.file_url, r.submission_date, r.status, r.supervisor_comment, u.full_name as trainee_name
    FROM reports r
    JOIN users u ON r.trainee_id = u.user_id
    WHERE r.trainee_id IN (SELECT trainee_id FROM trainees_supervisors WHERE supervisor_id = ?)
    ORDER BY r.submission_date DESC
");
$stmt->execute([$user_id]);
$reports = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainee Reports - Mutaabi Platform</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        #review-modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
}
.modal-content {
    background: #fff;
    margin: 10% auto;
    padding: 20px;
    width: 50%;
    border-radius: 8px;
}

    </style>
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
            <li><a href="supervisor_reports.php" class="active"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="supervisor_tasks.php"><i class="fas fa-tasks"></i> Tasks</a></li>
            <li><a href="supervisor_profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="#" id="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Trainee Reports</h1>
            <p class="page-subtitle">Review and evaluate monthly reports from your trainees.</p>
        </div>
        
        <div class="card">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-history"></i> Reports History</h3>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Trainee</th>
                            <th>Report Title</th>
                            <th>Submission Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reports)): ?>
                        <tr><td colspan="5" class="text-center">No reports have been submitted yet</td></tr>
                        <?php else: ?>
                        <?php foreach ($reports as $report): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($report['trainee_name']); ?></td>
                            <td><?php echo htmlspecialchars($report['title']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($report['submission_date'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo $report['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $report['status'])); ?></span>
                            </td>
                            <td>
                                <a href="<?php echo htmlspecialchars($report['file_url']); ?>" target="_blank" class="btn btn-sm"><i class="fas fa-download"></i> Download</a>
                              <button type="button" 
        class="btn btn-sm btn-secondary review-btn" 
        data-report-id="<?php echo $report['report_id']; ?>" 
        data-comment="<?php echo htmlspecialchars($report['supervisor_comment']); ?>" 
        data-status="<?php echo $report['status']; ?>">
    <i class="fas fa-edit"></i> Review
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

    <!-- Review Modal -->
    <div id="review-modal" class="modal">
        <div class="modal-content">
            <span class="close-button" onclick="closeReviewModal()">&times;</span>
            <h3>Review Report</h3>
            <form id="review-form">
                <input type="hidden" name="action" value="update_report_status">
                <input type="hidden" id="report_id" name="report_id">
                <div class="form-group">
                    <label for="status">Update Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="approved">Approved</option>
                        <option value="needs_revision">Needs Revision</option>
                        <option value="in_review">In Review</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="comment">Comments</label>
                    <textarea id="comment" name="comment" class="form-control" rows="4" placeholder="Provide feedback for the trainee..."></textarea>
                </div>
                <button type="submit" class="btn">Save Review</button>
            </form>
        </div>
    </div>
    
    <script src="js/main.js"></script>
    <script>
       
    const reviewModal = document.getElementById('review-modal');

    // فتح المودال وتعبئة البيانات
    function showReviewModal(reportId, currentComment, currentStatus) {
        document.getElementById('report_id').value = reportId;
        document.getElementById('comment').value = currentComment;
        document.getElementById('status').value = currentStatus;
        reviewModal.style.display = 'block';
    }

    // غلق المودال
    function closeReviewModal() {
        reviewModal.style.display = 'none';
    }

    // ربط أزرار Review بفتح المودال
    document.addEventListener('DOMContentLoaded', function() {
        const reviewButtons = document.querySelectorAll('.review-btn');
        reviewButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                const reportId = this.dataset.reportId;
                const comment = this.dataset.comment;
                const status = this.dataset.status;
                showReviewModal(reportId, comment, status);
            });
        });
    });

    // إرسال بيانات المراجعة عبر AJAX
    document.getElementById('review-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        fetch('includes/reports.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Report status updated successfully!');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(err => {
            console.error('AJAX Error:', err);
            alert('An error occurred. Please try again.');
        });
    });

    // غلق المودال عند الضغط خارج المحتوى
    window.addEventListener('click', function(event) {
        if (event.target === reviewModal) {
            closeReviewModal();
        }
    });

    // غلق المودال عند الضغط على زر X
    const closeButton = reviewModal.querySelector('.close-button');
    if (closeButton) {
        closeButton.addEventListener('click', closeReviewModal);
    }



    </script>
</body>
</html>
