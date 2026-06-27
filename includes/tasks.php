<?php
require_once 'config.php';
require_once 'auth_check.php';

// Handle task requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create_task':
            handle_create_task();
            break;
        case 'update_status':
            handle_update_task_status();
            break;
        case 'delete_task':
            handle_delete_task();
            break;
        default:
            send_json_response(['success' => false, 'message' => 'Invalid action']);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'get_tasks':
            handle_get_tasks();
            break;
        default:
            send_json_response(['success' => false, 'message' => 'Invalid action']);
    }
}

function handle_create_task() {
    global $pdo;
    
    // Only supervisors and admins can create tasks
    if (!is_supervisor() && !is_admin()) {
        send_json_response(['success' => false, 'message' => 'You are not authorized to create tasks']);
    }
    
    $supervisor_id = get_current_user_id();
    $trainee_id = intval($_POST['trainee_id'] ?? 0);
    $task_description = sanitize_input($_POST['task_description'] ?? '');
    
    // Validate input
    if ($trainee_id <= 0) {
        send_json_response(['success' => false, 'message' => 'Invalid trainee ID']);
    }
    
    if (empty($task_description)) {
        send_json_response(['success' => false, 'message' => 'Task description is required']);
    }
    
    try {
        // Check if supervisor has access to this trainee (unless admin)
        if (is_supervisor()) {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM trainees_supervisors 
                WHERE trainee_id = ? AND supervisor_id = ?
            ");
            $stmt->execute([$trainee_id, $supervisor_id]);
            
            if ($stmt->fetchColumn() == 0) {
                send_json_response(['success' => false, 'message' => 'You are not authorized to assign tasks to this trainee']);
            }
        }
        
        // Insert task
        $stmt = $pdo->prepare("
            INSERT INTO tasks (trainee_id, supervisor_id, task_description, status) 
            VALUES (?, ?, ?, 'pending')
        ");
        $stmt->execute([$trainee_id, $supervisor_id, $task_description]);
        
        $task_id = $pdo->lastInsertId();
        
        send_json_response([
            'success' => true,
            'message' => 'Task created successfully',
            'task_id' => $task_id
        ]);
        
    } catch (PDOException $e) {
        error_log("Create task error: " . $e->getMessage());
        send_json_response(['success' => false, 'message' => 'Database error occurred']);
    }
}

function handle_update_task_status() {
    global $pdo;
    
    $task_id = intval($_POST['task_id'] ?? 0);
    $status = sanitize_input($_POST['status'] ?? '');
    $user_id = get_current_user_id();
    $user_role = get_current_user_role();
    
    // Validate input
    if ($task_id <= 0) {
        send_json_response(['success' => false, 'message' => 'Invalid task ID']);
    }
    
    $allowed_statuses = ['pending', 'completed'];
    if (!in_array($status, $allowed_statuses)) {
        send_json_response(['success' => false, 'message' => 'Invalid status']);
    }
    
    try {
        // Get task information
        $stmt = $pdo->prepare("
            SELECT trainee_id, supervisor_id, status as current_status 
            FROM tasks 
            WHERE task_id = ?
        ");
        $stmt->execute([$task_id]);
        $task = $stmt->fetch();
        
        if (!$task) {
            send_json_response(['success' => false, 'message' => 'Task not found']);
        }
        
        // Check permissions
        $can_update = false;
        
        if ($user_role === 'admin') {
            $can_update = true;
        } elseif ($user_role === 'trainee' && $task['trainee_id'] == $user_id) {
            $can_update = true;
        } elseif ($user_role === 'supervisor' && $task['supervisor_id'] == $user_id) {
            $can_update = true;
        }
        
        if (!$can_update) {
            send_json_response(['success' => false, 'message' => 'You are not authorized to update this task']);
        }
        
        // Update task status
        $completed_at = ($status === 'completed') ? 'NOW()' : 'NULL';
        
        $stmt = $pdo->prepare("
            UPDATE tasks 
            SET status = ?, completed_at = $completed_at 
            WHERE task_id = ?
        ");
        $stmt->execute([$status, $task_id]);
        
        send_json_response([
            'success' => true,
            'message' => 'Task status updated successfully'
        ]);
        
    } catch (PDOException $e) {
        error_log("Update task status error: " . $e->getMessage());
        send_json_response(['success' => false, 'message' => 'Database error occurred']);
    }
}

function handle_delete_task() {
    global $pdo;
    
    // Only supervisors and admins can delete tasks
    if (!is_supervisor() && !is_admin()) {
        send_json_response(['success' => false, 'message' => 'You are not authorized to delete tasks']);
    }
    
    $task_id = intval($_POST['task_id'] ?? 0);
    $user_id = get_current_user_id();
    
    if ($task_id <= 0) {
        send_json_response(['success' => false, 'message' => 'Invalid task ID']);
    }
    
    try {
        // Check if supervisor owns this task (unless admin)
        if (is_supervisor()) {
            $stmt = $pdo->prepare("SELECT supervisor_id FROM tasks WHERE task_id = ?");
            $stmt->execute([$task_id]);
            $task_supervisor = $stmt->fetchColumn();
            
            if ($task_supervisor != $user_id) {
                send_json_response(['success' => false, 'message' => 'You are not authorized to delete this task']);
            }
        }
        
        // Delete task
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE task_id = ?");
        $stmt->execute([$task_id]);
        
        if ($stmt->rowCount() > 0) {
            send_json_response([
                'success' => true,
                'message' => 'Task deleted successfully'
            ]);
        } else {
            send_json_response(['success' => false, 'message' => 'Task not found']);
        }
        
    } catch (PDOException $e) {
        error_log("Delete task error: " . $e->getMessage());
        send_json_response(['success' => false, 'message' => 'Database error occurred']);
    }
}

function handle_get_tasks() {
    global $pdo;
    
    $user_id = get_current_user_id();
    $user_role = get_current_user_role();
    
    try {
        if ($user_role === 'trainee') {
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
            
        } elseif ($user_role === 'supervisor') {
            // Get tasks for trainees supervised by this supervisor
            $trainee_id = intval($_GET['trainee_id'] ?? 0);
            
            if ($trainee_id > 0) {
                // Check if supervisor has access to this trainee
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) FROM trainees_supervisors 
                    WHERE trainee_id = ? AND supervisor_id = ?
                ");
                $stmt->execute([$trainee_id, $user_id]);
                
                if ($stmt->fetchColumn() == 0) {
                    send_json_response(['success' => false, 'message' => 'You are not authorized to view tasks for this trainee']);
                }
                
                $stmt = $pdo->prepare("
                    SELECT t.task_id, t.task_description, t.status, t.created_at, t.completed_at,
                           u.full_name as trainee_name
                    FROM tasks t
                    JOIN users u ON t.trainee_id = u.user_id
                    WHERE t.trainee_id = ? AND t.supervisor_id = ?
                    ORDER BY t.created_at DESC
                ");
                $stmt->execute([$trainee_id, $user_id]);
            } else {
                // Get all tasks for all supervised trainees
                $stmt = $pdo->prepare("
                    SELECT t.task_id, t.task_description, t.status, t.created_at, t.completed_at,
                           u.full_name as trainee_name, t.trainee_id
                    FROM tasks t
                    JOIN users u ON t.trainee_id = u.user_id
                    JOIN trainees_supervisors ts ON t.trainee_id = ts.trainee_id
                    WHERE ts.supervisor_id = ?
                    ORDER BY t.created_at DESC
                ");
                $stmt->execute([$user_id]);
            }
            
        } elseif ($user_role === 'admin') {
            // Admin can see all tasks
            $stmt = $pdo->prepare("
                SELECT t.task_id, t.task_description, t.status, t.created_at, t.completed_at,
                       u1.full_name as trainee_name, u2.full_name as supervisor_name,
                       t.trainee_id, t.supervisor_id
                FROM tasks t
                JOIN users u1 ON t.trainee_id = u1.user_id
                JOIN users u2 ON t.supervisor_id = u2.user_id
                ORDER BY t.created_at DESC
            ");
            $stmt->execute();
            
        } else {
            send_json_response(['success' => false, 'message' => 'Invalid user role']);
        }
        
        $tasks = $stmt->fetchAll();
        
        send_json_response([
            'success' => true,
            'tasks' => $tasks
        ]);
        
    } catch (PDOException $e) {
        error_log("Get tasks error: " . $e->getMessage());
        send_json_response(['success' => false, 'message' => 'Database error occurred']);
    }
}

// Function to get task statistics
function get_task_statistics($user_id = null, $user_role = null) {
    global $pdo;
    
    try {
        if ($user_role === 'trainee') {
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_tasks,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tasks
                FROM tasks 
                WHERE trainee_id = ?
            ");
            $stmt->execute([$user_id]);
            
        } elseif ($user_role === 'supervisor') {
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_tasks,
                    SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
                    SUM(CASE WHEN t.status = 'pending' THEN 1 ELSE 0 END) as pending_tasks
                FROM tasks t
                JOIN trainees_supervisors ts ON t.trainee_id = ts.trainee_id
                WHERE ts.supervisor_id = ?
            ");
            $stmt->execute([$user_id]);
            
        } else {
            // Admin or general statistics
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_tasks,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tasks
                FROM tasks
            ");
            $stmt->execute();
        }
        
        return $stmt->fetch();
        
    } catch (PDOException $e) {
        error_log("Get task statistics error: " . $e->getMessage());
        return [
            'total_tasks' => 0,
            'completed_tasks' => 0,
            'pending_tasks' => 0
        ];
    }
}

// Function to get tasks for a specific trainee (for supervisors)
function get_trainee_tasks($trainee_id, $supervisor_id = null) {
    global $pdo;
    
    try {
        // If supervisor_id is provided, verify access
        if ($supervisor_id) {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM trainees_supervisors 
                WHERE trainee_id = ? AND supervisor_id = ?
            ");
            $stmt->execute([$trainee_id, $supervisor_id]);
            
            if ($stmt->fetchColumn() == 0) {
                return ['success' => false, 'message' => 'Access denied'];
            }
        }
        
        $stmt = $pdo->prepare("
            SELECT task_id, task_description, status, created_at, completed_at
            FROM tasks
            WHERE trainee_id = ?
            ORDER BY created_at DESC
        ");
        $stmt->execute([$trainee_id]);
        $tasks = $stmt->fetchAll();
        
        return ['success' => true, 'tasks' => $tasks];
        
    } catch (PDOException $e) {
        error_log("Get trainee tasks error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error occurred'];
    }
}

// Function to create multiple tasks at once
function create_multiple_tasks($trainee_id, $supervisor_id, $task_descriptions) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("
            INSERT INTO tasks (trainee_id, supervisor_id, task_description, status) 
            VALUES (?, ?, ?, 'pending')
        ");
        
        $created_tasks = [];
        
        foreach ($task_descriptions as $description) {
            if (!empty(trim($description))) {
                $stmt->execute([$trainee_id, $supervisor_id, trim($description)]);
                $created_tasks[] = $pdo->lastInsertId();
            }
        }
        
        $pdo->commit();
        
        return [
            'success' => true,
            'message' => count($created_tasks) . ' tasks created successfully',
            'task_ids' => $created_tasks
        ];
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Create multiple tasks error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error occurred'];
    }
}
?>
