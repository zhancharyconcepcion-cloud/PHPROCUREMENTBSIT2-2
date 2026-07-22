<?php
require_once __DIR__ . '/includes/auth.php';
$supplier = require_login();
$db = get_db();

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare('SELECT * FROM bid_opportunities WHERE id = ?');
$stmt->execute([$id]);
$op = $stmt->fetch();
if (!$op) {
    http_response_code(404);
    die('Opportunity not found.');
}

$doc_stmt = $db->prepare('SELECT * FROM bid_documents WHERE opportunity_id = ?');
$doc_stmt->execute([$id]);
$documents = $doc_stmt->fetchAll();

$tl_stmt = $db->prepare('SELECT * FROM bid_timeline WHERE opportunity_id = ? ORDER BY sort_order ASC');
$tl_stmt->execute([$id]);
$timeline = $tl_stmt->fetchAll();

$existing_stmt = $db->prepare('SELECT * FROM submissions WHERE supplier_id = ? AND opportunity_id = ?');
$existing_stmt->execute([$supplier['id'], $id]);
$existing = $existing_stmt->fetch();

$page = 'opportunities';
$title = $op['title'];
require __DIR__ . '/includes/header.php';
?>

<p class="muted"><a href="opportunities.php">Bid Opportunities</a> / <?= e($op['reference_no']) ?></p>

<p>
  <span class="badge <?= $op['status'] ?>"><?= ucfirst(str_replace('_',' ',$op['status'])) ?></span>
  <span class="muted">Reference <?= e($op['reference_no']) ?></span>
</p>

<div class="two-col">
  <div>
    <div class="card">
      <h3>Overview</h3>
      <p><?= nl2br(e($op['description'])) ?></p>
      <table style="margin-top:12px;">
        <tr><td class="muted">Procuring entity</td><td style="text-align:right;font-weight:700;"><?= e($op['procuring_entity']) ?></td></tr>
        <tr><td class="muted">Approved budget (ABC)</td><td style="text-align:right;font-weight:700;"><?= peso((float)$op['approved_budget']) ?></td></tr>
        <tr><td class="muted">Mode of procurement</td><td style="text-align:right;font-weight:700;"><?= e($op['mode_of_procurement']) ?></td></tr>
        <tr><td class="muted">Delivery period</td><td style="text-align:right;font-weight:700;"><?= e($op['delivery_period']) ?></td></tr>
        <tr><td class="muted">Bid submission deadline</td><td style="text-align:right;font-weight:700;"><?= date('M j, Y, g:i A', strtotime($op['bid_submission_deadline'])) ?></td></tr>
        <?php if ($op['pre_bid_conference']): ?>
        <tr><td class="muted">Pre-bid conference</td><td style="text-align:right;font-weight:700;"><?= date('M j, Y, g:i A', strtotime($op['pre_bid_conference'])) ?></td></tr>
        <?php endif; ?>
      </table>
    </div>

    <?php if ($timeline): ?>
    <div class="card">
      <h3>Timeline</h3>
      <?php foreach ($timeline as $t): ?>
        <div style="padding:10px 0;border-bottom:1px solid var(--border);">
          <div style="font-weight:600;"><?= e($t['event_title']) ?></div>
          <div class="muted"><?= e($t['event_date']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($documents): ?>
    <div class="card">
      <h3>Bid documents</h3>
      <?php foreach ($documents as $d): ?>
        <div class="doc-row">
          <span>&#128196; <?= e($d['file_name']) ?></span>
          <span class="muted"><?= (int)$d['file_size_kb'] ?> KB</span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div>
    <div class="card">
      <h3>Submit your bid</h3>
      <?php if ($existing): ?>
        <p class="muted">You already submitted a bid of <strong><?= peso((float)$existing['bid_amount']) ?></strong> for this opportunity.</p>
        <span class="badge <?= $existing['status'] ?>"><?= ucfirst(str_replace('_',' ',$existing['status'])) ?></span>
      <?php else: ?>
        <p class="muted">Submission closes <?= date('M j, Y \a\t g:i A', strtotime($op['bid_submission_deadline'])) ?>. Make sure your eligibility documents and bid bond are attached.</p>
        <a href="submit_bid.php?id=<?= (int)$op['id'] ?>" class="btn" style="display:inline-flex;">Prepare bid submission</a>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3>Contact</h3>
      <p class="muted">BAC Secretariat <br><strong style="color:var(--text);"><?= e($op['contact_person']) ?></strong></p>
      <p class="muted">Email <br><strong style="color:var(--text);"><?= e($op['contact_email']) ?></strong></p>
      <p class="muted">Office hours <br><strong style="color:var(--text);"><?= e($op['office_hours']) ?></strong></p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
