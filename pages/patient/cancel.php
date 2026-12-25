<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (function_exists('require_login')) {
    require_login();
}

$user_id = (int)($_SESSION['user_id'] ?? 0);
$appt_id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$error   = '';
$success = '';

$appointment = null;
if ($appt_id > 0 && isset($pdo) && $pdo instanceof PDO) {
    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = :id AND patient_id = :patient_id LIMIT 1");
    $stmt->execute([':id' => $appt_id, ':patient_id' => $user_id]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$appointment) {
    $error = 'Ballantan lama helin ama ma laha ogolaansho.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cancel_reason = trim($_POST['cancel_reason'] ?? '');

    try {
        $upd = $pdo->prepare("
            UPDATE appointments
            SET status = 'cancelled',
                cancel_reason = :cancel_reason,
                slot_active = 0
            WHERE id = :id AND patient_id = :patient_id
        ");
        $upd->execute([
            ':cancel_reason' => $cancel_reason !== '' ? $cancel_reason : 'Waxaa joojiyay bukaanka',
            ':id'            => $appt_id,
            ':patient_id'    => $user_id,
        ]);
        header('Location: my-appointments.php');
        exit;
    } catch (Throwable $e) {
        $error = 'Qalad ayaa dhacay: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
  <meta charset="UTF-8">
  <title>Jooji Ballanta - DaryeelCare</title>
</head>
<body>
  <h2>Jooji Ballanta (Cancel Appointment)</h2>

  <?php if ($error !== ''): ?>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <p><a href="my-appointments.php">Ku noqo Ballamahayga</a></p>
  <?php else: ?>
    <p><strong>Taariikhda:</strong> <?= htmlspecialchars($appointment['appointment_date']) ?></p>
    <p><strong>Waqtiga:</strong> <?= htmlspecialchars($appointment['appointment_time']) ?></p>

    <form method="POST">
      <input type="hidden" name="id" value="<?= (int)$appointment['id'] ?>">
      <label>Sababta joojinta:</label><br>
      <input type="text" name="cancel_reason" required><br><br>
      <button type="submit">Xaqiiji Joojinta</button>
      <a href="my-appointments.php">Ka noqo</a>
    </form>
  <?php endif; ?>
</body>
</html>