<?php
// admin/leave.php
require_once '../config/constants.php';
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(ROLE_ADMIN);

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)$_POST['id'];
    $status = $_POST['status'];
    if (in_array($status, ['approved','rejected'])) {
        $pdo->prepare("UPDATE leave_applications SET status=?, reviewed_by=? WHERE id=?")
            ->execute([$status, currentUserId(), $id]);
        redirectWithSuccess('leave.php', 'Leave application ' . $status . '.');
    }
}

$filter = $_GET['filter'] ?? 'pending';
$stmt   = $pdo->prepare(
    "SELECT l.*, u.name, u.role FROM leave_applications l
     JOIN users u ON l.user_id = u.id
     WHERE l.status = ? ORDER BY l.created_at DESC"
);
$stmt->execute([$filter]);
$applications = $stmt->fetchAll();

include '../includes/header.php';
?>

<h4 class="mb-3"><i class="bi bi-calendar-check"></i> Leave Applications</h4>

<ul class="nav nav-tabs mb-3">
  <?php foreach (['pending','approved','rejected'] as $f): ?>
    <li class="nav-item">
      <a class="nav-link <?= $filter===$f?'active':'' ?>" href="?filter=<?= $f ?>"><?= ucfirst($f) ?></a>
    </li>
  <?php endforeach; ?>
</ul>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead class="table-dark">
        <tr><th>Name</th><th>Role</th><th>From</th><th>To</th><th>Reason</th><th>Status</th>
          <?php if ($filter==='pending'): ?><th>Action</th><?php endif; ?></tr>
      </thead>
      <tbody>
        <?php foreach ($applications as $a): ?>
          <tr>
            <td><?= clean($a['name']) ?></td>
            <td><span class="badge bg-secondary"><?= $a['role'] ?></span></td>
            <td><?= formatDate($a['from_date']) ?></td>
            <td><?= formatDate($a['to_date']) ?></td>
            <td><?= clean(substr($a['reason'],0,60)) ?>…</td>
            <td>
              <span class="badge bg-<?= $a['status']==='approved'?'success':($a['status']==='rejected'?'danger':'warning') ?>">
                <?= $a['status'] ?>
              </span>
            </td>
            <?php if ($filter==='pending'): ?>
              <td>
                <form method="POST" class="d-inline">
                  <input type="hidden" name="id" value="<?= $a['id'] ?>">
                  <button name="status" value="approved" class="btn btn-sm btn-success">Approve</button>
                  <button name="status" value="rejected" class="btn btn-sm btn-danger">Reject</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <?php if (!$applications): ?>
          <tr><td colspan="7" class="text-center text-muted py-3">No <?= $filter ?> applications.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>