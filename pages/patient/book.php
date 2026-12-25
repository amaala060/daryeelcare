<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (function_exists('require_login')) {
    require_login();
}

$error = '';
$success = '';

$departments = [];
$doctors = [];

if (isset($pdo) && $pdo instanceof PDO) {
    $departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $doctors = $pdo->query("SELECT id, full_name, department_id FROM doctors ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($conn) && $conn instanceof mysqli) {
    $resDept = $conn->query("SELECT id, name FROM departments ORDER BY name");
    if ($resDept) {
        while ($row = $resDept->fetch_assoc()) {
            $departments[] = $row;
        }
    }
    $resDoc = $conn->query("SELECT id, full_name, department_id FROM doctors ORDER BY full_name");
    if ($resDoc) {
        while ($row = $resDoc->fetch_assoc()) {
            $doctors[] = $row;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = (int)($_POST['doctor_id'] ?? 0);
    $appt_date = trim($_POST['appointment_date'] ?? '');
    $appt_time = trim($_POST['appointment_time'] ?? '');
    $reason    = trim($_POST['reason'] ?? '');
    $user_id   = (int)($_SESSION['user_id'] ?? 0);

    if ($doctor_id <= 0 || $appt_date === '' || $appt_time === '') {
        $error = 'Fadlan dooro dhakhtarka, taariikhda, iyo waqtiga.';
    } else {
        try {
            if (isset($pdo) && $pdo instanceof PDO) {
                $stmt = $pdo->prepare("
                    INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status, slot_active)
                    VALUES (:patient_id, :doctor_id, :appointment_date, :appointment_time, :reason, 'booked', 1)
                ");
                $stmt->execute([
                    ':patient_id'       => $user_id,
                    ':doctor_id'        => $doctor_id,
                    ':appointment_date' => $appt_date,
                    ':appointment_time' => $appt_time,
                    ':reason'           => $reason !== '' ? $reason : null,
                ]);
            } elseif (isset($conn) && $conn instanceof mysqli) {
                $stmt = $conn->prepare("
                    INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status, slot_active)
                    VALUES (?, ?, ?, ?, ?, 'booked', 1)
                ");
                $reasonVal = $reason !== '' ? $reason : null;
                $stmt->bind_param('iisss', $user_id, $doctor_id, $appt_date, $appt_time, $reasonVal);
                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }
                $stmt->close();
            } else {
                throw new RuntimeException('Xiriirka database-ka lama helin.');
            }
            $success = 'Ballanta si guul leh ayaa loo qabtay.';
        } catch (Throwable $e) {
            $error = 'Qalad ayaa dhacay: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
  <meta charset="UTF-8">
  <title>Qabso Ballan - DaryeelCare</title>
</head>
<body>
  <h2>Qabso Ballan (Book Appointment)</h2>
  <p>
    <a href="dashboard.php">Dashboard</a> |
    <a href="my-appointments.php">Ballamahayga</a> |
    <a href="history.php">Taariikhda</a>
  </p>

  <?php if ($error !== ''): ?>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <?php if ($success !== ''): ?>
    <p style="color:green;"><?= htmlspecialchars($success) ?></p>
  <?php endif; ?>

  <form method="POST">
    <label>Dhakhtarka:</label><br>
    <select name="doctor_id" required>
      <option value="">-- Dooro --</option>
      <?php foreach ($doctors as $doc): ?>
        <?php
          $label = trim((string)($doc['full_name'] ?? ''));
          if ($label === '' || is_numeric($label)) {
              $label = 'Doctor #' . (int)$doc['id'];
          }
        ?>
        <option value="<?= (int)$doc['id'] ?>"><?= htmlspecialchars($label) ?></option>
      <?php endforeach; ?>
    </select><br><br>

    <label>Taariikhda:</label><br>
    <input type="date" name="appointment_date" required><br><br>

    <label>Waqtiga:</label><br>
    <input type="time" name="appointment_time" required><br><br>

    <label>Sababta (Reason):</label><br>
    <input type="text" name="reason"><br><br>

    <button type="submit">Xaqiiji Ballanta</button>
  </form>
</body>
</html>