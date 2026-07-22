<?php
require_once __DIR__ . '/includes/auth.php';
$supplier = require_login();
$db = get_db();
$sid = $supplier['id'];

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare('SELECT * FROM bid_opportunities WHERE id = ?');
$stmt->execute([$id]);
$op = $stmt->fetch();
if (!$op) {
    http_response_code(404);
    die('Opportunity not found.');
}

// Already submitted? Show read-only status instead of the form.
$existing_stmt = $db->prepare('SELECT * FROM submissions WHERE supplier_id = ? AND opportunity_id = ?');
$existing_stmt->execute([$sid, $id]);
$existing = $existing_stmt->fetch();

$doc_stmt = $db->prepare('SELECT * FROM eligibility_documents WHERE supplier_id = ? ORDER BY doc_name');
$doc_stmt->execute([$sid]);
$eligibility_docs = $doc_stmt->fetchAll();

$submitted = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing) {
    $bid_amount  = (float)($_POST['bid_amount'] ?? 0);
    $notes       = trim($_POST['notes'] ?? '');
    $delivery_ok = isset($_POST['confirm_delivery']);
    $bond_ok     = isset($_POST['confirm_bond']);
    $docs_ok     = isset($_POST['confirm_docs']);

    if ($bid_amount <= 0) $errors[] = 'Enter a valid bid amount.';
    if (!$delivery_ok) $errors[] = 'Please confirm you can meet the delivery period.';
    if (!$bond_ok) $errors[] = 'Please confirm your bid bond will be attached.';
    if (!$docs_ok) $errors[] = 'Please confirm your eligibility documents are current.';

    if (!$errors) {
        $ins = $db->prepare('INSERT INTO submissions (supplier_id, opportunity_id, bid_amount, status, submitted_at) VALUES (?, ?, ?, "under_evaluation", NOW())');
        $ins->execute([$sid, $id, $bid_amount]);
        $log = $db->prepare('INSERT INTO activity_log (supplier_id, description, meta) VALUES (?, ?, ?)');
        $log->execute([$sid, 'Bid submitted for ' . $op['reference_no'] . ', ' . $op['title'], date('M j, Y')]);
        $submitted = true;
    }
}

$page = 'opportunities';
$title = 'Prepare Bid Submission';
require __DIR__ . '/includes/header.php';
?>

<p class="muted">
  <a href="opportunities.php">Bid Opportunities</a> /
  <a href="opportunity.php?id=<?= (int)$op['id'] ?>"><?= e($op['reference_no']) ?></a> /
  Prepare bid submission
</p>

<?php if ($submitted): ?>

  <div class="card" style="text-align:center;padding:60px 24px;">
    <p style="font-family:Georgia,serif;font-size:32px;color:var(--navy);letter-spacing:2px;margin-bottom:10px;">SUBMITTED</p>
    <p class="muted">Your bid for <strong style="color:var(--text);"><?= e($op['reference_no']) ?> &mdash; <?= e($op['title']) ?></strong> has been received and is now under evaluation.</p>
    <a href="submissions.php" class="btn" style="display:inline-flex;">View my submissions</a>
  </div>

<?php elseif ($existing): ?>

  <div class="card">
    <h3>Already submitted</h3>
    <p class="muted">You submitted a bid of <strong style="color:var(--text);"><?= peso((float)$existing['bid_amount']) ?></strong> for this opportunity on <?= date('M j, Y', strtotime($existing['submitted_at'])) ?>.</p>
    <span class="badge <?= $existing['status'] ?>"><?= ucfirst(str_replace('_',' ',$existing['status'])) ?></span>
  </div>

<?php else: ?>

  <div class="tabs" id="bid-tabs">
    <a href="#" data-step="details" class="step-tab active">1. Bid Details</a>
    <a href="#" data-step="documents" class="step-tab">2. Documents</a>
    <a href="#" data-step="review" class="step-tab">3. Review &amp; Submit</a>
  </div>

  <?php foreach ($errors as $err): ?>
    <div class="error-box"><?= e($err) ?></div>
  <?php endforeach; ?>

  <form method="post" id="bid-form">
    <div class="card step-panel" data-step="details" style="max-width:600px;">
      <h3><?= e($op['reference_no']) ?> &mdash; <?= e($op['title']) ?></h3>
      <p class="muted">Approved budget (ABC): <strong style="color:var(--text);"><?= peso((float)$op['approved_budget']) ?></strong></p>
      <p class="muted">Submission closes <?= date('M j, Y \a\t g:i A', strtotime($op['bid_submission_deadline'])) ?>.</p>

      <label>Your bid amount (₱)</label>
      <input type="number" step="0.01" min="0" name="bid_amount" value="<?= e($_POST['bid_amount'] ?? '') ?>" required>

      <label>Notes for the BAC Secretariat (optional)</label>
      <textarea name="notes" rows="4" placeholder="Any clarifications about your bid..."><?= e($_POST['notes'] ?? '') ?></textarea>

      <button type="button" class="btn secondary next-step" data-next="documents">Continue to Documents &rarr;</button>
    </div>

    <div class="card step-panel" data-step="documents" style="max-width:600px;display:none;">
      <h3>Confirm your eligibility documents</h3>
      <p class="muted">These are the documents on file for your account. Make sure everything is current before submitting.</p>
      <?php foreach ($eligibility_docs as $d): ?>
        <div class="doc-row">
          <span>&#128196; <?= e($d['doc_name']) ?></span>
          <span class="badge <?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span>
        </div>
      <?php endforeach; ?>
      <?php if (!$eligibility_docs): ?>
        <p class="muted">No eligibility documents on file yet &mdash; add them under Account &amp; Profile before submitting.</p>
      <?php endif; ?>

      <label style="display:flex;align-items:flex-start;gap:8px;text-transform:none;font-weight:400;font-size:13.5px;margin-top:20px;">
        <input type="checkbox" name="confirm_docs" style="width:auto;margin-top:3px;" <?= !empty($_POST['confirm_docs']) ? 'checked' : '' ?>>
        I confirm my eligibility documents above are valid and current.
      </label>
      <label style="display:flex;align-items:flex-start;gap:8px;text-transform:none;font-weight:400;font-size:13.5px;">
        <input type="checkbox" name="confirm_bond" style="width:auto;margin-top:3px;" <?= !empty($_POST['confirm_bond']) ? 'checked' : '' ?>>
        I confirm my bid bond will be attached before the submission deadline.
      </label>

      <div style="display:flex;gap:12px;">
        <button type="button" class="btn secondary prev-step" data-prev="details">&larr; Back</button>
        <button type="button" class="btn secondary next-step" data-next="review">Continue to Review &rarr;</button>
      </div>
    </div>

    <div class="card step-panel" data-step="review" style="max-width:600px;display:none;">
      <h3>Review &amp; submit</h3>
      <table style="margin-bottom:10px;">
        <tr><td class="muted">Opportunity</td><td style="text-align:right;font-weight:700;"><?= e($op['reference_no']) ?></td></tr>
        <tr><td class="muted">Bid amount</td><td style="text-align:right;font-weight:700;" id="review-amount">&mdash;</td></tr>
        <tr><td class="muted">Notes</td><td style="text-align:right;" id="review-notes">&mdash;</td></tr>
      </table>

      <label style="display:flex;align-items:flex-start;gap:8px;text-transform:none;font-weight:400;font-size:13.5px;">
        <input type="checkbox" name="confirm_delivery" style="width:auto;margin-top:3px;" <?= !empty($_POST['confirm_delivery']) ? 'checked' : '' ?>>
        I confirm my company can meet the required delivery period of <?= e($op['delivery_period']) ?>.
      </label>

      <div style="display:flex;gap:12px;">
        <button type="button" class="btn secondary prev-step" data-prev="documents">&larr; Back</button>
        <button type="submit" class="btn">Submit bid</button>
      </div>
    </div>
  </form>

  <script>
    (function () {
      var tabs = document.querySelectorAll('.step-tab');
      var panels = document.querySelectorAll('.step-panel');

      function showStep(step) {
        panels.forEach(function (p) { p.style.display = (p.dataset.step === step) ? '' : 'none'; });
        tabs.forEach(function (t) { t.classList.toggle('active', t.dataset.step === step); });
        if (step === 'review') {
          var amount = document.querySelector('[name=bid_amount]').value;
          var notes = document.querySelector('[name=notes]').value;
          document.getElementById('review-amount').textContent = amount ? '\u20b1' + Number(amount).toLocaleString(undefined, {minimumFractionDigits: 2}) : 'Not entered yet';
          document.getElementById('review-notes').textContent = notes || '\u2014';
        }
      }

      tabs.forEach(function (t) {
        t.addEventListener('click', function (e) {
          e.preventDefault();
          showStep(t.dataset.step);
        });
      });
      document.querySelectorAll('.next-step').forEach(function (b) {
        b.addEventListener('click', function () {
          if (b.dataset.next === 'documents') {
            var amountInput = document.querySelector('[name=bid_amount]');
            if (!amountInput.reportValidity()) return;
          }
          showStep(b.dataset.next);
        });
      });
      document.querySelectorAll('.prev-step').forEach(function (b) {
        b.addEventListener('click', function () { showStep(b.dataset.prev); });
      });
    })();
  </script>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
