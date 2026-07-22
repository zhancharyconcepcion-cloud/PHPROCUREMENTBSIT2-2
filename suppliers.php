<?php
require_once __DIR__ . '/includes/auth.php';
$admin = require_admin_login();
$db = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    $stmt = $db->prepare('SELECT status FROM suppliers WHERE id = ?');
    $stmt->execute([(int)$_POST['toggle_id']]);
    $current = $stmt->fetchColumn();
    $new_status = $current === 'verified' ? 'pending' : 'verified';
    $upd = $db->prepare('UPDATE suppliers SET status = ? WHERE id = ?');
    $upd->execute([$new_status, (int)$_POST['toggle_id']]);
    header('Location: suppliers.php');
    exit;
}

$suppliers = $db->query("SELECT sup.*, (SELECT COUNT(*) FROM submissions s WHERE s.supplier_id = sup.id) AS bid_count
    FROM suppliers sup ORDER BY sup.created_at DESC")->fetchAll();

$page = 'suppliers';
$title = 'Suppliers';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
  <table>
    <tr><th>Business Name</th><th>Username</th><th>Email</th><th>Submissions</th><th>Status</th><th>Joined</th><th></th></tr>
    <?php foreach ($suppliers as $s): ?>
      <tr>
        <td><?= a_e($s['business_name']) ?></td>
        <td><?= a_e($s['username']) ?></td>
        <td><?= a_e($s['work_email']) ?></td>
        <td><?= (int)$s['bid_count'] ?></td>
        <td><span class="badge <?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></td>
        <td><?= date('M j, Y', strtotime($s['created_at'])) ?></td>
        <td>
          <form method="post" style="display:inline;">
            <input type="hidden" name="toggle_id" value="<?= (int)$s['id'] ?>">
            <button type="submit" class="btn secondary" style="margin-top:0;padding:6px 12px;font-size:12px;">
              <?= $s['status'] === 'verified' ? 'Suspend' : 'Verify' ?>
            </button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$suppliers): ?>
      <tr><td colspan="7" class="muted">No suppliers registered yet.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
