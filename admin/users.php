<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$active = 'users.php';
if (is_post()) {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $map = ['approve' => 'active', 'block' => 'blocked', 'unblock' => 'active'];
    $action = $_POST['action'] ?? '';
    if ($id === (int)$user['id']) flash('error', 'You cannot change your own account status.');
    elseif (isset($map[$action])) { q('UPDATE users SET status=? WHERE id=?', [$map[$action], $id]); flash('success', 'User updated.'); }
    redirect('users.php?' . http_build_query(['role' => $_GET['role'] ?? '', 'status' => $_GET['status'] ?? '']));
}
$role = in_array($_GET['role'] ?? '', ['customer', 'pharmacist', 'delivery', 'admin'], true) ? $_GET['role'] : '';
$status = in_array($_GET['status'] ?? '', ['active', 'pending', 'blocked'], true) ? $_GET['status'] : '';
$search = trim($_GET['q'] ?? '');
$where = ['1']; $params = [];
if ($role) { $where[] = 'role=?'; $params[] = $role; }
if ($status) { $where[] = 'status=?'; $params[] = $status; }
if ($search !== '') { $where[] = '(name LIKE ? OR email LIKE ?)'; array_push($params, "%$search%", "%$search%"); }
$users = q('SELECT * FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(status,"pending","active","blocked"), created_at DESC', $params)->fetchAll();
$pageTitle = 'Users';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>Users &amp; Approvals</h1></div>
<form class="card" method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
  <div><label class="muted">Search</label><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Name or email"></div>
  <div><label class="muted">Role</label><select class="form-control" name="role"><option value="">All</option><?php foreach (['customer', 'pharmacist', 'delivery', 'admin'] as $r): ?><option <?= $role === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select></div>
  <div><label class="muted">Status</label><select class="form-control" name="status"><option value="">All</option><?php foreach (['active', 'pending', 'blocked'] as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
  <button class="btn btn-primary">Filter</button>
</form>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr>
      <td><strong><?= e($u['name']) ?></strong></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td>
      <td><span class="badge badge-blue"><?= e(ucfirst($u['role'])) ?></span></td><td><?= status_badge($u['status']) ?></td>
      <td><?= e(date('d M Y', strtotime($u['created_at']))) ?></td>
      <td><?php if ($u['id'] != $user['id']): ?>
        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
          <?php if ($u['status'] === 'pending'): ?><button name="action" value="approve" class="btn btn-success btn-xs">Approve</button><?php endif; ?>
          <?php if ($u['status'] === 'blocked'): ?><button name="action" value="unblock" class="btn btn-outline btn-xs">Unblock</button>
          <?php else: ?><button name="action" value="block" class="btn btn-ghost btn-xs">Block</button><?php endif; ?>
        </form><?php else: ?><small class="muted">You</small><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
