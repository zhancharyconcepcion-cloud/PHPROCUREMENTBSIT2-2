<?php
require_once __DIR__ . '/includes/auth.php';
$admin = require_admin_login();
$db = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $db->prepare('DELETE FROM bid_opportunities WHERE id = ?');
    $stmt->execute([(int)$_POST['delete_id']]);
    header('Location: opportunities.php?deleted=1');
    exit;
}

$opportunities = $db->query("SELECT o.*, (SELECT COUNT(*) FROM submissions s WHERE s.opportunity_id = o.id) AS bid_count
    FROM bid_opportunities o ORDER BY o.bid_submission_deadline ASC")->fetchAll();

$page = 'opportunities';
$title = 'Bid Opportunities';
require __DIR__ . '/includes/header.php';
?>

<?php if (!empty($_GET['deleted'])): ?>
  <div class="success-box">Opportunity deleted.</div>
<?php endif; ?>

<div class="card">
  <a href="create_opportunity.php" class="btn" style="display:inline-flex;margin-top:0;">+ Post a new bid opportunity</a>
</div>

<div class="card">
  <table>
    <tr><th>Reference</th><th>Title</th><th>Agency</th><th>ABC</th><th>Closes</th><th>Bids</th><th>Status</th><th></th></tr>
    <?php foreach ($opportunities as $op): ?>
      <tr>
        <td><?= a_e($op['reference_no']) ?></td>
        <td><?= a_e($op['title']) ?></td>
        <td><?= a_e($op['procuring_entity']) ?></td>
        <td><?= a_peso((float)$op['approved_budget']) ?></td>
        <td><?= date('M j, Y', strtotime($op['bid_submission_deadline'])) ?></td>
        <td><?= (int)$op['bid_count'] ?></td>
        <td><span class="badge <?= $op['status'] ?>"><?= ucfirst(str_replace('_',' ',$op['status'])) ?></span></td>
        <td>
          <form method="post" onsubmit="return confirm('Delete this opportunity and all its submissions? This cannot be undone.');">
            <input type="hidden" name="delete_id" value="<?= (int)$op['id'] ?>">
            <button type="submit" class="btn secondary" style="margin-top:0;padding:6px 12px;font-size:12px;">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$opportunities): ?>
      <tr><td colspan="8" class="muted">No opportunities posted yet.</td></tr>
    <?php endif; ?>
  </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
