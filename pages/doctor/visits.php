<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (function_exists('require_login')) {
    require_login();
}

$error   = '';
$success = '';

$hasVisitNotes = false;
if (isset($pdo) && $pdo instanceof PDO) {
    $chk = $pdo->query("SHOW COLUMNS FROM appointments LIKE 'visit_notes'");
    $hasVisitNotes = (bool)$chk->fetch();
} elseif (isset($conn) && $conn instanceof mysqli) {
    $chk = $conn->query("SHOW COLUMNS FROM appointments LIKE 'visit_notes'");
    $hasVisitNotes = ($chk && $chk->num_rows > 0);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_id'])) {
    $apptId = (int)$_POST['complete_id'];
    $notes  = trim($_POST['visit_notes'] ?? '');

    if ($apptId <= 0) {
        $error = 'ID-ga ballanta ma saxna.';
    } else {
        try {
            if (isset($pdo) && $pdo instanceof PDO) {
                if ($hasVisitNotes) {
                    $stmt = $pdo->prepare("
                        UPDATE appointments
                        SET status = 'completed', visit_notes = :notes
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':notes' => $notes !== '' ? $notes : null,
                        ':id'    => $apptId,
                    ]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE appointments
                        SET status = 'completed'
                        WHERE id = :id
                    ");
                    $stmt->execute([':id' => $apptId]);
                }
            } elseif (isset($conn) && $conn instanceof mysqli) {
                if ($hasVisitNotes) {
                    $stmt = $conn->prepare("
                        UPDATE appointments
                        SET status = 'completed', visit_notes = ?
                        WHERE id = ?
                    ");
                    $notesVal = $notes !== '' ? $notes : null;
                    $stmt->bind_param('si', $notesVal, $apptId);
                } else {
                    $stmt = $conn->prepare("
                        UPDATE appointments
                        SET status = 'completed'
                        WHERE id = ?
                    ");
                    $stmt->bind_param('i', $apptId);
                }
                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }
                $stmt->close();
            } else {
                throw new RuntimeException('Xiriirka database-ka lama helin.');
            }
            $success = "Booqashada #$apptId waa la dhammaystiray (completed).";
        } catch (Throwable $e) {
            $error = 'Qalad ayaa dhacay: ' . $e->getMessage();
        }
    }
}

$rows = [];
$sqlSelect = $hasVisitNotes
    ? "SELECT a.id, a.patient_id, a.doctor_id, a.appointment_date, a.appointment_time, a.reason, a.status, a.visit_notes,
              d.full_name AS doctor_name
       FROM appointments a
       LEFT JOIN doctors d ON d.id = a.doctor_id
       WHERE a.status IN ('booked', 'pending', 'confirmed', 'completed')
       ORDER BY a.appointment_date DESC, a.appointment_time DESC"
    : "SELECT a.id, a.patient_id, a.doctor_id, a.appointment_date, a.appointment_time, a.reason, a.status,
              d.full_name AS doctor_name
       FROM appointments a
       LEFT JOIN doctors d ON d.id = a.doctor_id
       WHERE a.status IN ('booked', 'pending', 'confirmed', 'completed')
       ORDER BY a.appointment_date DESC, a.appointment_time DESC";

if (isset($pdo) && $pdo instanceof PDO) {
    $rows = $pdo->query($sqlSelect)->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($conn) && $conn instanceof mysqli) {
    $res = $conn->query($sqlSelect);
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
  <title>Doctor Visits - DaryeelCare</title>
</head>
<body>
  <h2>Doctor Visits (Booqashooyinka Dhakhtarka)</h2>
  <p>
    <a href="dashboard.php">Doctor Dashboard</a> |
    <a href="../patient/history.php">Patient History</a>
  </p>

  <?php if ($error !== ''): ?>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <?php if ($success !== ''): ?>
    <p style="color:green;"><?= htmlspecialchars($success) ?></p>
  <?php endif; ?>

  <table border="1" cellpadding="8" cellspacing="0">
    <thead>
      <tr>
        <th>#</th>
        <th>Dhakhtarka</th>
        <th>Patient ID</th>
        <th>Taariikhda</th>
        <th>Waqtiga</th>
        <th>Sababta</th>
        <th>Xaaladda</th>
        <th>Qoraalka Booqashada &amp; Fal</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="8">Ma jirto booqasho la heli karo.</td></tr>
      <?php else: ?>
        <?php foreach ($rows as $row): ?>
          <tr>
            <td><?= (int)$row['id'] ?></td>
            <td><?= htmlspecialchars($row['doctor_name'] ?? 'N/A') ?></td>
            <td><?= (int)$row['patient_id'] ?></td>
            <td><?= htmlspecialchars($row['appointment_date'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['appointment_time'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['reason'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['status']) ?></td>
            <td>
              <?php if ($row['status'] !== 'completed'): ?>
                <form method="POST" style="margin:0;">
                  <input type="hidden" name="complete_id" value="<?= (int)$row['id'] ?>">
                  <?php if ($hasVisitNotes): ?>
                    <input type="text" name="visit_notes" placeholder="Qoraal kooban..." required>
                  <?php endif; ?>
                  <button type="submit">Dhammaystir (Completed)</button>
                </form>
                <a href="visit-details.php?id=<?= (int)$row['id'] ?>">Faahfaahin</a>
              <?php else: ?>
                <?= htmlspecialchars($row['visit_notes'] ?? 'Completed') ?> |
                <a href="visit-details.php?id=<?= (int)$row['id'] ?>">Faahfaahin</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</body>
</html>