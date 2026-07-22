<?php
require_once __DIR__ . '/includes/auth.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name  = trim($_POST['full_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($full_name === '') $errors[] = 'Your name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if (strlen($username) < 3) $errors[] = 'Username must be at least 3 characters.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';

    if (!$errors) {
        $stmt = get_db()->prepare('SELECT id FROM suppliers WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = 'That username is already taken.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = get_db()->prepare(
            'INSERT INTO suppliers (business_name, dti_sec_no, business_category, work_email, username, password_hash, status)
             VALUES (?, ?, ?, ?, ?, ?, "verified")'
        );
        $stmt->execute([$full_name, '', '', $email, $username, $hash]);
        header('Location: login.php?registered=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sign up &mdash; GPP eProcurement Portal</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="split">
  <div class="panel-left">
    <div class="brand-icon" style="width:56px;height:56px;">&#128737;</div>
    <div class="eyebrow">Republic of the Philippines</div>
    <h1>eProcurement Portal</h1>
    <p class="lede">Create an account to browse and respond to government bid opportunities.</p>
    <ul class="steps">
      <li><span class="num">01</span>Sign up with your name, email, and a username and password.</li>
      <li><span class="num">02</span>Your account is ready immediately &mdash; no waiting period.</li>
      <li><span class="num">03</span>Sign in right after signing up to start browsing opportunities.</li>
    </ul>
  </div>
  <div class="panel-right">
    <div class="box">
      <div class="eyebrow-red">New Account</div>
      <h1>Create your account</h1>
      <p class="muted">Sign up to get started.</p>

      <?php foreach ($errors as $err): ?>
        <div class="error-box"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post">
        <label>Full Name</label>
        <input type="text" name="full_name" placeholder="e.g. Juan Dela Cruz" value="<?= e($_POST['full_name'] ?? '') ?>" required>

        <label>Email</label>
        <input type="email" name="email" placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>" required>

        <div class="form-row">
          <div>
            <label>Username</label>
            <input type="text" name="username" placeholder="Choose a username" value="<?= e($_POST['username'] ?? '') ?>" required>
          </div>
          <div>
            <label>Password</label>
            <input type="password" name="password" placeholder="Create a password" required minlength="8">
          </div>
        </div>

        <button type="submit" class="btn">Sign up</button>
      </form>

      <div class="divider-or">or</div>
      <p style="text-align:center;">Already have an account? <a href="login.php"><strong>Sign in</strong></a></p>
      <p class="muted" style="text-align:center;">Submitted details are processed under the Data Privacy Act (RA 10173).</p>
    </div>
  </div>
</div>
</body>
</html>
