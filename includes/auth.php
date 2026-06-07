<?php
// includes/auth.php — Session start, login, logout, role guards

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ── Login ─────────────────────────────────────────────── */
function login(string $email, string $password): array {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_email']= $user['email'];
        return ['success' => true, 'role' => $user['role']];
    }
    return ['success' => false, 'message' => 'Invalid email or password.'];
}

/* ── Logout ─────────────────────────────────────────────── */
function logout(): void {
    session_unset();
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

/* ── Guards ─────────────────────────────────────────────── */
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . 'index.php?error=Please+log+in');
        exit;
    }
}

function requireRole(string ...$roles): void {
    requireLogin();
    if (!in_array($_SESSION['user_role'], $roles, true)) {
        header('Location: ' . BASE_URL . 'index.php?error=Access+denied');
        exit;
    }
}

/* ── Helpers ─────────────────────────────────────────────── */
function isLoggedIn(): bool  { return !empty($_SESSION['user_id']); }
function currentUserId(): int    { return (int)$_SESSION['user_id'];   }
function currentUserRole(): string { return $_SESSION['user_role'] ?? ''; }
function currentUserName(): string { return $_SESSION['user_name'] ?? ''; }

function getTeacherIdByUserId(int $userId): ?int {
    $stmt = getDB()->prepare("SELECT id FROM teachers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ? (int)$row['id'] : null;
}

function getStudentIdByUserId(int $userId): ?int {
    $stmt = getDB()->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ? (int)$row['id'] : null;
}
?>