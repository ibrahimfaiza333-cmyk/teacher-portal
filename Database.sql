-- ============================================================
--  Teacher Portal Website — MySQL Database Schema
--  Run this file in phpMyAdmin or via: mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS teacher_portal;
USE teacher_portal;

-- ----------------------------
-- USERS (shared login table)
-- ----------------------------
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,          -- bcrypt hash
    role        ENUM('admin','teacher','student') NOT NULL DEFAULT 'student',
    phone       VARCHAR(20),
    address     TEXT,
    profile_pic VARCHAR(255) DEFAULT 'default.png',
    is_active   TINYINT(1) DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------
-- TEACHERS
-- ----------------------------
CREATE TABLE teachers (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL UNIQUE,
    employee_id  VARCHAR(50) UNIQUE,
    department   VARCHAR(100),
    designation  VARCHAR(100) DEFAULT 'Lecturer',
    qualification VARCHAR(200),
    joining_date DATE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ----------------------------
-- STUDENTS
-- ----------------------------
CREATE TABLE students (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,
    roll_number     VARCHAR(50) UNIQUE,
    section         VARCHAR(10),
    semester        INT DEFAULT 1,
    enrollment_date DATE,
    gpa             DECIMAL(3,2) DEFAULT 0.00,
    fee_status      ENUM('paid','unpaid','partial') DEFAULT 'unpaid',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ----------------------------
-- CLASSES
-- ----------------------------
CREATE TABLE classes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    subject      VARCHAR(150) NOT NULL,
    subject_code VARCHAR(50)  NOT NULL,
    teacher_id   INT NOT NULL,
    section      VARCHAR(10),
    semester     INT,
    room         VARCHAR(50),
    academic_year VARCHAR(20) NOT NULL,
    is_active    TINYINT(1) DEFAULT 1,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);

-- ----------------------------
-- CLASS ENROLLMENTS (student ↔ class)
-- ----------------------------
CREATE TABLE enrollments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id   INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (student_id, class_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id)   REFERENCES classes(id)  ON DELETE CASCADE
);

-- ----------------------------
-- TIMETABLE
-- ----------------------------
CREATE TABLE timetable (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    class_id   INT NOT NULL,
    day        ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
    start_time TIME NOT NULL,
    end_time   TIME NOT NULL,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
);

-- ----------------------------
-- ATTENDANCE
-- ----------------------------
CREATE TABLE attendance (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id   INT NOT NULL,
    date       DATE NOT NULL,
    status     ENUM('present','absent','late') DEFAULT 'absent',
    marked_by  INT NOT NULL,                   -- teacher user_id
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_attendance (student_id, class_id, date),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id)   REFERENCES classes(id)  ON DELETE CASCADE
);

-- ----------------------------
-- GRADES
-- ----------------------------
CREATE TABLE grades (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    student_id      INT NOT NULL,
    class_id        INT NOT NULL,
    quiz_marks      DECIMAL(5,2) DEFAULT 0,
    quiz_total      DECIMAL(5,2) DEFAULT 20,
    assignment_marks DECIMAL(5,2) DEFAULT 0,
    assignment_total DECIMAL(5,2) DEFAULT 20,
    midterm_marks   DECIMAL(5,2) DEFAULT 0,
    midterm_total   DECIMAL(5,2) DEFAULT 30,
    final_marks     DECIMAL(5,2) DEFAULT 0,
    final_total     DECIMAL(5,2) DEFAULT 50,
    total_marks     DECIMAL(5,2) DEFAULT 0,    -- auto-calculated
    percentage      DECIMAL(5,2) DEFAULT 0,    -- auto-calculated
    letter_grade    VARCHAR(5)   DEFAULT 'N/A',
    academic_year   VARCHAR(20)  NOT NULL,
    remarks         TEXT,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_grade (student_id, class_id, academic_year),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id)   REFERENCES classes(id)  ON DELETE CASCADE
);

-- ----------------------------
-- ASSIGNMENTS
-- ----------------------------
CREATE TABLE assignments (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    class_id     INT NOT NULL,
    teacher_id   INT NOT NULL,
    title        VARCHAR(200) NOT NULL,
    description  TEXT,
    file_path    VARCHAR(255),
    total_marks  DECIMAL(5,2) DEFAULT 10,
    deadline     DATETIME NOT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id)   REFERENCES classes(id)   ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id)  ON DELETE CASCADE
);

-- ----------------------------
-- ASSIGNMENT SUBMISSIONS
-- ----------------------------
CREATE TABLE submissions (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    student_id    INT NOT NULL,
    file_path     VARCHAR(255),
    submitted_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    marks         DECIMAL(5,2) DEFAULT NULL,
    feedback      TEXT,
    status        ENUM('submitted','graded','late') DEFAULT 'submitted',
    UNIQUE KEY unique_submission (assignment_id, student_id),
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id)    REFERENCES students(id)    ON DELETE CASCADE
);

-- ----------------------------
-- NOTICES
-- ----------------------------
CREATE TABLE notices (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(200) NOT NULL,
    content    TEXT NOT NULL,
    posted_by  INT NOT NULL,               -- user_id
    target     ENUM('all','teacher','student') DEFAULT 'all',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES users(id)
);

-- ----------------------------
-- LEAVE APPLICATIONS
-- ----------------------------
CREATE TABLE leave_applications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    from_date   DATE NOT NULL,
    to_date     DATE NOT NULL,
    reason      TEXT NOT NULL,
    status      ENUM('pending','approved','rejected') DEFAULT 'pending',
    reviewed_by INT DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id)
);

-- ----------------------------
-- SEED: Default admin account
-- password: admin123  (bcrypt hash)
-- ----------------------------
INSERT INTO users (name, email, password, role) VALUES
('Admin', 'admin@teacherportal.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');