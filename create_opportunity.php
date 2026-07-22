<?php
require_once __DIR__ . '/includes/auth.php';
$admin = require_admin_login();
$db = get_db();

$saved = false;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $entity = trim($_POST['procuring_entity'] ?? '');
    $abc = (float)($_POST['approved_budget'] ?? 0);
    $mode = trim($_POST['mode_of_procurement'] ?? 'Public Bidding');
    $delivery = trim($_POST['delivery_period'] ?? '');
    $deadline = $_POST['bid_submission_deadline'] ?? '';
    $contact_person = trim($_POST['contact_person'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');

    if ($title === '' || $entity === '' || $abc <= 0 || $deadline === '') {
        $error = 'Please fill in title, procuring entity, approved budget, and deadline.';
    } else {
        $ref = 'GPP-26-' . str_pad((string)random_int(1, 999), 4, '0', STR_PAD_LEFT);
        $stmt = $db->prepare('INSERT INTO bid_opportunities (reference_no, title, description, procuring_entity, approved_budget, mode_of_procurement, delivery_period, bid_submission_deadline, contact_person, contact_email, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "open")');
        $stmt->execute([$ref, $title, trim($_POST['description'] ?? ''), $entity, $abc, $mode, $delivery, $deadline, $contact_person, $contact_email]);
        $saved = true;
    }
}

$page = 'opportunities';
$title_page = 'Post a Bid Opportunity';
$title = $title_page;
require __DIR__ . '/includes/header.php';
?>

<p class="muted"><a href="opportunities.php">Bid Opportunities</a> / Post a new opportunity</p>

<div class="card" style="max-width:560px;">
  <h3>Post a new bid opportunity</h3>
  <p class="muted">This publishes a new opportunity that all suppliers can see and bid on.</p>

  <?php if ($saved): ?>
    <div class="success-box">Opportunity posted. <a href="opportunities.php">View bid opportunities</a></div>
  <?php else: ?>
    <?php if ($error): ?><div class="error-box"><?= a_e($error) ?></div><?php endif; ?>
    <form method="post">
      <label>Title</label>
      <input type="text" name="title" placeholder="e.g. Supply of Office Furniture and Fixtures" value="<?= a_e($_POST['title'] ?? '') ?>" required>

      <label>Description</label>
      <textarea name="description" rows="4" placeholder="Scope of the procurement..."><?= a_e($_POST['description'] ?? '') ?></textarea>

      <label>Procuring Entity</label>
      <input type="text" name="procuring_entity" placeholder="e.g. DPWH - Region IV-A" value="<?= a_e($_POST['procuring_entity'] ?? '') ?>" required>

      <label>Approved Budget (ABC)</label>
      <input type="number" step="0.01" min="0" name="approved_budget" value="<?= a_e($_POST['approved_budget'] ?? '') ?>" required>

      <label>Mode of Procurement</label>
      <input type="text" name="mode_of_procurement" value="<?= a_e($_POST['mode_of_procurement'] ?? 'Public Bidding') ?>">

      <label>Delivery Period</label>
      <input type="text" name="delivery_period" placeholder="e.g. 45 calendar days" value="<?= a_e($_POST['delivery_period'] ?? '') ?>">

      <label>Bid Submission Deadline</label>
      <input type="datetime-local" name="bid_submission_deadline" value="<?= a_e($_POST['bid_submission_deadline'] ?? '') ?>" required>

      <div class="form-row">
        <div>
          <label>Contact Person</label>
          <input type="text" name="contact_person" placeholder="e.g. Eng. R. Santos" value="<?= a_e($_POST['contact_person'] ?? '') ?>">
        </div>
        <div>
          <label>Contact Email</label>
          <input type="email" name="contact_email" placeholder="bac@agency.gov.ph" value="<?= a_e($_POST['contact_email'] ?? '') ?>">
        </div>
      </div>

      <button type="submit" class="btn">Post opportunity</button>
    </form>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
