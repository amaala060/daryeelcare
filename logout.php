<?php
session_start();
if (empty($_SESSION['user_id'])) { header('Location: /daryeelcare/login.php'); exit; }
?>
<h1>Doctor Dashboard</h1>
<p>Ku soo dhawoow, <?= htmlspecialchars($_SESSION['full_name'] ?? '') ?></p>
<a href="/daryeelcare/logout.php">Ka bax</a>