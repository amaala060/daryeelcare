<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (function_exists('require_login')) {
    require_login();
}

$error   = '';
$success = '';

function get_lab_columns($pdo, $conn): array {
    $cols = [];
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt = $pdo->query("SHOW COLUMNS FROM `lab_results`");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $cols[] = $row['Field'];
        }
    } elseif (isset($conn) && $conn instanceof mysqli) {
        $res = $conn->query("SHOW COLUMNS FROM `lab_results`");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $cols[] = $row['Field'];
            }
        }
    }
    return $cols;
}

$columns = get_lab_columns($pdo ?? null, $conn ?? null);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_lab'])) {
    $appointmentId = (int)($_POST['appointment_id'] ?? 0);
    $patientId     = (int)($_POST['patient_id'] ?? 0);
    $doctorId      = (int)($_POST['doctor_id'] ?? 0);
    $testName      = trim($_POST['test_name'] ?? '');
    $resultValue   = trim($_POST['result_value'] ?? '');
    $notes         = trim($_POST['notes'] ?? '');

    if ($patientId <= 0 || $testName === '' || $resultValue === '') {
        $error = 'Fadlan buuxi Patient ID, Test Name, iyo Result Value.';
    } else {
        $candidates = [
            'appointment_id' => $appointmentId > 0 ? $appointmentId : null,
            'patient_id'     => $patientId,
            'doctor_id'      => $doctorId > 0 ? $doctorId : null,
            'test_name'      => $testName,
            'result_value'   => $resultValue,
            'status'         => 'completed',
            'notes'          => $notes !== '' ? $notes : null,
        ];

        $insertData = [];
        foreach ($candidates as $col => $val) {
            if (in_array($col, $columns, true)) {
                $insertData[$col] = $val;
            }
        }

        if (empty($insertData)) {
            $error = 'Table-ka lab_results ma laha tiirar la aqoonsan karo.';
        } else {
            try {
                $colList = implode(', ', array_map(fn($c) => "`$c`", array_keys($insertData)));

                if (isset($pdo) && $pdo instanceof PDO) {
                    $placeholders = implode(', ', array_map(fn($c) => ":$c", array_keys($insertData)));
                    $stmt = $pdo->prepare("INSERT INTO `lab_results` ($colList) VALUES ($placeholders)");
                    $params = [];
                    foreach ($insertData as $k => $v) {
                        $params[":$k"] = $v;
                    }
                    $stmt->execute($params);
                } elseif (isset($conn) && $conn instanceof mysqli) {
                    $placeholders = implode(', ', array_fill(0, count($insertData), '?'));
                    $stmt = $conn->prepare("INSERT INTO `lab_results` ($colList) VALUES ($placeholders)");
                    if (!$stmt) {
                        throw new RuntimeException($conn->error);
                    }
                    $types  = '';
                    $values = [];
                    foreach ($insertData as $v) {
                        if (is_int($v)) {
                            $types .= 'i';
                        } else {
                            $types .= 's';
                        }
                        $values[] = $v;
                    }
                    $stmt->bind_param($types, ...$values);
                    if (!$stmt->execute()) {
                        throw new RuntimeException($stmt->error);
                    }
                    $stmt->close();
                }
                $success = 'Natiijada shaybaarka waa la kaydiyay.';
            } catch (Throwable $e) {
                $error = 'Qalad ayaa dhacay: ' . $e->getMessage();
            }
        }
    }
}

$rows     = [];
$orderCol = in_array('id', $columns, true) ? ' ORDER BY `id` DESC' : '';
$sql      = "SELECT * FROM `lab_results`" . $orderCol;

if (isset($pdo) && $pdo instanceof PDO) {
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($conn) && $conn instanceof mysqli) {
    $res = $conn->query($sql);
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
  <meta charset="UTF-8">
  <title>Lab Results - DaryeelCare</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    table { width: 100%; border-collapse: collapse; margin-top: 14px; }
    th, td { border: 1px solid #999; padding: 8px; text-align: left; }
    th { background: #f3f4f6; }
    .ok { color: #15803d; font-weight: bold; }
    .err { color: #b91c1c; font-weight: bold; }
    form.add input { padding: 6px; margin-right: 6px; margin-bottom: 6px; }
  </style>
</head>
<body>
  <h2>Lab Results (Natiijooyinka Shaybaarka)</h2>
  <p>
    <a href="visits.php">Doctor Visits</a> |
    <a href="../admin/dashboard.php">Admin Dashboard</a>
  </p>

  <?php if ($error !== ''): ?>
    <p class="err"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>
  <?php if ($success !== ''): ?>
    <p class="ok"><?= htmlspecialchars($success) ?></p>
  <?php endif; ?>

  <form method="POST" class="add">
    <input type="hidden" name="add_lab" value="1">
    <input type="number" name="appointment_id" value="2" placeholder="Appointment ID">
    <input type="number" name="patient_id" value="1" placeholder="Patient ID" required>
    <input type="number" name="doctor_id" value="2" placeholder="Doctor ID">
    <input type="text" name="test_name" placeholder="Test Name (e.g. CBC)" required>
    <input type="text" name="result_value" placeholder="Result (e.g. Normal)" required>
    <input type="text" name="notes" placeholder="Notes">
    <button type="submit">Save Result</button>
  </form>

  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Appt #</th>
        <th>Patient</th>
        <th>Doctor</th>
        <th>Test</th>
        <th>Result</th>
        <th>Status</th>
        <th>Notes</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="8">Weli natiijo shaybaar lama gelin.</td></tr>
      <?php else: ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= htmlspecialchars((string)($r['id'] ?? '-')) ?></td>
            <td><?= htmlspecialchars((string)($r['appointment_id'] ?? '-')) ?></td>
            <td><?= htmlspecialchars((string)($r['patient_id'] ?? '-')) ?></td>
            <td><?= htmlspecialchars((string)($r['doctor_id'] ?? '-')) ?></td>
            <td><?= htmlspecialchars((string)($r['test_name'] ?? '-')) ?></td>
            <td><?= htmlspecialchars((string)($r['result_value'] ?? '-')) ?></td>
            <td><?= htmlspecialchars((string)($r['status'] ?? '-')) ?></td>
            <td><?= htmlspecialchars((string)($r['notes'] ?? '-')) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</body>
</html>