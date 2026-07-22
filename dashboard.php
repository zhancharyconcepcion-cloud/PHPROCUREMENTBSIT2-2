<?php
require_once __DIR__ . '/includes/auth.php';
$admin = require_admin_login();
$db = get_db();

$total_opportunities = $db->query("SELECT COUNT(*) FROM bid_opportunities")->fetchColumn();
$open_opportunities = $db->query("SELECT COUNT(*) FROM bid_opportunities WHERE status IN ('open','closing_soon')")->fetchColumn();
$pending_review = $db->query("SELECT COUNT(*) FROM submissions WHERE status = 'under_evaluation'")->fetchColumn();
$total_suppliers = $db->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
$total_awards = $db->query("SELECT COUNT(*) FROM awards")->fetchColumn();

$recent = $db->query("SELECT s.*, sup.business_name, o.reference_no, o.title
    FROM submissions s
    JOIN suppliers sup ON s.supplier_id = sup.id
    JOIN bid_opportunities o ON s.opportunity_id = o.id
    WHERE s.status = 'under_evaluation'
    ORDER BY s.submitted_at DESC LIMIT 5")->fetchAll();

$page = 'dashboard';
$title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card">
    <div class="label">Open Opportunities</div>
    <div class="value"><?= (int)$open_opportunities ?></div>
    <div class="sub"><?= (int)$total_opportunities ?> total posted</div>
  </div>
  <div class="stat-card">
    <div class="label">Awaiting Review</div>
    <div class="value"><?= (int)$pending_review ?></div>
    <div class="sub warn">Submissions to evaluate</div>
  </div>
  <div class="stat-card">
    <div class="label">Registered Suppliers</div>
    <div class="value"><?= (int)$total_suppliers ?></div>
    <div class="sub">Across the portal</div>
  </div>
  <div class="stat-card">
    <div class="label">Awards Granted</div>
    <div class="value"><?= (int)$total_awards ?></div>
    <div class="sub">All-time</div>
  </div>
</div>

<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <h3>Submissions awaiting review</h3>
    <a href="submissions.php">View all submissions &rarr;</a>
  </div>
  <table>
    <tr><th>Reference</th><th>Title</th><th>Supplier</th><th>Bid Amount</th><th>Submitted</th><th></th></tr>
    <?php foreach ($recent as $r): ?>
      <tr>
        <td><?= a_e($r['reference_no']) ?></td>
        <td><?= a_e($r['title']) ?></td>
        <td><?= a_e($r['business_name']) ?></td>
        <td><?= a_peso((float)$r['bid_amount']) ?></td>
        <td><?= date('M j, Y', strtotime($r['submitted_at'])) ?></td>
        <td><a href="submissions.php?id=<?= (int)$r['id'] ?>">Review &rarr;</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$recent): ?>
      <tr><td colspan="6" class="muted">No submissions awaiting review.</td></tr>
    <?php endif; ?>
  </table>
</div>

<div class="card">
  <a href="create_opportunity.php" class="btn" style="display:inline-flex;">+ Post a new bid opportunity</a>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
