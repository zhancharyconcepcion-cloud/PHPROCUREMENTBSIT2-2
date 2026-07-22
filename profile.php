<?php
require_once __DIR__ . '/includes/auth.php';
$supplier = require_login();
$db = get_db();
$sid = $supplier['id'];

$saved = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $db->prepare('UPDATE suppliers SET business_name=?, dti_sec_no=?, tin=?, business_address=?, contact_person=?, contact_number=? WHERE id=?');
    $stmt->execute([
        trim($_POST['business_name']),
        trim($_POST['dti_sec_no']),
        trim($_POST['tin']),
        trim($_POST['business_address']),
        trim($_POST['contact_person']),
        trim($_POST['contact_number']),
        $sid,
    ]);
    $saved = true;
    $stmt2 = $db->prepare('SELECT * FROM suppliers WHERE id = ?');
    $stmt2->execute([$sid]);
    $supplier = $stmt2->fetch();
}

$doc_stmt = $db->prepare('SELECT * FROM eligibility_documents WHERE supplier_id = ? ORDER BY uploaded_at DESC');
$doc_stmt->execute([$sid]);
$docs = $doc_stmt->fetchAll();

$page = 'profile';
$title = 'Account & Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="tabs">
  <a href="#" class="active">Company profile</a>
  <a href="#">Eligibility documents</a>
  <a href="#">Users &amp; access</a>
  <a href="#">Notifications</a>
</div>

<div class="two-col">
  <div class="card">
    <h3>Company details</h3>
    <?php if ($saved): ?><div class="success-box">Changes saved.</div><?php endif; ?>
    <form method="post">
      <label>Business / Agency Name</label>
      <input type="text" name="business_name" value="<?= e($supplier['business_name']) ?>" required>

      <div class="form-row">
        <div>
          <label>DTI / SEC Registration No.</label>
          <input type="text" name="dti_sec_no" value="<?= e($supplier['dti_sec_no']) ?>">
        </div>
        <div>
          <label>TIN</label>
          <input type="text" name="tin" value="<?= e($supplier['tin']) ?>">
        </div>
      </div>

      <label>Business Address</label>
      <input type="text" name="business_address" value="<?= e($supplier['business_address']) ?>">

      <div class="form-row">
        <div>
          <label>Contact Person</label>
          <input type="text" name="contact_person" value="<?= e($supplier['contact_person']) ?>">
        </div>
        <div>
          <label>Contact Number</label>
          <input type="text" name="contact_number" value="<?= e($supplier['contact_number']) ?>">
        </div>
      </div>

      <button type="submit" class="btn">Save changes</button>
    </form>
  </div>

  <div>
    <div class="card">
      <h3>Account status</h3>
      <table>
        <tr><td class="muted">Status</td><td style="text-align:right;"><span class="badge <?= $supplier['status'] ?>"><?= ucfirst($supplier['status']) ?></span></td></tr>
        <tr><td class="muted">Member since</td><td style="text-align:right;font-weight:700;"><?= date('M Y', strtotime($supplier['created_at'])) ?></td></tr>
        <tr><td class="muted">Last sign-in</td><td style="text-align:right;font-weight:700;"><?= $supplier['last_sign_in'] ? date('M j, Y, g:i A', strtotime($supplier['last_sign_in'])) : '—' ?></td></tr>
      </table>
    </div>

    <div class="card">
      <h3>Eligibility documents</h3>
      <?php foreach ($docs as $d): ?>
        <div class="doc-row">
          <span>&#128196; <?= e($d['doc_name']) ?></span>
          <span class="badge <?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span>
        </div>
      <?php endforeach; ?>
      <?php if (!$docs): ?><p class="muted">No documents uploaded yet.</p><?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
