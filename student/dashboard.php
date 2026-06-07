<?php
// student/dashboard.php
require_once '../config/constants.php';
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(ROLE_STUDENT);

$pdo       = getDB();
$studentId = getStudentIdByUserId(currentUserId());

// Student info
$info = $pdo->prepare("SELECT s.*, u.name, u.email FROM students s JOIN users u ON s.user_id=u.id WHERE s.id=?");
$info->execute([$studentId]);
$info = $info->fetch();

// Enrolled classes
$classes = $pdo->prepare(
    "SELECT c.*, u.name AS teacher_name
     FROM enrollments e
     JOIN classes c ON e.class_id = c.id
     JOIN teachers t ON c.teacher_id = t.id
     JOIN users u ON t.user_id = u.id
     WHERE e.student_id = ? AND c.is_active = 1"
);
$classes->execute([$studentId]);
$classes = $classes->fetchAll();

// My grades summary
$grades = $pdo->prepare(
    "SELECT g.*, c.subject, c.subject_code
     FROM grades g JOIN classes c ON g.class_id = c.id
     WHERE g.student_id = ? AND g.academic_year = ?"
);
$grades->execute([$studentId, CURRENT_YEAR]);
$grades = $grades->fetchAll();

// Pending assignments
$pending = $pdo->prepare(
    "SELECT a.title, a.deadline, c.subject
     FROM assignments a
     JOIN classes c ON a.class_id = c.id
     JOIN enrollments e ON e.class_id = c.id
     LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
     WHERE e.student_id = ? AND a.deadline > NOW() AND s.id IS NULL
     ORDER BY a.deadline ASC LIMIT 5"
);
$pending->execute([$studentId, $studentId]);
$pending = $pending->fetchAll();

// Recent notices
$notices = $pdo->query(
    "SELECT * FROM notices WHERE target IN ('all','student') ORDER BY created_at DESC LIMIT 5"
)->fetchAll();

include '../includes/header.php';
?>

<h4 class="mb-4">Welcome, <?= clean($info['name']) ?>!
  <small class="text-muted fs-6">Roll: <?= clean($info['roll_number']??'N/A') ?> | GPA: <?= $info['gpa'] ?></small>
</h4>

<!-- Quick Stats -->
<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card text-white bg-primary text-center">
      <div class="card-body"><h5>Enrolled Classes</h5><h2><?= count($classes) ?></h2></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card text-white bg-success text-center">
      <div class="card-body"><h5>Subjects Graded</h5><h2><?= count($grades) ?></h2></div>
    </div>
  </div>
  <div class="col-md-3">
    <?php
    $overallPct = count($grades)
        ? round(array_sum(array_column($grades,'percentage')) / count($grades), 1)
        : 0; ?>
    <div class="card text-white bg-info text-center">
      <div class="card-body"><h5>Overall Average</h5><h2><?= $overallPct ?>%</h2></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card text-white bg-warning text-center">
      <div class="card-body"><h5>Pending Assignments</h5><h2><?= count($pending) ?></h2></div>
    </div>
  </div>
</div>

<div class="row">
  <!-- My Classes -->
  <div class="col-md-6">
    <div class="card mb-4">
      <div class="card-header"><strong>My Classes</strong></div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0">
          <thead class="table-light"><tr><th>Subject</th><th>Teacher</th><th>Attendance</th></tr></thead>
          <tbody>
            <?php foreach ($classes as $c):
              $att = getAttendancePercent($studentId, $c['id']);
              $badge = $att >= 75 ? 'success' : ($att >= 50 ? 'warning' : 'danger'); ?>
              <tr>
                <td><?= clean($c['subject']) ?></td>
                <td><?= clean($c['teacher_name']) ?></td>
                <td><span class="badge bg-<?= $badge ?>"><?= $att ?>%</span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Recent Grades -->
  <div class="col-md-6">
    <div class="card mb-4">
      <div class="card-header"><strong>My Grades</strong></div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0">
          <thead class="table-light"><tr><th>Subject</th><th>Total</th><th>%</th><th>Grade</th></tr></thead>
          <tbody>
            <?php foreach ($grades as $g): ?>
              <tr>
                <td><?= clean($g['subject']) ?></td>
                <td><?= $g['total_marks'] ?></td>
                <td><?= $g['percentage'] ?>%</td>
                <td><span class="badge bg-<?= $g['letter_grade']==='A'?'success':($g['letter_grade']==='F'?'danger':'primary') ?>">
                  <?= $g['letter_grade'] ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Pending Assignments -->
  <div class="col-md-6">
    <div class="card mb-4">
      <div class="card-header"><strong>Upcoming Assignment Deadlines</strong></div>
      <ul class="list-group list-group-flush">
        <?php foreach ($pending as $a): ?>
          <li class="list-group-item d-flex justify-content-between">
            <span><?= clean($a['title']) ?> <small class="text-muted">(<?= clean($a['subject']) ?>)</small></span>
            <span class="text-danger small"><?= date('d M', strtotime($a['deadline'])) ?></span>
          </li>
        <?php endforeach; ?>
        <?php if (!$pending): ?>
          <li class="list-group-item text-muted text-center">No pending assignments!</li>
        <?php endif; ?>
      </ul>
    </div>
  </div>

  <!-- Notices -->
  <div class="col-md-6">
    <div class="card mb-4">
      <div class="card-header"><strong>Recent Notices</strong></div>
      <ul class="list-group list-group-flush">
        <?php foreach ($notices as $n): ?>
          <li class="list-group-item">
            <strong><?= clean($n['title']) ?></strong>
            <br><small class="text-muted"><?= formatDate($n['created_at']) ?></small>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>