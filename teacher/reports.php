<?php
// teacher/reports.php — Analytics, charts, PDF download
require_once '../config/constants.php';
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(ROLE_TEACHER);

$pdo       = getDB();
$teacherId = getTeacherIdByUserId(currentUserId());

// Classes
$classStmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id=? AND is_active=1 ORDER BY subject");
$classStmt->execute([$teacherId]);
$classes = $classStmt->fetchAll();

$classId = (int)($_GET['class_id'] ?? ($classes[0]['id'] ?? 0));
$report  = null;

if ($classId) {
    $gradeStmt = $pdo->prepare(
        "SELECT g.*, u.name, s.roll_number
         FROM grades g
         JOIN students s ON g.student_id = s.id
         JOIN users u ON s.user_id = u.id
         WHERE g.class_id = ? AND g.academic_year = ?
         ORDER BY g.percentage DESC"
    );
    $gradeStmt->execute([$classId, CURRENT_YEAR]);
    $gradeData = $gradeStmt->fetchAll();

    if ($gradeData) {
        $percentages = array_column($gradeData, 'percentage');
        $dist = ['A'=>0,'B'=>0,'C'=>0,'D'=>0,'F'=>0];
        foreach ($gradeData as $r) $dist[$r['letter_grade']] = ($dist[$r['letter_grade']] ?? 0) + 1;

        $report = [
            'grades'    => $gradeData,
            'avg'       => round(array_sum($percentages) / count($percentages), 2),
            'highest'   => max($percentages),
            'lowest'    => min($percentages),
            'pass_rate' => round((array_sum(array_map(fn($g)=>$g['letter_grade']!=='F'?1:0, $gradeData)) / count($gradeData)) * 100, 1),
            'dist'      => $dist,
        ];
    }
}

include '../includes/header.php';
?>

<h4 class="mb-3"><i class="bi bi-bar-chart"></i> Class Reports & Analytics</h4>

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
  <?php if ($classId && $report): ?>
    <div class="col-md-2">
      <a href="download_report.php?class_id=<?= $classId ?>" class="btn btn-danger w-100">
        <i class="bi bi-file-earmark-pdf"></i> Download PDF
      </a>
    </div>
  <?php endif; ?>
</form>

<?php if ($report): ?>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
  <?php foreach ([
    ['Average %',  $report['avg'].'%',       'primary'],
    ['Highest',    $report['highest'].'%',    'success'],
    ['Lowest',     $report['lowest'].'%',     'danger'],
    ['Pass Rate',  $report['pass_rate'].'%',  'info'],
  ] as [$label,$val,$color]): ?>
    <div class="col-md-3">
      <div class="card text-white bg-<?= $color ?> text-center">
        <div class="card-body"><h5><?= $label ?></h5><h2><?= $val ?></h2></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Charts -->
<div class="row mb-4">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header"><strong>Grade Distribution</strong></div>
      <div class="card-body"><canvas id="gradeChart"></canvas></div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card">
      <div class="card-header"><strong>Student Performance (%)</strong></div>
      <div class="card-body"><canvas id="perfChart"></canvas></div>
    </div>
  </div>
</div>

<!-- Detailed Results Table -->
<div class="card">
  <div class="card-header"><strong>Detailed Result Sheet</strong></div>
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead class="table-dark">
        <tr><th>#</th><th>Name</th><th>Roll No</th><th>Quiz</th><th>Assignment</th><th>Midterm</th><th>Final</th><th>Total</th><th>%</th><th>Grade</th></tr>
      </thead>
      <tbody>
        <?php foreach ($report['grades'] as $i => $g): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= clean($g['name']) ?></td>
            <td><?= clean($g['roll_number']) ?></td>
            <td><?= $g['quiz_marks'] ?>/<?= $g['quiz_total'] ?></td>
            <td><?= $g['assignment_marks'] ?>/<?= $g['assignment_total'] ?></td>
            <td><?= $g['midterm_marks'] ?>/<?= $g['midterm_total'] ?></td>
            <td><?= $g['final_marks'] ?>/<?= $g['final_total'] ?></td>
            <td><strong><?= $g['total_marks'] ?></strong></td>
            <td><?= $g['percentage'] ?>%</td>
            <td>
              <span class="badge bg-<?= $g['letter_grade']==='A'?'success':($g['letter_grade']==='F'?'danger':'primary') ?>">
                <?= $g['letter_grade'] ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
// Grade distribution pie chart
const dist = <?= json_encode(array_values($report['dist'])) ?>;
new Chart(document.getElementById('gradeChart'), {
  type: 'doughnut',
  data: {
    labels: ['A','B','C','D','F'],
    datasets: [{ data: dist,
      backgroundColor: ['#198754','#0d6efd','#0dcaf0','#ffc107','#dc3545'] }]
  }
});

// Performance bar chart
const names = <?= json_encode(array_column($report['grades'],'name')) ?>;
const pcts  = <?= json_encode(array_map(fn($g)=>(float)$g['percentage'], $report['grades'])) ?>;
new Chart(document.getElementById('perfChart'), {
  type: 'bar',
  data: {
    labels: names,
    datasets: [{
      label: 'Percentage (%)',
      data: pcts,
      backgroundColor: pcts.map(p => p>=85?'#198754':p>=55?'#0d6efd':'#dc3545')
    }]
  },
  options: { scales: { y: { min: 0, max: 100 } } }
});
</script>

<?php else: ?>
  <div class="alert alert-info">No grade data available for this class yet.</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>