<?php
require_once __DIR__ . '/includes/auth.php';
$supplier = require_login();
$db = get_db();
$sid = $supplier['id'];

$saved = false;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doc_name = trim($_POST['doc_name'] ?? '');
    $status   = $_POST['status'] ?? 'valid';
    if (!in_array($status, ['valid', 'expiring', 'expired'], true)) {
        $status = 'valid';
    }

    if ($doc_name === '') {
        $error = 'Please enter a document name.';
    } else {
        $ins = $db->prepare('INSERT INTO eligibility_documents (supplier_id, doc_name, status) VALUES (?, ?, ?)');
        $ins->execute([$sid, $doc_name, $status]);
        $saved = true;
    }
}

$doc_stmt = $db->prepare('SELECT * FROM eligibility_documents WHERE supplier_id = ? ORDER BY uploaded_at DESC');
$doc_stmt->execute([$sid]);
$docs = $doc_stmt->fetchAll();

$page = 'profile';
$title = 'Account & Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="tabs">
  <a href="profile.php">Company profile</a>
  <a href="eligibility_documents.php" class="active">Eligibility documents</a>
  <a href="users_access.php">Users &amp; access</a>
  <a href="notifications.php">Notifications</a>
</div>

<div class="two-col">
  <div class="card">
    <h3>Eligibility documents</h3>
    <p class="muted">Documents required for bid eligibility, such as Mayor's Permit, PhilGEPS Registration, and Tax Clearance Certificate.</p>

    <?php foreach ($docs as $d): ?>
      <div class="doc-row">
        <span>&#128196; <?= e($d['doc_name']) ?></span>
        <span class="badge <?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span>
      </div>
    <?php endforeach; ?>
    <?php if (!$docs): ?><p class="muted">No documents uploaded yet.</p><?php endif; ?>
  </div>

  <div class="card">
    <h3>Add a document</h3>
    <?php if ($saved): ?><div class="success-box">Document added.</div><?php endif; ?>
    <?php if ($error): ?><div class="error-box"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <label>Document name</label>
      <input type="text" name="doc_name" placeholder="e.g. Mayor's Permit 2026.pdf" required>

      <label>Status</label>
      <select name="status">
        <option value="valid">Valid</option>
        <option value="expiring">Expiring</option>
        <option value="expired">Expired</option>
      </select>

      <button type="submit" class="btn">Add document</button>
    </form>
    <p class="muted" style="margin-top:16px;">File uploads aren't wired up yet in this version &mdash; this records the document name and status only.</p>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
