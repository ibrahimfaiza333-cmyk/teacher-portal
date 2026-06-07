<?php
// admin/notices.php
require_once '../config/constants.php';
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(ROLE_ADMIN);

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title']   ?? '');
    $content = trim($_POST['content'] ?? '');
    $target  = $_POST['target'] ?? 'all';

    if ($title && $content) {
        $pdo->prepare("INSERT INTO notices (title,content,posted_by,target) VALUES (?,?,?,?)")
            ->execute([$title, $content, currentUserId(), $target]);
        redirectWithSuccess('notices.php', 'Notice posted successfully!');
    }
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM notices WHERE id=?")->execute([(int)$_GET['delete']]);
    redirectWithSuccess('notices.php', 'Notice deleted.');
}

$notices = $pdo->query(
    "SELECT n.*, u.name AS posted_by_name FROM notices n
     JOIN users u ON n.posted_by = u.id
     ORDER BY n.created_at DESC"
)->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between mb-3">
  <h4><i class="bi bi-megaphone"></i> Notices & Circulars</h4>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#noticeModal">
    <i class="bi bi-plus-circle"></i> Post Notice
  </button>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead class="table-dark">
        <tr><th>Title</th><th>For</th><th>Posted By</th><th>Date</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php foreach ($notices as $n): ?>
          <tr>
            <td><strong><?= clean($n['title']) ?></strong><br>
              <small class="text-muted"><?= clean(substr($n['content'],0,80)) ?>…</small></td>
            <td><span class="badge bg-info"><?= $n['target'] ?></span></td>
            <td><?= clean($n['posted_by_name']) ?></td>
            <td><?= formatDate($n['created_at']) ?></td>
            <td>
              <a href="notices.php?delete=<?= $n['id'] ?>"
                 class="btn btn-sm btn-outline-danger"
                 onclick="return confirm('Delete this notice?')">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal -->
<div class="modal fade" id="noticeModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Post a Notice</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Title</label>
          <input type="text" name="title" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Content</label>
          <textarea name="content" class="form-control" rows="4" required></textarea></div>
        <div class="mb-3"><label class="form-label">Target Audience</label>
          <select name="target" class="form-select">
            <option value="all">Everyone</option>
            <option value="teacher">Teachers Only</option>
            <option value="student">Students Only</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Post</button>
      </div>
    </form>
  </div>
</div>

<?php include '../includes/footer.php'; ?>