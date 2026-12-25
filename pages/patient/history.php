<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (function_exists('require_login')) {
    require_login();
}

$user_id = (int)($_SESSION['user_id'] ?? 0);
$history = [];

if (isset($pdo) && $pdo instanceof PDO) {
    $stmt = $pdo->prepare("
        SELECT a.id, a.appointment_date, a.appointment_time, a.reason, a.status, a.cancel_reason,
               d.full_name AS doctor_name
        FROM appointments a
        LEFT JOIN doctors d ON d.id = a.doctor_id
        WHERE a.patient_id = :patient_id
          AND a.status IN ('completed', 'cancelled', 'no_show')
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
    ");
    $stmt->execute([':patient_id' => $user_id]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
  <meta charset="UTF-8">
  <title>Taariikhda Ballamaha - DaryeelCare</title>
</head>
<body>
  <h2>Taariikhda Ballamaha (Appointment History)</h2>
  <p>
    <a href="my-appointments.php">Ballamahayga</a> |
    <a href="book.php">Qabso Ballan Cusub</a> |
    <a href="dashboard.php">Dashboard</a>
  </p>

  <table border="1" cellpadding="8" cellspacing="0">
    <thead>
      <tr>
        <th>#</th>
        <th>Dhakhtarka</th>
        <th>Taariikhda</th>
        <th>Waqtiga</th>
        <th>Sababta</th>
        <th>Xaaladda</th>
        <th>Sababta Joojinta</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($history)): ?>
        <tr><td colspan="7">Taariikh ballameed ma jirto.</td></tr>
      <?php else: ?>
        <?php foreach ($history as $row): ?>
          <tr>
            <td><?= (int)$row['id'] ?></td>
            <td><?= htmlspecialchars($row['doctor_name'] ?? 'N/A') ?></td>
            <td><?= htmlspecialchars($row['appointment_date']) ?></td>
            <td><?= htmlspecialchars($row['appointment_time']) ?></td>
            <td><?= htmlspecialchars($row['reason'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['status']) ?></td>
            <td><?= htmlspecialchars($row['cancel_reason'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</body>
</html>