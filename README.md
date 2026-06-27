# Mutaabi Platform - Field Training Management System

A comprehensive web platform designed to enhance the quality of field training supervision by providing effective communication tools, task management, and organized report submission and review mechanisms.

## Features

### For Trainees
- **Dashboard**: Overview of training progress, messages, and tasks
- **Chat System**: Real-time communication with field supervisor
- **Report Management**: Upload monthly reports and track their status
- **Task Management**: View assigned tasks and mark them as completed
- **Profile Management**: Update personal information and account settings

### For Supervisors
- **Trainee Management**: Monitor multiple trainees from a centralized dashboard
- **Communication**: Chat with assigned trainees
- **Task Assignment**: Create and assign tasks to trainees
- **Report Review**: Review submitted reports and provide feedback
- **Progress Tracking**: Monitor trainee progress and completion rates

### For Administrators
- **User Management**: Add, edit, and manage user accounts
- **Assignment Management**: Link trainees with supervisors
- **System Overview**: View platform statistics and usage analytics

## Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Styling**: Custom CSS with responsive design
- **Icons**: Font Awesome 6.0

## Installation Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Web browser with JavaScript enabled

## Installation Steps

1. **Extract the project files** to your web server directory (e.g., `htdocs` for XAMPP)

2. **Create a MySQL database** named `mutaabi_platform`

3. **Configure database connection** in `includes/config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'mutaabi_platform');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. **Set up the database** by running:
  
   php setup_database.php
   

5. **Create upload directories** and set proper permissions:
   bash
   mkdir uploads
   mkdir uploads/reports
   mkdir uploads/chat_attachments
   chmod 755 uploads
   chmod 755 uploads/reports
   chmod 755 uploads/chat_attachments
  

6. **Access the platform** through your web browser:
 
   http://localhost/mutaabi_platform/
  

## Default Login Credentials

After running the database setup, you can use these credentials:

### Administrator
- **Email**: admin@mutaabi.com
- **Password**: admin123

### Supervisor
- **Email**: supervisor@mutaabi.com
- **Password**: supervisor123

### Trainee
- **Email**: trainee@mutaabi.com
- **Password**: trainee123

## File Structure

mutaabi_platform/
├── css/
│   └── style.css              # Main stylesheet
├── js/
│   └── main.js               # JavaScript functionality
├── includes/
│   ├── config.php            # Database configuration
│   ├── auth.php              # Authentication handling
│   ├── auth_check.php        # Session validation
│   ├── chat.php              # Chat functionality
│   ├── reports.php           # Report management
│   └── tasks.php             # Task management
├── uploads/                  # File upload directory
├── index.php                 # Login page
├── trainee_dashboard.php     # Trainee dashboard
├── trainee_chat.php          # Trainee chat page
├── trainee_reports.php       # Trainee reports page
├── trainee_tasks.php         # Trainee tasks page
├── trainee_profile.php       # Trainee profile page
├── setup_database.php        # Database setup script
└── README.md                 # This file


## Key Features Implementation

### Authentication System
- Secure password hashing using PHP's `password_hash()`
- Session management with timeout
- Role-based access control (trainee, supervisor, admin)

### Chat System
- AJAX-based messaging for smooth user experience
- File attachment support
- Message history and timestamps
- Real-time message refresh

### Report Management
- File upload with validation (PDF, DOC, DOCX)
- Status tracking (submitted, in review, approved, needs revision)
- Supervisor feedback system
- Download functionality

### Task Management
- Task assignment by supervisors
- Progress tracking with completion status
- Real-time status updates
- Task statistics and analytics

## Security Features

- SQL injection prevention using prepared statements
- XSS protection through input sanitization
- File upload validation and restrictions
- Session security with timeout
- Role-based access control

## Browser Compatibility

- Chrome 70+
- Firefox 65+
- Safari 12+
- Edge 79+

## Responsive Design

The platform is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `includes/config.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **File Upload Issues**
   - Check upload directory permissions
   - Verify PHP upload settings in `php.ini`
   - Ensure sufficient disk space

3. **Session Issues**
   - Check PHP session configuration
   - Verify session directory permissions
   - Clear browser cookies

### Error Logs

Check the following for error information:
- PHP error logs
- Web server error logs
- Browser console for JavaScript errors

## Development Notes

### Database Schema
The platform uses a normalized database structure with the following main tables:
- `users`: User accounts and profiles
- `trainees_supervisors`: Trainee-supervisor relationships
- `messages`: Chat messages
- `reports`: Training reports
- `tasks`: Assigned tasks

### Security Considerations
- All user inputs are sanitized
- File uploads are restricted and validated
- SQL queries use prepared statements
- Sessions have timeout mechanisms

## Future Enhancements

Potential improvements for future versions:
- Real-time notifications
- Email integration
- Mobile application
- Advanced reporting and analytics
- Document versioning
- Calendar integration



## License

This project is developed for educational purposes as part of the College of Computer Science and Engineering curriculum.

---

**Developed by**: Fatema Ahmed (Student ID: 202102401)  
**Supervised by**: Sumyla  
**Institution**: College of Computer Science and Engineering
