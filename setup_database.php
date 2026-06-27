<?php
require_once 'includes/config.php';

// Create database and tables
try {
    // Read and execute the database schema
    $schema = file_get_contents('../database_schema.sql');
    
    // Split the schema into individual statements
    $statements = array_filter(array_map('trim', explode(';', $schema)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    
    echo "Database tables created successfully!\n";
    
    // Insert sample data
    
    // 1. Create admin user
    $admin_password = hash_password('admin123');
    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, email, password, role) 
        VALUES ('System Administrator', 'admin@mutaabi.com', ?, 'admin')
    ");
    $stmt->execute([$admin_password]);
    $admin_id = $pdo->lastInsertId();
    echo "Admin user created (email: admin@mutaabi.com, password: admin123)\n";
    
    // 2. Create supervisor
    $supervisor_password = hash_password('supervisor123');
    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, email, password, role, position) 
        VALUES ('Dr. Sarah Johnson', 'supervisor@mutaabi.com', ?, 'supervisor', 'Senior Training Supervisor')
    ");
    $stmt->execute([$supervisor_password]);
    $supervisor_id = $pdo->lastInsertId();
    echo "Supervisor user created (email: supervisor@mutaabi.com, password: supervisor123)\n";
    
    // 3. Create trainee
    $trainee_password = hash_password('trainee123');
    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, email, password, role, university_id, training_entity) 
        VALUES ('Fatema Ahmed', 'trainee@mutaabi.com', ?, 'trainee', '202102401', 'Ministry of Education')
    ");
    $stmt->execute([$trainee_password]);
    $trainee_id = $pdo->lastInsertId();
    echo "Trainee user created (email: trainee@mutaabi.com, password: trainee123)\n";
    
    // 4. Link trainee to supervisor
    $stmt = $pdo->prepare("
        INSERT INTO trainees_supervisors (trainee_id, supervisor_id) 
        VALUES (?, ?)
    ");
    $stmt->execute([$trainee_id, $supervisor_id]);
    echo "Trainee linked to supervisor\n";
    
    // 5. Create sample messages
    $messages = [
        [
            'sender_id' => $supervisor_id,
            'receiver_id' => $trainee_id,
            'message_content' => 'Welcome to your field training! I\'m excited to work with you this semester.'
        ],
        [
            'sender_id' => $trainee_id,
            'receiver_id' => $supervisor_id,
            'message_content' => 'Thank you! I\'m looking forward to learning and contributing to the team.'
        ],
        [
            'sender_id' => $supervisor_id,
            'receiver_id' => $trainee_id,
            'message_content' => 'I\'ve assigned you some initial tasks to get started. Please check the tasks section.'
        ]
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO messages (sender_id, receiver_id, message_content) 
        VALUES (?, ?, ?)
    ");
    
    foreach ($messages as $message) {
        $stmt->execute([$message['sender_id'], $message['receiver_id'], $message['message_content']]);
    }
    echo "Sample messages created\n";
    
    // 6. Create sample tasks
    $tasks = [
        'Complete orientation and safety training',
        'Review company policies and procedures',
        'Shadow experienced team members for one week',
        'Attend weekly team meetings',
        'Complete assigned project documentation'
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO tasks (trainee_id, supervisor_id, task_description, status) 
        VALUES (?, ?, ?, ?)
    ");
    
    foreach ($tasks as $index => $task) {
        $status = ($index < 2) ? 'completed' : 'pending'; // Mark first 2 as completed
        $stmt->execute([$trainee_id, $supervisor_id, $task, $status]);
        
        // Set completion date for completed tasks
        if ($status === 'completed') {
            $task_id = $pdo->lastInsertId();
            $pdo->prepare("UPDATE tasks SET completed_at = NOW() WHERE task_id = ?")->execute([$task_id]);
        }
    }
    echo "Sample tasks created\n";
    
    // 7. Create sample report
    $stmt = $pdo->prepare("
        INSERT INTO reports (trainee_id, title, file_url, status, supervisor_comment) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $trainee_id,
        'Monthly Report - January 2025',
        'uploads/reports/sample_report.pdf',
        'approved',
        'Excellent work! Your progress is impressive and your documentation is thorough.'
    ]);
    echo "Sample report created\n";
    
    echo "\nDatabase setup completed successfully!\n";
    echo "\nLogin credentials:\n";
    echo "Admin: admin@mutaabi.com / admin123\n";
    echo "Supervisor: supervisor@mutaabi.com / supervisor123\n";
    echo "Trainee: trainee@mutaabi.com / trainee123\n";
    
} catch (PDOException $e) {
    echo "Error setting up database: " . $e->getMessage() . "\n";
}
?>
