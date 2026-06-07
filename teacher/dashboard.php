<?php
// teacher/dashboard.php
require_once '../config/constants.php';
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(ROLE_TEACHER);

$pdo       = getDB();
$teacherId = getTeacherIdByUserId(currentUserId());

$totalClasses   = $pdo->prepare("SELECT COUNT(*) FROM classes WHERE teacher_id=? AND is_active=1");
$totalClasses->execute([$teacherId]);
$totalClasses = $totalClasses->fetchColumn();

$totalStudents = $pdo->prepare(
    "SELECT COUNT(DISTINCT e.student_id) FROM enrollments e
     JOIN classes c ON e.class_id = c.id WHERE c.teacher_id = ?"
);
$totalStudents->execute([$teacherId]);
$totalStudents = $totalStudents->fetchColumn();

$pendingAssignments = $pdo->prepare(
    "SELECT COUNT(*) FROM assignments WHERE teacher_id=? AND deadline >= NOW()"
);
$pendingAssignments->execute([$teacherId]);
$pendingAssignments = $pendingAssignments->fetchColumn();

// My classes
$classes = $pdo->prepare(
    "SELECT c.*, COUNT(e.student_id) AS student_count
     FROM classes c LEFT JOIN enrollments e ON c.id = e.class_id
     WHERE c.teacher_id = ? AND c.is_active = 1
     GROUP BY c.id ORDER BY c.subject"
);
$classes->execute([$teacherId]);
$classes = $classes->fetchAll();

// Today's timetable
$day      = date('l');
$schedule = $pdo->prepare(
    "SELECT t.*, c.subject, c.room, c.section
     FROM timetable t JOIN classes c ON t.class_id = c.id
     WHERE c.teacher_id = ? AND t.day = ? ORDER BY t.start_time"
);
$schedule->execute([$teacherId, $day]);
$schedule = $schedule->fetchAll();

include '../includes/header.php';
?>

<h4 class="mb-4"><i class="bi bi-speedometer2"></i> Teacher Dashboard — Welcome, <?= clean(currentUserName()) ?>!</h4>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card text-white bg-primary">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div><h5>My Classes</h5><h2><?= $totalClasses ?></h2></div>
        <i class="bi bi-journal-bookmark fs-1 opacity-50"></i>
      </div>
      <div class="card-footer"><a href="classes.php" class="text-white">View Classes</a></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-white bg-success">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div><h5>Total Students</h5><h2><?= $totalStudents ?></h2></div>
        <i class="bi bi-people fs-1 opacity-50"></i>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-white bg-warning">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div><h5>Active Assignments</h5><h2><?= $pendingAssignments ?></h2></div>
        <i class="bi bi-file-earmark-text fs-1 opacity-50"></i>
      </div>
      <div class="card-footer"><a href="assignments.php" class="text-white">View Assignments</a></div>
    </div>
  </div>
</div>

<!-- Today's Schedule -->
<div class="row">
  <div class="col-md-5">
    <div class="card mb-4">
      <div class="card-header"><strong><i class="bi bi-calendar3"></i> Today's Schedule (<?= $day ?>)</strong></div>
      <div class="card-body p-0">
        <?php if ($schedule): ?>
          <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>Time</th><th>Subject</th><th>Room</th></tr></thead>
            <tbody>
              <?php foreach ($schedule as $s): ?>
                <tr>
                  <td><?= substr($s['start_time'],0,5) ?> – <?= substr($s['end_time'],0,5) ?></td>
                  <td><?= clean($s['subject']) ?> (<?= clean($s['section']) ?>)</td>
                  <td><?= clean($s['room']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p class="text-muted text-center py-3">No classes scheduled today.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- My Classes -->
  <div class="col-md-7">
    <div class="card mb-4">
      <div class="card-header"><strong><i class="bi bi-journal-bookmark"></i> My Classes</strong></div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0">
          <thead class="table-light"><tr><th>Subject</th><th>Code</th><th>Section</th><th>Students</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($classes as $c): ?>
              <tr>
                <td><?= clean($c['subject']) ?></td>
                <td><?= clean($c['subject_code']) ?></td>
                <td><?= clean($c['section']) ?></td>
                <td><?= $c['student_count'] ?></td>
                <td>
                  <a href="attendance.php?class_id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary">Attendance</a>
                  <a href="grades.php?class_id=<?= $c['id'] ?>"     class="btn btn-sm btn-outline-success">Grades</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>