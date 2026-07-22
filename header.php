<?php
/**
 * Included by every admin page. Expects $admin, $page, $title to be set by caller.
 */
$a_nav = [
    'dashboard'    => ['Dashboard', 'dashboard.php'],
    'opportunities'=> ['Bid Opportunities', 'opportunities.php'],
    'submissions'  => ['Submissions', 'submissions.php'],
    'suppliers'    => ['Suppliers', 'suppliers.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= a_e($title ?? 'Admin — GPP eProcurement Portal') ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand-icon">&#128737;</div>
    <div class="eyebrow">Republic of the Philippines</div>
    <h1>Agency Admin</h1>
    <nav>
      <?php foreach ($a_nav as $key => [$label, $href]): ?>
        <a href="<?= $href ?>" class="<?= $page === $key ? 'active' : '' ?>"><?= a_e($label) ?></a>
      <?php endforeach; ?>
      <a href="logout.php" style="margin-top:24px;">Sign out</a>
    </nav>
    <footer>System ref &middot; GPP-2026-Portal</footer>
  </aside>

  <div class="main">
    <div class="topbar">
      <div>
        <div class="eyebrow">Agency Workspace</div>
        <h2><?= a_e($title ?? '') ?></h2>
      </div>
      <div class="who">
        <div>
          <div style="font-weight:700;"><?= a_e($admin['full_name']) ?></div>
          <div class="muted" style="text-align:right;">Administrator</div>
        </div>
        <div class="avatar"><?= a_e(strtoupper(substr($admin['full_name'], 0, 1))) ?></div>
      </div>
    </div>
    <div class="content">
