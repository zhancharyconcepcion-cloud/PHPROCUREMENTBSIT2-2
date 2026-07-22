<?php
require_once __DIR__ . '/includes/auth.php';
header('Location: ' . (current_supplier() ? 'dashboard.php' : 'login.php'));
exit;
