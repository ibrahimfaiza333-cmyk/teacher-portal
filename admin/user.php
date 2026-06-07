<?php
// admin/users.php — Create, list, and manage users
require_once '../config/constants.php';
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireRole(ROLE_ADMIN);

$pdo   = getDB();
$error = '';

// Handle create user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'create') {
        $name     = trim($_POST['name']     ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');
        $role     = $_POST['role'] ?? '';

        if (!$name || !$email || !$password || !in_array($role, ['admin','teacher','student'])) {
            $error = 'All fields are required.';
        } else {
            try {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
                $stmt->execute([$name, $email, $hash, $role]);
                $userId = $pdo->lastInsertId();

                // Create role-specific record
                if ($role === 'teacher') {
                    $pdo->prepare("INSERT INTO teachers (user_id,department) VALUES (?,?)")
                        ->execute([$userId, $_POST['department'] ?? 'General']);
                } elseif ($role === 'student') {
                    $pdo->prepare("INSERT INTO students (user_id,roll_number,section,semester) VALUES (?,?,?,?)")
                        ->execute([$userId, $_POST['roll_number'] ?? '', $_POST['section'] ?? '', $_POST['semester'] ?? 1]);
                }
                redirectWithSuccess('users.php', 'User created successfully!');
            } catch (PDOException $e) {
                $error = $e->getCode() === '23000' ? 'Email already exists.' : $e->getMessage();
            }
        }
    }

    if ($_POST['action'] === 'toggle') {
        $uid = (int)$_POST['user_id'];
        $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id=?")->execute([$uid]);
        redirectWithSuccess('users.php', 'User status updated.');
    }

    if ($_POST['action'] === 'delete') {
        $uid = (int)$_POST['user_id'];
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
        redirectWithSuccess('users.php', 'User deleted.');
    }
}

// Fetch users
$roleFilter = $_GET['role'] ?? '';
$search     = trim($_GET['search'] ?? '');
$sql = "SELECT u.*, t.department, s.roll_number
        FROM users u
        LEFT JOIN teachers t ON u.id = t.user_id
        LEFT JOIN students s ON u.id = s.user_id
        WHERE 1=1";
$params = [];
if ($roleFilter) { $sql .= " AND u.role = ?"; $params[] = $roleFilter; }
if ($search)     { $sql .= " AND (u.name LIKE ? OR u.email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$sql .= " ORDER BY u.created_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$users = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4><i class="bi bi-people"></i> User Management</h4>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
    <i class="bi bi-plus-circle"></i> Add User
  </button>
</div>

<!-- Filter Bar -->
<form method="GET" class="row g-2 mb-3">
  <div class="col-md-4">
    <input type="text" name="search" class="form-control" placeholder="Search name or email…"
           value="<?= clean($search) ?>">
  </div>
  <div class="col-md-3">
    <select name="role" class="form-select">
      <option value="">All Roles</option>
      <option value="admin"   <?= $roleFilter==='admin'   ?'selected':'' ?>>Admin</option>
      <option value="teacher" <?= $roleFilter==='teacher' ?'selected':'' ?>>Teacher</option>
      <option value="student" <?= $roleFilter==='student' ?'selected':'' ?>>Student</option>
    </select>
  </div>
  <div class="col-md-2">
    <button class="btn btn-outline-secondary w-100">Filter</button>
  </div>
</form>

<?php if ($error): ?><div class="alert alert-danger"><?= clean($error) ?></div><?php endif; ?>

<!-- Users Table -->
<div class="card">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead class="table-dark">
        <tr><th>Name</th><th>Email</th><th>Role</th><th>Extra Info</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= clean($u['name']) ?></td>
            <td><?= clean($u['email']) ?></td>
            <td><span class="badge bg-primary"><?= $u['role'] ?></span></td>
            <td>
              <?php if ($u['role']==='teacher') echo 'Dept: '.clean($u['department']??''); ?>
              <?php if ($u['role']==='student') echo 'Roll: '.clean($u['roll_number']??''); ?>
            </td>
            <td>
              <span class="badge bg-<?= $u['is_active'] ? 'success' : 'secondary' ?>">
                <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td>
              <form method="POST" class="d-inline">
                <input type="hidden" name="action"  value="toggle">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button class="btn btn-sm btn-outline-warning"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
              </form>
              <form method="POST" class="d-inline"
                    onsubmit="return confirm('Delete this user permanently?')">
                <input type="hidden" name="action"  value="delete">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="action" value="create">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title">Add New User</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required minlength="6"></div>
          <div class="mb-3"><label class="form-label">Role</label>
            <select name="role" class="form-select" id="roleSelect" required>
              <option value="">Select…</option>
              <option value="admin">Admin</option>
              <option value="teacher">Teacher</option>
              <option value="student">Student</option>
            </select>
          </div>
          <!-- Teacher fields -->
          <div id="teacherFields" style="display:none">
            <div class="mb-3"><label class="form-label">Department</label>
              <input type="text" name="department" class="form-control"></div>
          </div>
          <!-- Student fields -->
          <div id="studentFields" style="display:none">
            <div class="mb-3"><label class="form-label">Roll Number</label>
              <input type="text" name="roll_number" class="form-control"></div>
            <div class="row">
              <div class="col"><label class="form-label">Section</label>
                <input type="text" name="section" class="form-control"></div>
              <div class="col"><label class="form-label">Semester</label>
                <input type="number" name="semester" class="form-control" min="1" max="8" value="1"></div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Create User</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('roleSelect').addEventListener('change', function() {
  document.getElementById('teacherFields').style.display = this.value==='teacher' ? 'block' : 'none';
  document.getElementById('studentFields').style.display = this.value==='student' ? 'block' : 'none';
});
</script>

<?php include '../includes/footer.php'; ?>