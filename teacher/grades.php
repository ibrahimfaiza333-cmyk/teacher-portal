<?php
// teacher/grades.php — Enter and update student grades
require_once '../config/constants.php';
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(ROLE_TEACHER);

$pdo       = getDB();
$teacherId = getTeacherIdByUserId(currentUserId());

// Save grades
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $classId = (int)$_POST['class_id'];
    $year    = $_POST['academic_year'] ?? CURRENT_YEAR;

    foreach ($_POST['grades'] as $studentId => $m) {
        saveGrade((int)$studentId, $classId, [
            'quiz'             => (float)$m['quiz'],
            'quiz_total'       => (float)($m['quiz_total'] ?? 20),
            'assignment'       => (float)$m['assignment'],
            'assignment_total' => (float)($m['assignment_total'] ?? 20),
            'midterm'          => (float)$m['midterm'],
            'midterm_total'    => (float)($m['midterm_total'] ?? 30),
            'final'            => (float)$m['final'],
            'final_total'      => (float)($m['final_total'] ?? 50),
        ], $year);
    }
    redirectWithSuccess('grades.php?class_id=' . $classId, 'Grades saved successfully!');
}

// Classes
$classStmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id=? AND is_active=1 ORDER BY subject");
$classStmt->execute([$teacherId]);
$classes = $classStmt->fetchAll();

$classId  = (int)($_GET['class_id'] ?? ($classes[0]['id'] ?? 0));
$students = [];
$gradeMap = [];

if ($classId) {
    $s = $pdo->prepare(
        "SELECT s.id AS student_id, u.name, s.roll_number
         FROM enrollments e
         JOIN students s ON e.student_id = s.id
         JOIN users u ON s.user_id = u.id
         WHERE e.class_id = ? ORDER BY u.name"
    );
    $s->execute([$classId]);
    $students = $s->fetchAll();

    $g = $pdo->prepare(
        "SELECT * FROM grades WHERE class_id = ? AND academic_year = ?"
    );
    $g->execute([$classId, CURRENT_YEAR]);
    foreach ($g->fetchAll() as $row) {
        $gradeMap[$row['student_id']] = $row;
    }
}

include '../includes/header.php';
?>

<h4 class="mb-3"><i class="bi bi-pencil-square"></i> Grade Entry</h4>

<!-- Class Selector -->
<form method="GET" class="row g-2 mb-4">
  <div class="col-md-4">
    <select name="class_id" class="form-select" onchange="this.form.submit()">
      <?php foreach ($classes as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $classId==$c['id']?'selected':'' ?>>
          <?= clean($c['subject']) ?> (<?= clean($c['subject_code']) ?>) — <?= clean($c['section']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
</form>

<?php if ($students): ?>
<form method="POST">
  <input type="hidden" name="class_id"     value="<?= $classId ?>">
  <input type="hidden" name="academic_year" value="<?= CURRENT_YEAR ?>">

  <div class="card">
    <div class="card-header">
      <strong>Marks Entry</strong>
      <span class="text-muted ms-2">Academic Year: <?= CURRENT_YEAR ?></span>
    </div>
    <div class="card-body p-0" style="overflow-x:auto">
      <table class="table table-bordered table-sm mb-0">
        <thead class="table-dark">
          <tr>
            <th rowspan="2">Name</th>
            <th rowspan="2">Roll No</th>
            <th colspan="2" class="text-center">Quiz (20)</th>
            <th colspan="2" class="text-center">Assignment (20)</th>
            <th colspan="2" class="text-center">Mid (30)</th>
            <th colspan="2" class="text-center">Final (50)</th>
            <th rowspan="2">Total</th>
            <th rowspan="2">%</th>
            <th rowspan="2">Grade</th>
          </tr>
          <tr>
            <th>Obt</th><th>Max</th>
            <th>Obt</th><th>Max</th>
            <th>Obt</th><th>Max</th>
            <th>Obt</th><th>Max</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $s):
            $g  = $gradeMap[$s['student_id']] ?? [];
            $id = $s['student_id']; ?>
            <tr>
              <td><?= clean($s['name']) ?></td>
              <td><?= clean($s['roll_number']) ?></td>

              <?php foreach ([
                  ['quiz','quiz_total',20],
                  ['assignment_marks','assignment_total',20],
                  ['midterm_marks','midterm_total',30],
                  ['final_marks','final_total',50],
              ] as [$obtKey, $totKey, $default]):
                $fieldBase = str_replace('_marks','', $obtKey); ?>
                <td>
                  <input type="number" step="0.5" min="0"
                         name="grades[<?= $id ?>][<?= $fieldBase ?>]"
                         class="form-control form-control-sm grade-input"
                         style="width:70px"
                         value="<?= $g[$obtKey] ?? 0 ?>"
                         max="<?= $g[$totKey] ?? $default ?>">
                </td>
                <td>
                  <input type="number" step="1" min="1"
                         name="grades[<?= $id ?>][<?= $fieldBase ?>_total]"
                         class="form-control form-control-sm"
                         style="width:60px"
                         value="<?= $g[$totKey] ?? $default ?>">
                </td>
              <?php endforeach; ?>

              <td class="fw-bold total-cell">
                <?= isset($g['total_marks']) ? number_format($g['total_marks'],1) : '–' ?>
              </td>
              <td><?= isset($g['percentage']) ? $g['percentage'].'%' : '–' ?></td>
              <td>
                <span class="badge bg-<?= isset($g['letter_grade']) ? (
                  $g['letter_grade']==='A' ? 'success' :
                  ($g['letter_grade']==='B' ? 'primary' :
                  ($g['letter_grade']==='C' ? 'info' :
                  ($g['letter_grade']==='D' ? 'warning' : 'danger')))) : 'secondary' ?>">
                  <?= $g['letter_grade'] ?? 'N/A' ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer">
      <button type="submit" class="btn btn-success">
        <i class="bi bi-save"></i> Save All Grades
      </button>
    </div>
  </div>
</form>
<?php else: ?>
  <div class="alert alert-info">No students enrolled in this class.</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>