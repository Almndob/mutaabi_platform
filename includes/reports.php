<?php
require_once 'config.php';
require_once 'auth_check.php';

// Handle report requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'upload_report':
            handle_upload_report();
            break;
        case 'update_report_status':
            handle_update_report_status();
            break;
        default:
            send_json_response(['success' => false, 'message' => 'Invalid action']);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'get_reports':
            handle_get_reports();
            break;
        case 'download_report':
            handle_download_report();
            break;
        default:
            send_json_response(['success' => false, 'message' => 'Invalid action']);
    }
}

function handle_upload_report() {
    global $pdo;
    
    // Only trainees can upload reports
    if (!is_trainee()) {
        send_json_response(['success' => false, 'message' => 'Only trainees can upload reports']);
    }
    
    $trainee_id = get_current_user_id();
    $title = sanitize_input($_POST['title'] ?? '');
    $notes = sanitize_input($_POST['notes'] ?? '');
    
    // Validate input
    if (empty($title)) {
        send_json_response(['success' => false, 'message' => 'Report title is required']);
    }
    
    if (!isset($_FILES['report_file']) || $_FILES['report_file']['error'] !== UPLOAD_ERR_OK) {
        send_json_response(['success' => false, 'message' => 'Please select a file to upload']);
    }
    
    $file = $_FILES['report_file'];
    
    // Validate file type (only documents)
    $allowed_types = ['pdf', 'doc', 'docx'];
    $file_extension = get_file_extension($file['name']);
    
    if (!in_array($file_extension, $allowed_types)) {
        send_json_response(['success' => false, 'message' => 'Only PDF, DOC, and DOCX files are allowed']);
    }
    
    try {
        // Upload file
        $upload_result = handle_file_upload($file, 'reports');
        if (!$upload_result['success']) {
            send_json_response(['success' => false, 'message' => 'File upload failed: ' . $upload_result['message']]);
        }
        
        // Insert report record
        $stmt = $pdo->prepare("
            INSERT INTO reports (trainee_id, title, file_url, status) 
            VALUES (?, ?, ?, 'submitted')
        ");
        $stmt->execute([$trainee_id, $title, $upload_result['file_url']]);
        
        $report_id = $pdo->lastInsertId();
        
        send_json_response([
            'success' => true,
            'message' => 'Report uploaded successfully',
            'report_id' => $report_id
        ]);
        
    } catch (PDOException $e) {
        error_log("Upload report error: " . $e->getMessage());
        send_json_response(['success' => false, 'message' => 'Database error occurred']);
    }
}

function handle_update_report_status() {
    global $pdo;
    
    // Only supervisors and admins can update report status
    if (!is_supervisor() && !is_admin()) {
        send_json_response(['success' => false, 'message' => 'You are not authorized to update report status']);
    }
    
    $report_id = intval($_POST['report_id'] ?? 0);
    $status = sanitize_input($_POST['status'] ?? '');
    $comment = sanitize_input($_POST['comment'] ?? '');
    
    // Validate input
    if ($report_id <= 0) {
        send_json_response(['success' => false, 'message' => 'Invalid report ID']);
    }
    
    $allowed_statuses = ['submitted', 'in_review', 'approved', 'needs_revision'];
    if (!in_array($status, $allowed_statuses)) {
        send_json_response(['success' => false, 'message' => 'Invalid status']);
    }
    
    try {
        // Check if supervisor has access to this report
        if (is_supervisor()) {
            $supervisor_id = get_current_user_id();
            $stmt = $pdo->prepare("
                SELECT r.report_id 
                FROM reports r
                JOIN trainees_supervisors ts ON r.trainee_id = ts.trainee_id
                WHERE r.report_id = ? AND ts.supervisor_id = ?
            ");
            $stmt->execute([$report_id, $supervisor_id]);
            
            if (!$stmt->fetch()) {
                send_json_response(['success' => false, 'message' => 'You are not authorized to update this report']);
            }
        }
        
        // Update report status and comment
        $stmt = $pdo->prepare("
            UPDATE reports 
            SET status = ?, supervisor_comment = ? 
            WHERE report_id = ?
        ");
        $stmt->execute([$status, $comment, $report_id]);
        
        send_json_response([
            'success' => true,
            'message' => 'Report status updated successfully'
        ]);
        
    } catch (PDOException $e) {
        error_log("Update report status error: " . $e->getMessage());
        send_json_response(['success' => false, 'message' => 'Database error occurred']);
    }
}

function handle_get_reports() {
    global $pdo;
    
    $user_id = get_current_user_id();
    $user_role = get_current_user_role();
    
    try {
        if ($user_role === 'trainee') {
            // Get reports for this trainee
            $stmt = $pdo->prepare("
                SELECT report_id, title, file_url, submission_date, status, supervisor_comment
                FROM reports
                WHERE trainee_id = ?
                ORDER BY submission_date DESC
            ");
            $stmt->execute([$user_id]);
            
        } elseif ($user_role === 'supervisor') {
            // Get reports for trainees supervised by this supervisor
            $trainee_id = intval($_GET['trainee_id'] ?? 0);
            
            if ($trainee_id > 0) {
                // Check if supervisor has access to this trainee
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) FROM trainees_supervisors 
                    WHERE trainee_id = ? AND supervisor_id = ?
                ");
                $stmt->execute([$trainee_id, $user_id]);
                
                if ($stmt->fetchColumn() == 0) {
                    send_json_response(['success' => false, 'message' => 'You are not authorized to view reports for this trainee']);
                }
                
                $stmt = $pdo->prepare("
                    SELECT r.report_id, r.title, r.file_url, r.submission_date, r.status, r.supervisor_comment,
                           u.full_name as trainee_name
                    FROM reports r
                    JOIN users u ON r.trainee_id = u.user_id
                    WHERE r.trainee_id = ?
                    ORDER BY r.submission_date DESC
                ");
                $stmt->execute([$trainee_id]);
            } else {
                // Get all reports for all supervised trainees
                $stmt = $pdo->prepare("
                    SELECT r.report_id, r.title, r.file_url, r.submission_date, r.status, r.supervisor_comment,
                           u.full_name as trainee_name, r.trainee_id
                    FROM reports r
                    JOIN users u ON r.trainee_id = u.user_id
                    JOIN trainees_supervisors ts ON r.trainee_id = ts.trainee_id
                    WHERE ts.supervisor_id = ?
                    ORDER BY r.submission_date DESC
                ");
                $stmt->execute([$user_id]);
            }
            
        } elseif ($user_role === 'admin') {
            // Admin can see all reports
            $stmt = $pdo->prepare("
                SELECT r.report_id, r.title, r.file_url, r.submission_date, r.status, r.supervisor_comment,
                       u.full_name as trainee_name, r.trainee_id
                FROM reports r
                JOIN users u ON r.trainee_id = u.user_id
                ORDER BY r.submission_date DESC
            ");
            $stmt->execute();
            
        } else {
            send_json_response(['success' => false, 'message' => 'Invalid user role']);
        }
        
        $reports = $stmt->fetchAll();
        
        send_json_response([
            'success' => true,
            'reports' => $reports
        ]);
        
    } catch (PDOException $e) {
        error_log("Get reports error: " . $e->getMessage());
        send_json_response(['success' => false, 'message' => 'Database error occurred']);
    }
}

function handle_download_report() {
    global $pdo;
    
    $report_id = intval($_GET['report_id'] ?? 0);
    $user_id = get_current_user_id();
    $user_role = get_current_user_role();
    
    if ($report_id <= 0) {
        http_response_code(400);
        die('Invalid report ID');
    }
    
    try {
        // Get report information
        $stmt = $pdo->prepare("
            SELECT r.file_url, r.title, r.trainee_id, u.full_name as trainee_name
            FROM reports r
            JOIN users u ON r.trainee_id = u.user_id
            WHERE r.report_id = ?
        ");
        $stmt->execute([$report_id]);
        $report = $stmt->fetch();
        
        if (!$report) {
            http_response_code(404);
            die('Report not found');
        }
        
        // Check access permissions
        $has_access = false;
        
        if ($user_role === 'admin') {
            $has_access = true;
        } elseif ($user_role === 'trainee' && $report['trainee_id'] == $user_id) {
            $has_access = true;
        } elseif ($user_role === 'supervisor') {
            // Check if supervisor has access to this trainee
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM trainees_supervisors 
                WHERE trainee_id = ? AND supervisor_id = ?
            ");
            $stmt->execute([$report['trainee_id'], $user_id]);
            $has_access = $stmt->fetchColumn() > 0;
        }
        
        if (!$has_access) {
            http_response_code(403);
            die('Access denied');
        }
        
        // Serve file
        $file_path = $report['file_url'];
        if (!file_exists($file_path)) {
            http_response_code(404);
            die('File not found');
        }
        
        $file_extension = get_file_extension($file_path);
        $content_type = get_content_type($file_extension);
        
        header('Content-Type: ' . $content_type);
        header('Content-Disposition: attachment; filename="' . $report['title'] . '.' . $file_extension . '"');
        header('Content-Length: ' . filesize($file_path));
        
        readfile($file_path);
        exit();
        
    } catch (PDOException $e) {
        error_log("Download report error: " . $e->getMessage());
        http_response_code(500);
        die('Database error occurred');
    }
}

function handle_file_upload($file, $subfolder = '') {
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File size exceeds maximum allowed size (' . format_file_size(MAX_FILE_SIZE) . ')'];
    }
    
    if (!is_allowed_file_type($file['name'])) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }
    
    // Create upload directory if it doesn't exist
    $upload_dir = UPLOAD_PATH . ($subfolder ? $subfolder . '/' : '');
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $extension = get_file_extension($file['name']);
    $filename = generate_random_string(16) . '.' . $extension;
    $file_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        return [
            'success' => true,
            'file_url' => $file_path,
            'filename' => $filename
        ];
    } else {
        return ['success' => false, 'message' => 'Failed to save file'];
    }
}

function get_content_type($extension) {
    $content_types = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png'
    ];
    
    return $content_types[$extension] ?? 'application/octet-stream';
}

// Function to get report statistics
function get_report_statistics($user_id = null, $user_role = null) {
    global $pdo;
    
    try {
        if ($user_role === 'trainee') {
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_reports,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_reports,
                    SUM(CASE WHEN status = 'needs_revision' THEN 1 ELSE 0 END) as revision_reports,
                    SUM(CASE WHEN status = 'in_review' THEN 1 ELSE 0 END) as pending_reports
                FROM reports 
                WHERE trainee_id = ?
            ");
            $stmt->execute([$user_id]);
            
        } elseif ($user_role === 'supervisor') {
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_reports,
                    SUM(CASE WHEN r.status = 'approved' THEN 1 ELSE 0 END) as approved_reports,
                    SUM(CASE WHEN r.status = 'needs_revision' THEN 1 ELSE 0 END) as revision_reports,
                    SUM(CASE WHEN r.status = 'in_review' THEN 1 ELSE 0 END) as pending_reports
                FROM reports r
                JOIN trainees_supervisors ts ON r.trainee_id = ts.trainee_id
                WHERE ts.supervisor_id = ?
            ");
            $stmt->execute([$user_id]);
            
        } else {
            // Admin or general statistics
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_reports,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_reports,
                    SUM(CASE WHEN status = 'needs_revision' THEN 1 ELSE 0 END) as revision_reports,
                    SUM(CASE WHEN status = 'in_review' THEN 1 ELSE 0 END) as pending_reports
                FROM reports
            ");
            $stmt->execute();
        }
        
        return $stmt->fetch();
        
    } catch (PDOException $e) {
        error_log("Get report statistics error: " . $e->getMessage());
        return [
            'total_reports' => 0,
            'approved_reports' => 0,
            'revision_reports' => 0,
            'pending_reports' => 0
        ];
    }
}
?>
