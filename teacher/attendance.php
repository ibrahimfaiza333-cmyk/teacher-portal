<?php
// teacher/attendance.php — Mark and view attendance
require_once '../config/constants.php';
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(ROLE_TEACHER);

$pdo       = getDB();
$teacherId = getTeacherIdByUserId(currentUserId());

// Save attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
    $classId   = (int)$_POST['class_id'];
    $date      = $_POST['date'];
    $teacherUid = currentUserId();

    foreach ($_POST['attendance'] as $studentId => $status) {
        $pdo->prepare(
            "INSERT INTO attendance (student_id, class_id, date, status, marked_by)
             VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE status=VALUES(status)"
        )->execute([(int)$studentId, $classId, $date, $status, $teacherUid]);
    }
    redirectWithSuccess('attendance.php?class_id=' . $classId, 'Attendance saved!');
}

// Get teacher's classes
$classStmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id=? AND is_active=1 ORDER BY subject");
$classStmt->execute([$teacherId]);
$classes = $classStmt->fetchAll();

$classId  = (int)($_GET['class_id'] ?? ($classes[0]['id'] ?? 0));
$date     = $_GET['date'] ?? date('Y-m-d');
$students = [];
$existing = [];

if ($classId) {
    $studentStmt = $pdo->prepare(
        "SELECT s.id AS student_id, u.name, s.roll_number
         FROM enrollments e
         JOIN students s ON e.student_id = s.id
         JOIN users u ON s.user_id = u.id
         WHERE e.class_id = ? ORDER BY u.name"
    );
    $studentStmt->execute([$classId]);
    $students = $studentStmt->fetchAll();

    // Load existing attendance for that date
    $attStmt = $pdo->prepare("SELECT student_id, status FROM attendance WHERE class_id=? AND date=?");
    $attStmt->execute([$classId, $date]);
    foreach ($attStmt->fetchAll() as $row) {
        $existing[$row['student_id']] = $row['status'];
    }
}

include '../includes/header.php';
?>

<h4 class="mb-3"><i class="bi bi-calendar3"></i> Mark Attendance</h4>

<!-- Class & Date Selector -->
<form method="GET" class="row g-2 mb-4">
  <div class="col-md-4">
    <select name="class_id" class="form-select" onchange="this.form.submit()">
      <?php foreach ($classes as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $classId==$c['id']?'selected':'' ?>>
          <?= clean($c['subject']) ?> — <?= clean($c['section']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <input type="date" name="date" class="form-control" value="<?= $date ?>" onchange="this.form.submit()">
  </div>
</form>

<?php if ($students): ?>
<form method="POST">
  <input type="hidden" name="class_id" value="<?= $classId ?>">
  <input type="hidden" name="date"     value="<?= $date ?>">

  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <strong>Students — <?= date('d M Y', strtotime($date)) ?></strong>
      <div>
        <button type="button" class="btn btn-sm btn-success me-1"
                onclick="setAll('present')">Mark All Present</button>
        <button type="button" class="btn btn-sm btn-danger"
                onclick="setAll('absent')">Mark All Absent</button>
      </div>
    </div>
    <div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr><th>#</th><th>Name</th><th>Roll No</th><th>Present</th><th>Absent</th><th>Late</th></tr>
        </thead>
        <tbody>
          <?php foreach ($students as $i => $s):
            $status = $existing[$s['student_id']] ?? 'absent'; ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><?= clean($s['name']) ?></td>
              <td><?= clean($s['roll_number']) ?></td>
              <?php foreach (['present','absent','late'] as $opt): ?>
                <td class="text-center">
                  <input type="radio" name="attendance[<?= $s['student_id'] ?>]"
                         value="<?= $opt ?>" class="form-check-input att-radio"
                         <?= $status===$opt?'checked':'' ?> required>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer">
      <button type="submit" class="btn btn-primary">
        <i class="bi bi-save"></i> Save Attendance
      </button>
    </div>
  </div>
</form>

<!-- Monthly Summary -->
<div class="card mt-4">
  <div class="card-header"><strong>Monthly Summary</strong></div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0">
      <thead class="table-light"><tr><th>Name</th><th>Present</th><th>Absent</th><th>Late</th><th>Attendance %</th></tr></thead>
      <tbody>
        <?php foreach ($students as $s):
          $pct = getAttendancePercent($s['student_id'], $classId);
          $badge = $pct >= 75 ? 'success' : ($pct >= 50 ? 'warning' : 'danger'); ?>
          <tr>
            <td><?= clean($s['name']) ?></td>
            <?php
            $sumStmt = $pdo->prepare(
                "SELECT status, COUNT(*) c FROM attendance WHERE student_id=? AND class_id=? GROUP BY status"
            );
            $sumStmt->execute([$s['student_id'], $classId]);
            $counts = ['present'=>0,'absent'=>0,'late'=>0];
            foreach ($sumStmt->fetchAll() as $row) $counts[$row['status']] = $row['c'];
            ?>
            <td><?= $counts['present'] ?></td>
            <td><?= $counts['absent']  ?></td>
            <td><?= $counts['late']    ?></td>
            <td><span class="badge bg-<?= $badge ?>"><?= $pct ?>%</span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php else: ?>
  <div class="alert alert-info">No students enrolled in this class.</div>
<?php endif; ?>

<script>
function setAll(val) {
  document.querySelectorAll('.att-radio[value="'+val+'"]').forEach(r => r.checked = true);
}
</script>

<?php include '../includes/footer.php'; ?>