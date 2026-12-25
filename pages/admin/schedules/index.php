<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/functions.php';

if (function_exists('require_role')) {
    require_role('admin');
} elseif (function_exists('require_login')) {
    require_login();
}

$error = '';
$success = '';
$schedules = [];
$scheduleTable = null;

function schedules_table_exists($pdo, $conn, string $table): bool
{
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table));
        return $stmt ? (bool)$stmt->fetchColumn() : false;
    }
    if (isset($conn) && $conn instanceof mysqli) {
        $safe = $conn->real_escape_string($table);
        $res = $conn->query("SHOW TABLES LIKE '{$safe}'");
        return ($res && $res->num_rows > 0);
    }
    return false;
}

foreach (['doctor_schedules', 'schedules'] as $candidate) {
    if (schedules_table_exists($pdo ?? null, $conn ?? null, $candidate)) {
        $scheduleTable = $candidate;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_schedule_id'])) {
    if (function_exists('check_csrf')) {
        check_csrf();
    }

    $scheduleId = (int)$_POST['delete_schedule_id'];
    if ($scheduleId <= 0) {
        $error = 'ID-ga jadwalka lama aqoonsan.';
    } elseif ($scheduleTable === null) {
        $error = 'Table-ka jadwalka lama helin.';
    } else {
        try {
            if (isset($pdo) && $pdo instanceof PDO) {
                $stmt = $pdo->prepare("DELETE FROM `{$scheduleTable}` WHERE id = :id");
                $stmt->execute([':id' => $scheduleId]);
            } elseif (isset($conn) && $conn instanceof mysqli) {
                $stmt = $conn->prepare("DELETE FROM `{$scheduleTable}` WHERE id = ?");
                $stmt->bind_param('i', $scheduleId);
                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }
                $stmt->close();
            } else {
                throw new RuntimeException('Xiriirka database-ka lama helin.');
            }
            $success = 'Jadwalka si guul leh ayaa loo tirtiray.';
        } catch (Throwable $e) {
            $error = 'Tirtiridda jadwalka waa ay fashilantay: ' . $e->getMessage();
        }
    }
}

if ($scheduleTable !== null) {
    $sql = "
        SELECT
            s.id,
            s.doctor_id,
            s.day_of_week,
            s.start_time,
            s.end_time,
            d.full_name AS doctor_name
        FROM `{$scheduleTable}` s
        LEFT JOIN doctors d ON d.id = s.doctor_id
        ORDER BY
            FIELD(s.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
            s.start_time ASC,
            doctor_name ASC
    ";

    try {
        if (isset($pdo) && $pdo instanceof PDO) {
            $schedules = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } elseif (isset($conn) && $conn instanceof mysqli) {
            $res = $conn->query($sql);
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $schedules[] = $row;
                }
            }
        }
    } catch (Throwable $e) {
        $error = 'Cillad ayaa ka dhacday akhriska jadwalka: ' . $e->getMessage();
    }
} else {
    $error = 'Table-ka jadwalka lama helin.';
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
  <meta charset="UTF-8">
  <title>Doctor Schedules - DaryeelCare</title>
</head>
<body>
  <h2>Doctor Schedules</h2>
  <p>
    <a href="../dashboard.php">Dashboard</a> |
    <a href="add.php">+ Add Schedule</a>
  </p>

  <?php if ($error !== ''): ?>
    <p style="color:red;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
  <?php endif; ?>

  <?php if ($success !== ''): ?>
    <p style="color:green;"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
  <?php endif; ?>

  <table border="1" cellpadding="8" cellspacing="0">
    <thead>
      <tr>
        <th>#</th>
        <th>Doctor</th>
        <th>Day</th>
        <th>Start Time</th>
        <th>End Time</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($schedules)): ?>
        <tr>
          <td colspan="6">No schedules found.</td>
        </tr>
      <?php else: ?>
        <?php foreach ($schedules as $index => $row): ?>
          <?php
            $docName = trim((string)($row['doctor_name'] ?? ''));
            if ($docName === '' || is_numeric($docName)) {
                $docName = 'Doctor #' . (int)$row['doctor_id'];
            }
            $start = (string)($row['start_time'] ?? '');
            $end   = (string)($row['end_time'] ?? '');
            $validRange = ($start !== '' && $end !== '' && strtotime($start) !== false && strtotime($end) !== false && strtotime($start) < strtotime($end));
          ?>
          <tr>
            <td><?= (int)($index + 1) ?></td>
            <td><?= htmlspecialchars($docName, ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($row['day_of_week'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($start, ENT_QUOTES, 'UTF-8') ?></td>
            <td>
              <?= htmlspecialchars($end, ENT_QUOTES, 'UTF-8') ?>
              <?php if (!$validRange): ?>
                <span style="color:red;">(Invalid time)</span>
              <?php endif; ?>
            </td>
            <td>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this schedule?');">
                <?php if (function_exists('csrf_field')) { csrf_field(); } ?>
                <input type="hidden" name="delete_schedule_id" value="<?= (int)$row['id'] ?>">
                <button type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</body>
</html>