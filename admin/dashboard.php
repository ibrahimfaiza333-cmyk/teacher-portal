<?php
// admin/dashboard.php
require_once '../config/constants.php';
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(ROLE_ADMIN);

$pdo = getDB();

$totalTeachers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher'")->fetchColumn();
$totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalClasses  = $pdo->query("SELECT COUNT(*) FROM classes WHERE is_active=1")->fetchColumn();
$pendingLeaves = $pdo->query("SELECT COUNT(*) FROM leave_applications WHERE status='pending'")->fetchColumn();

$recentUsers = $pdo->query(
    "SELECT name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5"
)->fetchAll();

$recentNotices = $pdo->query(
    "SELECT n.title, u.name AS posted_by, n.created_at
     FROM notices n JOIN users u ON n.posted_by = u.id
     ORDER BY n.created_at DESC LIMIT 5"
)->fetchAll();

include '../includes/header.php';
?>

<h4 class="mb-4"><i class="bi bi-speedometer2"></i> Admin Dashboard</h4>

<!-- Stats Cards -->
<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card text-white bg-primary">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div><h5 class="card-title">Teachers</h5><h2><?= $totalTeachers ?></h2></div>
        <i class="bi bi-person-badge fs-1 opacity-50"></i>
      </div>
      <div class="card-footer"><a href="users.php?role=teacher" class="text-white">View All</a></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card text-white bg-success">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div><h5 class="card-title">Students</h5><h2><?= $totalStudents ?></h2></div>
        <i class="bi bi-people fs-1 opacity-50"></i>
      </div>
      <div class="card-footer"><a href="users.php?role=student" class="text-white">View All</a></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card text-white bg-info">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div><h5 class="card-title">Classes</h5><h2><?= $totalClasses ?></h2></div>
        <i class="bi bi-journal-bookmark fs-1 opacity-50"></i>
      </div>
      <div class="card-footer"><a href="classes.php" class="text-white">View All</a></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card text-white bg-warning">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div><h5 class="card-title">Pending Leaves</h5><h2><?= $pendingLeaves ?></h2></div>
        <i class="bi bi-calendar-check fs-1 opacity-50"></i>
      </div>
      <div class="card-footer"><a href="leave.php" class="text-white">Review</a></div>
    </div>
  </div>
</div>

<!-- Recent Users + Notices -->
<div class="row">
  <div class="col-md-6">
    <div class="card mb-4">
      <div class="card-header"><strong>Recent Registrations</strong></div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0">
          <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr></thead>
          <tbody>
            <?php foreach ($recentUsers as $u): ?>
              <tr>
                <td><?= clean($u['name']) ?></td>
                <td><?= clean($u['email']) ?></td>
                <td><span class="badge bg-secondary"><?= $u['role'] ?></span></td>
                <td><?= formatDate($u['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between">
        <strong>Recent Notices</strong>
        <a href="notices.php" class="btn btn-sm btn-primary">Post Notice</a>
      </div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0">
          <thead class="table-light"><tr><th>Title</th><th>Posted By</th><th>Date</th></tr></thead>
          <tbody>
            <?php foreach ($recentNotices as $n): ?>
              <tr>
                <td><?= clean($n['title']) ?></td>
                <td><?= clean($n['posted_by']) ?></td>
                <td><?= formatDate($n['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>