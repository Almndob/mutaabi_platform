<?php
require_once 'config.php';
require_once 'auth_check.php';

// Handle chat requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'send_message':
            handle_send_message();
            break;
        default:
            send_json_response(['success' => false, 'message' => 'Invalid action']);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'get_messages':
            handle_get_messages();
            break;
        default:
            send_json_response(['success' => false, 'message' => 'Invalid action']);
    }
}

function handle_send_message() {
    global $pdo;
    
    $sender_id = get_current_user_id();
    $receiver_id = intval($_POST['receiver_id'] ?? 0);
    $message_content = sanitize_input($_POST['message'] ?? '');
    
    // Validate input
    if (empty($message_content)) {
        send_json_response(['success' => false, 'message' => 'Message content is required']);
    }
    
    if ($receiver_id <= 0) {
        send_json_response(['success' => false, 'message' => 'Invalid receiver']);
    }
    
    if ($sender_id == $receiver_id) {
        send_json_response(['success' => false, 'message' => 'Cannot send message to yourself']);
    }
    
    try {
        // Verify that the receiver exists and the users are allowed to communicate
        if (!can_users_communicate($sender_id, $receiver_id)) {
            send_json_response(['success' => false, 'message' => 'You are not authorized to send messages to this user']);
        }
        
        $attachment_url = null;
        
        // Handle file attachment if present
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $upload_result = handle_file_upload($_FILES['attachment'], 'chat_attachments');
            if ($upload_result['success']) {
                $attachment_url = $upload_result['file_url'];
            } else {
                send_json_response(['success' => false, 'message' => 'File upload failed: ' . $upload_result['message']]);
            }
        }
        
        // Insert message into database
        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, message_content, attachment_url) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$sender_id, $receiver_id, $message_content, $attachment_url]);
        
        $message_id = $pdo->lastInsertId();
        
        send_json_response([
            'success' => true, 
            'message' => 'Message sent successfully',
            'message_id' => $message_id
        ]);
        
    } catch (PDOException $e) {
        error_log("Send message error: " . $e->getMessage());
        send_json_response(['success' => false, 'message' => 'Database error occurred']);
    }
}

function handle_get_messages() {
    global $pdo;
    
    $current_user_id = get_current_user_id();
    $other_user_id = intval($_GET['receiver_id'] ?? 0);
    
    if ($other_user_id <= 0) {
        send_json_response(['success' => false, 'message' => 'Invalid user ID']);
    }
    
    try {
        // Verify that the users are allowed to communicate
        if (!can_users_communicate($current_user_id, $other_user_id)) {
            send_json_response(['success' => false, 'message' => 'You are not authorized to view messages with this user']);
        }
        
        // Get messages between the two users
        $stmt = $pdo->prepare("
            SELECT m.message_id, m.sender_id, m.receiver_id, m.message_content, 
                   m.attachment_url, m.timestamp, u.full_name as sender_name
            FROM messages m
            JOIN users u ON m.sender_id = u.user_id
            WHERE (m.sender_id = ? AND m.receiver_id = ?) 
               OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.timestamp ASC
        ");
        $stmt->execute([$current_user_id, $other_user_id, $other_user_id, $current_user_id]);
        $messages = $stmt->fetchAll();
        
        send_json_response([
            'success' => true,
            'messages' => $messages
        ]);
        
    } catch (PDOException $e) {
        error_log("Get messages error: " . $e->getMessage());
        send_json_response(['success' => false, 'message' => 'Database error occurred']);
    }
}

function can_users_communicate($user1_id, $user2_id) {
    global $pdo;
    
    try {
        // Get user roles
        $stmt = $pdo->prepare("SELECT user_id, role FROM users WHERE user_id IN (?, ?)");
        $stmt->execute([$user1_id, $user2_id]);
        $users = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        if (count($users) !== 2) {
            return false; // One or both users don't exist
        }
        
        $user1_role = $users[$user1_id];
        $user2_role = $users[$user2_id];
        
        // Admin can communicate with anyone
        if ($user1_role === 'admin' || $user2_role === 'admin') {
            return true;
        }
        
        // Check if trainee and supervisor are linked
        if (($user1_role === 'trainee' && $user2_role === 'supervisor') || 
            ($user1_role === 'supervisor' && $user2_role === 'trainee')) {
            
            $trainee_id = ($user1_role === 'trainee') ? $user1_id : $user2_id;
            $supervisor_id = ($user1_role === 'supervisor') ? $user1_id : $user2_id;
            
            // Check if they are linked in trainees_supervisors table
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM trainees_supervisors 
                WHERE trainee_id = ? AND supervisor_id = ?
            ");
            $stmt->execute([$trainee_id, $supervisor_id]);
            return $stmt->fetchColumn() > 0;
        }
        
        return false; // Other combinations are not allowed
        
    } catch (PDOException $e) {
        error_log("Communication check error: " . $e->getMessage());
        return false;
    }
}

function handle_file_upload($file, $subfolder = '') {
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File size exceeds maximum allowed size'];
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

// Function to get chat participants for a user
function get_chat_participants($user_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user_role = $stmt->fetchColumn();
        
        if ($user_role === 'trainee') {
            // Get supervisor(s) for this trainee
            $stmt = $pdo->prepare("
                SELECT u.user_id, u.full_name, u.avatar_url
                FROM users u
                JOIN trainees_supervisors ts ON u.user_id = ts.supervisor_id
                WHERE ts.trainee_id = ?
            ");
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
            
        } elseif ($user_role === 'supervisor') {
            // Get trainees for this supervisor
            $stmt = $pdo->prepare("
                SELECT u.user_id, u.full_name, u.avatar_url
                FROM users u
                JOIN trainees_supervisors ts ON u.user_id = ts.trainee_id
                WHERE ts.supervisor_id = ?
            ");
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
            
        } elseif ($user_role === 'admin') {
            // Admin can chat with everyone
            $stmt = $pdo->prepare("
                SELECT user_id, full_name, avatar_url
                FROM users
                WHERE user_id != ? AND role IN ('trainee', 'supervisor')
                ORDER BY full_name
            ");
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
        }
        
        return [];
        
    } catch (PDOException $e) {
        error_log("Get chat participants error: " . $e->getMessage());
        return [];
    }
}
?>
