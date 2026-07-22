<?php
require_once __DIR__ . '/includes/auth.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = get_db()->prepare('SELECT * FROM admins WHERE username = ?');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        $error = 'Incorrect username or password.';
    } else {
        $_SESSION['admin_id'] = $admin['id'];
        $upd = get_db()->prepare('UPDATE admins SET last_sign_in = NOW() WHERE id = ?');
        $upd->execute([$admin['id']]);
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Agency Sign-in &mdash; GPP eProcurement Portal</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="split">
  <div class="panel-left">
    <div class="brand-icon" style="width:56px;height:56px;">&#128737;</div>
    <div class="eyebrow">Republic of the Philippines</div>
    <h1>Agency Admin</h1>
    <p class="lede">Review submissions, post opportunities, and manage awards.</p>
    <ul class="steps">
      <li><span class="num">01</span>This area is for procuring agency / BAC Secretariat staff only.</li>
      <li><span class="num">02</span>Sign in with the admin username and password issued to your office.</li>
      <li><span class="num">03</span>All actions here are logged for audit purposes under COA and DBM guidelines.</li>
    </ul>
  </div>
  <div class="panel-right">
    <div class="box">
      <div class="eyebrow-red">Agency Sign-in</div>
      <h1>Admin access</h1>
      <p class="muted">Enter your administrator credentials.</p>

      <?php if ($error): ?>
        <div class="error-box"><?= a_e($error) ?></div>
      <?php endif; ?>

      <form method="post">
        <label>Username</label>
        <input type="text" name="username" placeholder="Admin username" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Password" required>

        <button type="submit" class="btn">Sign in to admin</button>
      </form>

      <div class="divider-or">or</div>
      <p style="text-align:center;"><a href="../login.php">&larr; Back to supplier sign-in</a></p>
      <p class="muted" style="text-align:center;">Default demo login: username <strong>admin</strong>, password <strong>Admin123!</strong></p>
    </div>
  </div>
</div>
</body>
</html>
