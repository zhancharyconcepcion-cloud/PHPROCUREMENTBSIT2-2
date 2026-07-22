<?php
require_once __DIR__ . '/includes/auth.php';
$supplier = require_login();
$db = get_db();
$sid = $supplier['id'];

$stmt = $db->prepare("SELECT a.*, s.bid_amount, o.reference_no, o.title, o.procuring_entity
    FROM awards a
    JOIN submissions s ON a.submission_id = s.id
    JOIN bid_opportunities o ON s.opportunity_id = o.id
    WHERE s.supplier_id = ?
    ORDER BY a.awarded_date DESC");
$stmt->execute([$sid]);
$awards = $stmt->fetchAll();

$count2026 = 0; $total_value = 0; $ntp_pending = 0; $in_delivery = 0;
foreach ($awards as $a) {
    if (date('Y', strtotime($a['awarded_date'])) === '2026') $count2026++;
    $total_value += (float)$a['contract_value'];
    if ($a['status'] === 'notice_to_proceed_pending') $ntp_pending++;
    if ($a['status'] === 'in_delivery') $in_delivery++;
}

$page = 'awards';
$title = 'Awards';
require __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card"><div class="label">Awards Won (2026)</div><div class="value"><?= $count2026 ?></div><div class="sub">Across your account</div></div>
  <div class="stat-card"><div class="label">Total Contract Value</div><div class="value" style="font-size:24px;"><?= peso($total_value) ?></div><div class="sub">Across <?= count($awards) ?> contracts</div></div>
  <div class="stat-card"><div class="label">Notice to Proceed</div><div class="value"><?= $ntp_pending ?></div><div class="sub warn">Awaiting signature</div></div>
  <div class="stat-card"><div class="label">Contracts in Delivery</div><div class="value"><?= $in_delivery ?></div><div class="sub">On schedule</div></div>
</div>

<div class="card">
  <h3>Awarded contracts</h3>
  <table>
    <tr><th>Reference</th><th>Title</th><th>Agency</th><th>Awarded</th><th>Contract Value</th><th>Status</th></tr>
    <?php foreach ($awards as $a): ?>
      <tr>
        <td><?= e($a['reference_no']) ?></td>
        <td><?= e($a['title']) ?></td>
        <td><?= e($a['procuring_entity']) ?></td>
        <td><?= date('M j, Y', strtotime($a['awarded_date'])) ?></td>
        <td><?= peso((float)$a['contract_value']) ?></td>
        <td><span class="badge <?= $a['status'] ?>"><?= ucfirst(str_replace('_',' ',$a['status'])) ?></span></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$awards): ?>
      <tr><td colspan="6" class="muted">No awards yet.</td></tr>
    <?php endif; ?>
  </table>
</div>

<div class="card">
  <h3>Performance on completed contracts</h3>
  <?php $has_notes = false; foreach ($awards as $a): if ($a['status'] === 'completed' && $a['performance_notes']): $has_notes = true; ?>
    <div style="padding:10px 0;border-bottom:1px solid var(--border);">
      <div style="font-weight:600;"><?= e($a['reference_no']) ?> &mdash; <?= e($a['performance_notes']) ?></div>
      <div class="muted"><?= date('M j, Y', strtotime($a['awarded_date'])) ?> &middot; <?= e($a['procuring_entity']) ?></div>
    </div>
  <?php endif; endforeach; ?>
  <?php if (!$has_notes): ?><p class="muted">No completed contracts with performance notes yet.</p><?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
