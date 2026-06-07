<?php
// config/constants.php

define('BASE_URL', 'http://localhost:8000/');
define('UPLOAD_DIR',     __DIR__ . '/../uploads/');
define('PROFILE_DIR',    UPLOAD_DIR . 'profiles/');
define('ASSIGNMENT_DIR', UPLOAD_DIR . 'assignments/');
define('ALLOWED_IMG',    ['image/jpeg', 'image/png', 'image/gif']);
define('ALLOWED_DOC',    ['application/pdf', 'application/msword',
                           'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                           'application/zip']);
define('MAX_FILE_SIZE',  5 * 1024 * 1024); // 5 MB

// Roles
define('ROLE_ADMIN',   'admin');
define('ROLE_TEACHER', 'teacher');
define('ROLE_STUDENT', 'student');

// Academic year helper
define('CURRENT_YEAR', '2024-2025');

// Grade boundaries
function calculateLetterGrade(float $percentage): string {
    if ($percentage >= 85) return 'A';
    if ($percentage >= 70) return 'B';
    if ($percentage >= 55) return 'C';
    if ($percentage >= 40) return 'D';
    return 'F';
}
?>