<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (function_exists('require_login')) {
    require_login();
}

$user_id = (int)($_SESSION['user_id'] ?? 0);
$upcoming_count = 0;
$history_count  = 0;

if (isset($pdo) && $pdo instanceof PDO) {
    $stmt1 = $pdo->prepare("
        SELECT COUNT(*) FROM appointments
        WHERE patient_id = :id AND status IN ('booked', 'pending', 'confirmed')
    ");
    $stmt1->execute([':id' => $user_id]);
    $upcoming_count = (int)$stmt1->fetchColumn();

    $stmt2 = $pdo->prepare("
        SELECT COUNT(*) FROM appointments
        WHERE patient_id = :id AND status IN ('completed', 'cancelled', 'no_show')
    ");
    $stmt2->execute([':id' => $user_id]);
    $history_count = (int)$stmt2->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
  <meta charset="UTF-8">
  <title>Patient Dashboard - DaryeelCare</title>
</head>
<body>
  <h2>Patient Dashboard</h2>
  <p>
    Ballamaha socda: <strong><?= $upcoming_count ?></strong> |
    Taariikhda: <strong><?= $history_count ?></strong>
  </p>

  <ul>
    <li><a href="book.php">Qabso Ballan Cusub (Book)</a></li>
    <li><a href="my-appointments.php">Ballamahayga (My Appointments)</a></li>
    <li><a href="history.php">Taariikhda Ballamaha (History)</a></li>
    <li><a href="../../logout.php">Ka bax (Logout)</a></li>
  </ul>
</body>
</html>