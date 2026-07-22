<?php
require_once __DIR__ . '/includes/auth.php';
$supplier = require_login();
$db = get_db();
$sid = $supplier['id'];

$saved = false;
$table_missing = false;
$prefs = [
    'notify_new_opportunities' => 1,
    'notify_submission_status' => 1,
    'notify_award_notices' => 1,
    'notify_document_expiry' => 1,
];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $vals = [
            isset($_POST['notify_new_opportunities']) ? 1 : 0,
            isset($_POST['notify_submission_status']) ? 1 : 0,
            isset($_POST['notify_award_notices']) ? 1 : 0,
            isset($_POST['notify_document_expiry']) ? 1 : 0,
            $sid,
        ];
        $stmt = $db->prepare(
            'INSERT INTO notification_preferences (notify_new_opportunities, notify_submission_status, notify_award_notices, notify_document_expiry, supplier_id)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                notify_new_opportunities = VALUES(notify_new_opportunities),
                notify_submission_status = VALUES(notify_submission_status),
                notify_award_notices = VALUES(notify_award_notices),
                notify_document_expiry = VALUES(notify_document_expiry)'
        );
        $stmt->execute($vals);
        $saved = true;
    }

    $stmt = $db->prepare('SELECT * FROM notification_preferences WHERE supplier_id = ?');
    $stmt->execute([$sid]);
    $row = $stmt->fetch();
    if ($row) {
        $prefs = $row;
    }
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "doesn't exist") !== false || strpos($e->getMessage(), 'Base table or view not found') !== false) {
        $table_missing = true;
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
  <a href="users_access.php">Users &amp; access</a>
  <a href="notifications.php" class="active">Notifications</a>
</div>

<?php if ($table_missing): ?>
  <div class="error-box">
    This feature needs one extra table in your database. In phpMyAdmin, import <strong>additional_tables.sql</strong> the same way you imported <strong>schema.sql</strong>, then refresh this page.
  </div>
<?php else: ?>

<div class="card" style="max-width:600px;">
  <h3>Notification preferences</h3>
  <p class="muted">Choose what you'd like to be notified about.</p>

  <?php if ($saved): ?><div class="success-box">Preferences saved.</div><?php endif; ?>

  <form method="post">
    <label style="display:flex;align-items:flex-start;gap:10px;text-transform:none;font-weight:400;font-size:14px;margin-top:20px;">
      <input type="checkbox" name="notify_new_opportunities" style="width:auto;margin-top:3px;" <?= $prefs['notify_new_opportunities'] ? 'checked' : '' ?>>
      <span><strong style="color:var(--text);">New bid opportunities</strong><br><span class="muted">Get notified when a new opportunity matching your category is posted.</span></span>
    </label>

    <label style="display:flex;align-items:flex-start;gap:10px;text-transform:none;font-weight:400;font-size:14px;margin-top:18px;">
      <input type="checkbox" name="notify_submission_status" style="width:auto;margin-top:3px;" <?= $prefs['notify_submission_status'] ? 'checked' : '' ?>>
      <span><strong style="color:var(--text);">Submission status updates</strong><br><span class="muted">Get notified when a submission moves to under evaluation, accepted, or rejected.</span></span>
    </label>

    <label style="display:flex;align-items:flex-start;gap:10px;text-transform:none;font-weight:400;font-size:14px;margin-top:18px;">
      <input type="checkbox" name="notify_award_notices" style="width:auto;margin-top:3px;" <?= $prefs['notify_award_notices'] ? 'checked' : '' ?>>
      <span><strong style="color:var(--text);">Award notices</strong><br><span class="muted">Get notified when you're awarded a contract.</span></span>
    </label>

    <label style="display:flex;align-items:flex-start;gap:10px;text-transform:none;font-weight:400;font-size:14px;margin-top:18px;">
      <input type="checkbox" name="notify_document_expiry" style="width:auto;margin-top:3px;" <?= $prefs['notify_document_expiry'] ? 'checked' : '' ?>>
      <span><strong style="color:var(--text);">Document expiry reminders</strong><br><span class="muted">Get notified before your eligibility documents expire.</span></span>
    </label>

    <button type="submit" class="btn">Save preferences</button>
  </form>
</div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
