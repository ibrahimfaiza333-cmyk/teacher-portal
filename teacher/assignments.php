<?php
// teacher/assignments.php — Post assignments and grade submissions
require_once '../config/constants.php';
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(ROLE_TEACHER);

$pdo       = getDB();
$teacherId = getTeacherIdByUserId(currentUserId());

// Post new assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'create') {
        $classId     = (int)$_POST['class_id'];
        $title       = trim($_POST['title']);
        $description = trim($_POST['description']);
        $deadline    = $_POST['deadline'];
        $totalMarks  = (float)$_POST['total_marks'];
        $filePath    = null;

        if (!empty($_FILES['file']['name'])) {
            $filePath = uploadFile($_FILES['file'], ASSIGNMENT_DIR, array_merge(ALLOWED_DOC, ALLOWED_IMG));
        }

        $pdo->prepare(
            "INSERT INTO assignments (class_id,teacher_id,title,description,file_path,total_marks,deadline)
             VALUES (?,?,?,?,?,?,?)"
        )->execute([$classId, $teacherId, $title, $description, $filePath, $totalMarks, $deadline]);
        redirectWithSuccess('assignments.php', 'Assignment posted!');
    }

    if ($_POST['action'] === 'grade_submission') {
        $subId    = (int)$_POST['submission_id'];
        $marks    = (float)$_POST['marks'];
        $feedback = trim($_POST['feedback']);
        $pdo->prepare(
            "UPDATE submissions SET marks=?, feedback=?, status='graded' WHERE id=?"
        )->execute([$marks, $feedback, $subId]);
        redirectWithSuccess('assignments.php?view=' . $_POST['assignment_id'], 'Submission graded!');
    }
}

// View submissions for an assignment
$viewId      = (int)($_GET['view'] ?? 0);
$submissions = [];
$assignment  = null;
if ($viewId) {
    $assignment = $pdo->prepare("SELECT * FROM assignments WHERE id=? AND teacher_id=?");
    $assignment->execute([$viewId, $teacherId]);
    $assignment = $assignment->fetch();

    if ($assignment) {
        $subStmt = $pdo->prepare(
            "SELECT sub.*, u.name, s.roll_number FROM submissions sub
             JOIN students s ON sub.student_id = s.id
             JOIN users u ON s.user_id = u.id
             WHERE sub.assignment_id = ? ORDER BY sub.submitted_at"
        );
        $subStmt->execute([$viewId]);
        $submissions = $subStmt->fetchAll();
    }
}

// List assignments
$assignStmt = $pdo->prepare(
    "SELECT a.*, c.subject, c.section,
            COUNT(sub.id) AS submission_count
     FROM assignments a
     JOIN classes c ON a.class_id = c.id
     LEFT JOIN submissions sub ON a.id = sub.assignment_id
     WHERE a.teacher_id = ?
     GROUP BY a.id ORDER BY a.deadline DESC"
);
$assignStmt->execute([$teacherId]);
$assignments = $assignStmt->fetchAll();

// Classes for form
$classStmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id=? AND is_active=1 ORDER BY subject");
$classStmt->execute([$teacherId]);
$classes = $classStmt->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between mb-3">
  <h4><i class="bi bi-file-earmark-text"></i> Assignments</h4>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignModal">
    <i class="bi bi-plus-circle"></i> Post Assignment
  </button>
</div>

<?php if ($viewId && $assignment): ?>
  <!-- Submissions view -->
  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between">
      <strong><?= clean($assignment['title']) ?></strong>
      <a href="assignments.php" class="btn btn-sm btn-outline-secondary">← Back</a>
    </div>
    <div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead class="table-dark">
          <tr><th>Student</th><th>Roll No</th><th>Submitted</th><th>Status</th><th>Marks/<?= $assignment['total_marks'] ?></th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($submissions as $sub): ?>
            <tr>
              <td><?= clean($sub['name']) ?></td>
              <td><?= clean($sub['roll_number']) ?></td>
              <td><?= formatDate($sub['submitted_at']) ?></td>
              <td><span class="badge bg-<?= $sub['status']==='graded'?'success':'warning' ?>"><?= $sub['status'] ?></span></td>
              <td><?= $sub['marks'] ?? '–' ?></td>
              <td>
                <button class="btn btn-sm btn-outline-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#gradeModal<?= $sub['id'] ?>">Grade</button>

                <!-- Grade Modal -->
                <div class="modal fade" id="gradeModal<?= $sub['id'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <form method="POST" class="modal-content">
                      <input type="hidden" name="action"        value="grade_submission">
                      <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">
                      <input type="hidden" name="assignment_id" value="<?= $viewId ?>">
                      <div class="modal-header"><h5 class="modal-title">Grade Submission</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                      <div class="modal-body">
                        <p><strong>Student:</strong> <?= clean($sub['name']) ?></p>
                        <?php if ($sub['file_path']): ?>
                          <p><a href="<?= BASE_URL ?>uploads/assignments/<?= $sub['file_path'] ?>" target="_blank">View Submission File</a></p>
                        <?php endif; ?>
                        <div class="mb-3"><label class="form-label">Marks (out of <?= $assignment['total_marks'] ?>)</label>
                          <input type="number" name="marks" class="form-control" step="0.5"
                                 min="0" max="<?= $assignment['total_marks'] ?>"
                                 value="<?= $sub['marks'] ?? '' ?>" required></div>
                        <div class="mb-3"><label class="form-label">Feedback</label>
                          <textarea name="feedback" class="form-control" rows="3"><?= clean($sub['feedback']??'') ?></textarea></div>
                      </div>
                      <div class="modal-footer">
                        <button type="submit" class="btn btn-success">Save Grade</button>
                      </div>
                    </form>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$submissions): ?>
            <tr><td colspan="6" class="text-center text-muted py-3">No submissions yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<!-- Assignment List -->
<div class="card">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead class="table-dark">
        <tr><th>Title</th><th>Class</th><th>Deadline</th><th>Total Marks</th><th>Submissions</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php foreach ($assignments as $a): ?>
          <tr>
            <td><strong><?= clean($a['title']) ?></strong></td>
            <td><?= clean($a['subject']) ?> (<?= clean($a['section']) ?>)</td>
            <td class="<?= strtotime($a['deadline']) < time() ? 'text-danger' : '' ?>">
              <?= date('d M Y H:i', strtotime($a['deadline'])) ?></td>
            <td><?= $a['total_marks'] ?></td>
            <td><span class="badge bg-info"><?= $a['submission_count'] ?></span></td>
            <td>
              <a href="assignments.php?view=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary">View Submissions</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Post Assignment Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form method="POST" enctype="multipart/form-data" class="modal-content">
      <input type="hidden" name="action" value="create">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Post New Assignment</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-6 mb-3"><label class="form-label">Class</label>
            <select name="class_id" class="form-select" required>
              <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>"><?= clean($c['subject']) ?> — <?= clean($c['section']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6 mb-3"><label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required></div>
        </div>
        <div class="mb-3"><label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3"></textarea></div>
        <div class="row">
          <div class="col-md-6 mb-3"><label class="form-label">Deadline</label>
            <input type="datetime-local" name="deadline" class="form-control" required></div>
          <div class="col-md-3 mb-3"><label class="form-label">Total Marks</label>
            <input type="number" name="total_marks" class="form-control" value="10" min="1"></div>
          <div class="col-md-3 mb-3"><label class="form-label">Attachment (optional)</label>
            <input type="file" name="file" class="form-control"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Post Assignment</button>
      </div>
    </form>
  </div>
</div>

<?php include '../includes/footer.php'; ?>