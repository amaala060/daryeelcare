<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (function_exists('require_login')) {
    require_login();
}

$total = $booked = $completed = $cancelled = 0;
$recent = [];

if (isset($pdo) && $pdo instanceof PDO) {
    $total     = (int)$pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
    $booked    = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status IN ('booked','pending','confirmed')")->fetchColumn();
    $completed = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'completed'")->fetchColumn();
    $cancelled = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'cancelled'")->fetchColumn();

    $recent = $pdo->query("
        SELECT a.id, a.patient_id, a.appointment_date, a.appointment_time, a.status, a.reason,
               d.full_name AS doctor_name
        FROM appointments a
        LEFT JOIN doctors d ON d.id = a.doctor_id
        ORDER BY a.id DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($conn) && $conn instanceof mysqli) {
    $total     = (int)($conn->query("SELECT COUNT(*) AS c FROM appointments")->fetch_assoc()['c'] ?? 0);
    $booked    = (int)($conn->query("SELECT COUNT(*) AS c FROM appointments WHERE status IN ('booked','pending','confirmed')")->fetch_assoc()['c'] ?? 0);
    $completed = (int)($conn->query("SELECT COUNT(*) AS c FROM appointments WHERE status = 'completed'")->fetch_assoc()['c'] ?? 0);
    $cancelled = (int)($conn->query("SELECT COUNT(*) AS c FROM appointments WHERE status = 'cancelled'")->fetch_assoc()['c'] ?? 0);

    $res = $conn->query("
        SELECT a.id, a.patient_id, a.appointment_date, a.appointment_time, a.status, a.reason,
               d.full_name AS doctor_name
        FROM appointments a
        LEFT JOIN doctors d ON d.id = a.doctor_id
        ORDER BY a.id DESC
        LIMIT 10
    ");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $recent[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - DaryeelCare</title>
</head>
<body>
  <h2>Admin Dashboard</h2>
  <p>
    <a href="schedules/index.php">Schedules</a> |
    <a href="../doctor/visits.php">Doctor Visits</a> |
    <a href="../patient/history.php">Patient History</a>
  </p>

  <table border="1" cellpadding="10" cellspacing="0">
    <tr>
      <th>Total</th>
      <th>Booked / Active</th>
      <th>Completed</th>
      <th>Cancelled</th>
    </tr>
    <tr>
      <td><?= $total ?></td>
      <td><?= $booked ?></td>
      <td><?= $completed ?></td>
      <td><?= $cancelled ?></td>
    </tr>
  </table>

  <h3>Ballamihii u dambeeyay</h3>
  <table border="1" cellpadding="8" cellspacing="0">
    <tr>
      <th>#</th>
      <th>Dhakhtarka</th>
      <th>Patient ID</th>
      <th>Taariikhda</th>
      <th>Waqtiga</th>
      <th>Sababta</th>
      <th>Xaaladda</th>
    </tr>
    <?php if (empty($recent)): ?>
      <tr><td colspan="7">Ma jiraan ballamo.</td></tr>
    <?php else: ?>
      <?php foreach ($recent as $row): ?>
        <tr>
          <td><?= (int)$row['id'] ?></td>
          <td><?= htmlspecialchars($row['doctor_name'] ?? 'N/A') ?></td>
          <td><?= (int)$row['patient_id'] ?></td>
          <td><?= htmlspecialchars($row['appointment_date'] ?? '-') ?></td>
          <td><?= htmlspecialchars($row['appointment_time'] ?? '-') ?></td>
          <td><?= htmlspecialchars($row['reason'] ?? '-') ?></td>
          <td><?= htmlspecialchars($row['status']) ?></td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </table>
</body>
</html>