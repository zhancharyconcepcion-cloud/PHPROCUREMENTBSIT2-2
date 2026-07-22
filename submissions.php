<?php
require_once __DIR__ . '/includes/auth.php';
$admin = require_admin_login();
$db = get_db();

$notice = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sub_id = (int)($_POST['submission_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    $stmt = $db->prepare('SELECT s.*, o.reference_no, o.title FROM submissions s JOIN bid_opportunities o ON s.opportunity_id = o.id WHERE s.id = ?');
    $stmt->execute([$sub_id]);
    $sub = $stmt->fetch();

    if ($sub) {
        if ($action === 'accept') {
            $db->beginTransaction();
            $upd = $db->prepare('UPDATE submissions SET status = "accepted" WHERE id = ?');
            $upd->execute([$sub_id]);

            // Avoid creating a duplicate award if one already exists for this submission
            $chk = $db->prepare('SELECT id FROM awards WHERE submission_id = ?');
            $chk->execute([$sub_id]);
            if (!$chk->fetch()) {
                $ins = $db->prepare('INSERT INTO awards (submission_id, awarded_date, contract_value, status) VALUES (?, CURDATE(), ?, "notice_to_proceed_pending")');
                $ins->execute([$sub_id, $sub['bid_amount']]);
            }

            $log = $db->prepare('INSERT INTO activity_log (supplier_id, description, meta) VALUES (?, ?, ?)');
            $log->execute([$sub['supplier_id'], 'Submission accepted - ' . $sub['reference_no'] . ', ' . $sub['title'], date('M j, Y') . ' - BAC Secretariat']);
            $db->commit();
            $notice = 'Submission accepted and award created.';
        } elseif ($action === 'reject') {
            $upd = $db->prepare('UPDATE submissions SET status = "rejected" WHERE id = ?');
            $upd->execute([$sub_id]);
            $log = $db->prepare('INSERT INTO activity_log (supplier_id, description, meta) VALUES (?, ?, ?)');
            $log->execute([$sub['supplier_id'], 'Submission rejected - ' . $sub['reference_no'] . ', ' . $sub['title'], date('M j, Y') . ' - BAC Secretariat']);
            $notice = 'Submission rejected.';
        }
    }
}

$filter = $_GET['status'] ?? 'under_evaluation';
$sql = "SELECT s.*, sup.business_name, o.reference_no, o.title, o.procuring_entity
        FROM submissions s
        JOIN suppliers sup ON s.supplier_id = sup.id
        JOIN bid_opportunities o ON s.opportunity_id = o.id";
$params = [];
if ($filter !== 'all') {
    $sql .= ' WHERE s.status = ?';
    $params[] = $filter;
}
$sql .= ' ORDER BY s.submitted_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$page = 'submissions';
$title = 'Submissions';
require __DIR__ . '/includes/header.php';

$filters = ['under_evaluation' => 'Awaiting review', 'accepted' => 'Accepted', 'rejected' => 'Rejected', 'all' => 'All'];
?>

<?php if ($notice): ?><div class="success-box"><?= a_e($notice) ?></div><?php endif; ?>

<div class="filter-pills">
  <?php foreach ($filters as $key => $label): ?>
    <a href="?status=<?= $key ?>" class="<?= $filter === $key ? 'active' : '' ?>"><?= a_e($label) ?></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <table>
    <tr><th>Reference</th><th>Title</th><th>Supplier</th><th>Bid Amount</th><th>Submitted</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= a_e($r['reference_no']) ?></td>
        <td><?= a_e($r['title']) ?></td>
        <td><?= a_e($r['business_name']) ?></td>
        <td><?= a_peso((float)$r['bid_amount']) ?></td>
        <td><?= $r['submitted_at'] ? date('M j, Y', strtotime($r['submitted_at'])) : '—' ?></td>
        <td><span class="badge <?= $r['status'] ?>"><?= ucfirst(str_replace('_',' ',$r['status'])) ?></span></td>
        <td style="white-space:nowrap;">
          <?php if ($r['status'] === 'under_evaluation'): ?>
            <form method="post" style="display:inline;" onsubmit="return confirm('Accept this bid and create an award?');">
              <input type="hidden" name="submission_id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="action" value="accept">
              <button type="submit" class="btn" style="margin-top:0;padding:6px 12px;font-size:12px;">Accept</button>
            </form>
            <form method="post" style="display:inline;" onsubmit="return confirm('Reject this bid?');">
              <input type="hidden" name="submission_id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="action" value="reject">
              <button type="submit" class="btn secondary" style="margin-top:0;padding:6px 12px;font-size:12px;">Reject</button>
            </form>
          <?php else: ?>
            <span class="muted">&mdash;</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="7" class="muted">No submissions found.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
