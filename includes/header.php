<!-- includes/header.php -->
<?php require_once __DIR__ . '/auth.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Portal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>">
      <i class="bi bi-mortarboard-fill"></i> Teacher Portal
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <?php if (isLoggedIn()): ?>
        <ul class="navbar-nav me-auto">

          <?php if (currentUserRole() === ROLE_ADMIN): ?>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/users.php"><i class="bi bi-people"></i> Users</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/classes.php"><i class="bi bi-journal-bookmark"></i> Classes</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/notices.php"><i class="bi bi-megaphone"></i> Notices</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/leave.php"><i class="bi bi-calendar-check"></i> Leave</a></li>

          <?php elseif (currentUserRole() === ROLE_TEACHER): ?>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>teacher/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>teacher/classes.php"><i class="bi bi-journal-bookmark"></i> Classes</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>teacher/attendance.php"><i class="bi bi-calendar3"></i> Attendance</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>teacher/grades.php"><i class="bi bi-pencil-square"></i> Grades</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>teacher/assignments.php"><i class="bi bi-file-earmark-text"></i> Assignments</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>teacher/reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>teacher/leave.php"><i class="bi bi-calendar-check"></i> Leave</a></li>

          <?php elseif (currentUserRole() === ROLE_STUDENT): ?>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>student/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>student/attendance.php"><i class="bi bi-calendar3"></i> Attendance</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>student/grades.php"><i class="bi bi-award"></i> Grades</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>student/assignments.php"><i class="bi bi-file-earmark-text"></i> Assignments</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>student/notices.php"><i class="bi bi-megaphone"></i> Notices</a></li>
          <?php endif; ?>

        </ul>
        <ul class="navbar-nav ms-auto">
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle"></i> <?= htmlspecialchars(currentUserName()) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= BASE_URL ?>profile.php"><i class="bi bi-person"></i> Profile</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
          </li>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container-fluid mt-3">
<?php
// Flash messages
if (!empty($_SESSION['success'])): ?>
  <div class="alert alert-success alert-dismissible fade show">
    <?= htmlspecialchars($_SESSION['success']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php unset($_SESSION['success']); endif;

if (!empty($_SESSION['error'])): ?>
  <div class="alert alert-danger alert-dismissible fade show">
    <?= htmlspecialchars($_SESSION['error']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php unset($_SESSION['error']); endif; ?>
