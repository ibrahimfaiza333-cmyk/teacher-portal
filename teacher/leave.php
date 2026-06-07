<?php
// teacher/leave.php
require_once '../config/constants.php';
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(ROLE_TEACHER);

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $from   = $_POST['from_date'];
    $to     = $_POST['to_date'];
    $reason = trim($_POST['reason']);
    if ($from && $to && $reason) {
        $pdo->prepare("INSERT INTO leave_applications (user_id,from_date,to_date,reason) VALUES (?,?,?,?)")
            ->execute([currentUserId(), $from, $to, $reason]);
        redirectWithSuccess('leave.php', 'Leave application submitted!');
    }
}

$myLeaves = $pdo->prepare(
    "SELECT * FROM leave_applications WHERE user_id=? ORDER BY created_at DESC"
);
$myLeaves->execute([currentUserId()]);
$myLeaves = $myLeaves->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between mb-3">
  <h4><i class="bi bi-calendar-check"></i> Leave Applications</h4>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#leaveModal">
    <i class="bi bi-plus-circle"></i> Apply for Leave
  </button>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead class="table-dark">
        <tr><th>From</th><th>To</th><th>Reason</th><th>Status</th><th>Applied On</th></tr>
      </thead>
      <tbody>
        <?php foreach ($myLeaves as $l): ?>
          <tr>
            <td><?= formatDate($l['from_date']) ?></td>
            <td><?= formatDate($l['to_date']) ?></td>
            <td><?= clean(substr($l['reason'],0,60)) ?>…</td>
            <td>
              <span class="badge bg-<?= $l['status']==='approved'?'success':($l['status']==='rejected'?'danger':'warning') ?>">
                <?= ucfirst($l['status']) ?>
              </span>
            </td>
            <td><?= formatDate($l['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$myLeaves): ?>
          <tr><td colspan="5" class="text-center text-muted py-3">No leave applications yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Apply Modal -->
<div class="modal fade" id="leaveModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Apply for Leave</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col mb-3"><label class="form-label">From Date</label>
            <input type="date" name="from_date" class="form-control" required></div>
          <div class="col mb-3"><label class="form-label">To Date</label>
            <input type="date" name="to_date" class="form-control" required></div>
        </div>
        <div class="mb-3"><label class="form-label">Reason</label>
          <textarea name="reason" class="form-control" rows="4" required></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Submit Application</button>
      </div>
    </form>
  </div>
</div>

<?php include '../includes/footer.php'; ?>