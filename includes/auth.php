<?php
require_once 'config.php';

// Handle authentication requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'login':
            handle_login();
            break;
        case 'logout':
            handle_logout();
            break;
        default:
            send_json_response(['success' => false, 'message' => 'Invalid action']);
    }
}

function handle_login() {
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validate input
    if (empty($email) || empty($password)) {
        send_json_response(['success' => false, 'message' => 'Email and password are required']);
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        send_json_response(['success' => false, 'message' => 'Invalid email format']);
    }
    
    global $pdo;
    
    try {
        // Get user from database
        $stmt = $pdo->prepare("SELECT user_id, full_name, email, password, role FROM users WHERE email = ? ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            send_json_response(['success' => false, 'message' => 'Invalid email or password']);
        }
        
        // Verify password
        if (!verify_password($password, $user['password'])) {
            send_json_response(['success' => false, 'message' => 'Invalid email or password']);
        }
        
        // Update last login
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        
        // Set session variables
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['last_activity'] = time();
        
        // Prepare user data for response (without password)
        $user_data = [
            'user_id' => $user['user_id'],
            'name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role']
        ];
        
        send_json_response(['success' => true, 'message' => 'Login successful', 'user' => $user_data]);
        
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        send_json_response(['success' => false, 'message' => 'Database error occurred']);
    }
}

function handle_logout() {
    // Clear session
    session_unset();
    session_destroy();
    
    send_json_response(['success' => true, 'message' => 'Logout successful']);
}

// Function to register new user (for admin use)
function register_user($full_name, $email, $password, $role, $additional_data = []) {
    global $pdo;
    
    // Validate input
    if (empty($full_name) || empty($email) || empty($password) || empty($role)) {
        return ['success' => false, 'message' => 'All fields are required'];
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid email format'];
    }
    
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long'];
    }
    
    if (!in_array($role, ['trainee', 'supervisor', 'admin'])) {
        return ['success' => false, 'message' => 'Invalid role'];
    }
    
    try {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email already exists'];
        }
        
        // Hash password
        $hashed_password = hash_password($password);
        
        // Prepare SQL based on role
        $sql = "INSERT INTO users (full_name, email, password, role";
        $values = [$full_name, $email, $hashed_password, $role];
        
        // Add role-specific fields
        if ($role === 'trainee' && isset($additional_data['university_id'])) {
            $sql .= ", university_id";
            $values[] = $additional_data['university_id'];
        }
        
        if ($role === 'trainee' && isset($additional_data['training_entity'])) {
            $sql .= ", training_entity";
            $values[] = $additional_data['training_entity'];
        }
        
        if ($role === 'supervisor' && isset($additional_data['position'])) {
            $sql .= ", position";
            $values[] = $additional_data['position'];
        }
        
        $sql .= ") VALUES (" . str_repeat('?,', count($values) - 1) . "?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        
        $user_id = $pdo->lastInsertId();
        
        return ['success' => true, 'message' => 'User registered successfully', 'user_id' => $user_id];
        
    } catch (PDOException $e) {
        error_log("Registration error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error occurred'];
    }
}

// Function to change password
function change_password($user_id, $current_password, $new_password) {
    global $pdo;
    
    // Validate input
    if (empty($current_password) || empty($new_password)) {
        return ['success' => false, 'message' => 'Current and new passwords are required'];
    }
    
    if (strlen($new_password) < PASSWORD_MIN_LENGTH) {
        return ['success' => false, 'message' => 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long'];
    }
    
    try {
        // Get current password hash
        $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        // Verify current password
        if (!verify_password($current_password, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        // Hash new password
        $new_hashed_password = hash_password($new_password);
        
        // Update password
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $stmt->execute([$new_hashed_password, $user_id]);
        
        return ['success' => true, 'message' => 'Password changed successfully'];
        
    } catch (PDOException $e) {
        error_log("Password change error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error occurred'];
    }
}
?>
