<?php
require_once __DIR__ . '/includes/auth.php';
$supplier = require_login();
$db = get_db();
$sid = $supplier['id'];

$saved = false;
$error = null;
$table_missing = false;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $role      = $_POST['role'] ?? 'member';
        if (!in_array($role, ['owner', 'admin', 'member'], true)) {
            $role = 'member';
        }

        if ($full_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid name and email.';
        } else {
            $ins = $db->prepare('INSERT INTO supplier_users (supplier_id, full_name, email, role, status) VALUES (?, ?, ?, ?, "invited")');
            $ins->execute([$sid, $full_name, $email, $role]);
            $saved = true;
        }
    }

    $stmt = $db->prepare('SELECT * FROM supplier_users WHERE supplier_id = ? ORDER BY created_at DESC');
    $stmt->execute([$sid]);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "doesn't exist") !== false || strpos($e->getMessage(), 'Base table or view not found') !== false) {
        $table_missing = true;
        $users = [];
    } else {
        throw $e;
    }
}

$page = 'profile';
$title = 'Account & Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="tabs">
  <a href="profile.php">Company profile</a>
  <a href="eligibility_documents.php">Eligibility documents</a>
  <a href="users_access.php" class="active">Users &amp; access</a>
  <a href="notifications.php">Notifications</a>
</div>

<?php if ($table_missing): ?>
  <div class="error-box">
    This feature needs one extra table in your database. In phpMyAdmin, import <strong>additional_tables.sql</strong> the same way you imported <strong>schema.sql</strong>, then refresh this page.
  </div>
<?php else: ?>

<div class="two-col">
  <div class="card">
    <h3>People with access</h3>
    <p class="muted">Everyone below can sign in and act on behalf of this supplier account.</p>

    <table>
      <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr>
      <tr>
        <td><?= e($supplier['business_name']) ?> (you)</td>
        <td><?= e($supplier['work_email']) ?></td>
        <td>Owner</td>
        <td><span class="badge verified">Active</span></td>
      </tr>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['full_name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><?= ucfirst($u['role']) ?></td>
          <td><span class="badge <?= $u['status'] === 'active' ? 'verified' : 'closing_soon' ?>"><?= ucfirst($u['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="card">
    <h3>Invite a user</h3>
    <?php if ($saved): ?><div class="success-box">Invitation added.</div><?php endif; ?>
    <?php if ($error): ?><div class="error-box"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <label>Full name</label>
      <input type="text" name="full_name" placeholder="e.g. Maria Santos" required>

      <label>Email</label>
      <input type="email" name="email" placeholder="colleague@yourcompany.com" required>

      <label>Role</label>
      <select name="role">
        <option value="member">Member</option>
        <option value="admin">Admin</option>
      </select>

      <button type="submit" class="btn">Send invite</button>
    </form>
    <p class="muted" style="margin-top:16px;">This records the invite &mdash; it doesn't send an actual email in this version.</p>
  </div>
</div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
