<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/functions.php';

if (function_exists('require_login')) {
    require_login();
}

$error = '';
$schedules = [];
$scheduleTable = null;

function table_exists_sched($pdo, $conn, string $table): bool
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
    if (table_exists_sched($pdo ?? null, $conn ?? null, $candidate)) {
        $scheduleTable = $candidate;
        break;
    }
}

if ($scheduleTable === null) {
    $error = "Table-ka jadwalka (doctor_schedules ama schedules) lama helin.";
} else {
    $hasDepartments = table_exists_sched($pdo ?? null, $conn ?? null, 'departments');

    $sql = "
        SELECT
            s.*,
            d.full_name AS doctor_name
            " . ($hasDepartments ? ", dept.name AS department_name" : "") . "
        FROM `{$scheduleTable}` s
        LEFT JOIN `doctors` d ON d.id = s.doctor_id
        " . ($hasDepartments ? "LEFT JOIN `departments` dept ON dept.id = d.department_id" : "") . "
        ORDER BY s.id DESC
    ";

    try {
        if (isset($pdo) && $pdo instanceof PDO) {
            $schedules = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } elseif (isset($conn) && $conn instanceof mysqli) {
            $res = $conn->query($sql);
            if (!$res) {
                throw new RuntimeException($conn->error);
            }
            while ($row = $res->fetch_assoc()) {
                $schedules[] = $row;
            }
        } else {
            $error = 'Xiriirka database-ka ($pdo ama $conn) lama helin.';
        }
    } catch (Throwable $e) {
        $error = 'Qalad xog-ururin ah: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
  <meta charset="UTF-8">
  <title>Doctor Schedules - DaryeelCare</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .actions a, .actions button { margin-right: 8px; padding: 6px 12px; text-decoration: none; }
    table { width: 100%; border-collapse: collapse; margin-top: 14px; }
    th, td { border: 1px solid #999; padding: 8px; text-align: left; }
    th { background: #f3f4f6; }
    .err { color: #b91c1c; font-weight: bold; }
  </style>
</head>
<body>
  <h2>Doctor Schedules</h2>
  <div class="actions">
    <a href="add.php">+ Add Schedule</a>
    <a href="../dashboard.php">Dashboard</a>
    <a href="../../../logout.php">Ka bax</a>
  </div>

  <?php if ($error !== ''): ?>
    <p class="err"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Doctor</th>
        <th>Department</th>
        <th>Day</th>
        <th>Time</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($schedules)): ?>
        <tr><td colspan="5">Jadwal weli lama darin.</td></tr>
      <?php else: ?>
        <?php foreach ($schedules as $s): ?>
          <?php
            $doctorLabel = !empty($s['doctor_name'])
                ? $s['doctor_name']
                : ('Doctor #' . (int)($s['doctor_id'] ?? 0));

            $deptLabel = $s['department_name']
                ?? $s['department']
                ?? '-';

            $dayLabel = $s['day_of_week']
                ?? $s['day']
                ?? '-';

            $startTime = $s['start_time'] ?? '';
            $endTime   = $s['end_time'] ?? '';
            $timeLabel = ($startTime !== '' || $endTime !== '')
                ? ($startTime . ' - ' . $endTime)
                : ($s['time_slot'] ?? '-');
          ?>
          <tr>
            <td><?= (int)($s['id'] ?? 0) ?></td>
            <td><?= htmlspecialchars($doctorLabel) ?></td>
            <td><?= htmlspecialchars((string)$deptLabel) ?></td>
            <td><?= htmlspecialchars((string)$dayLabel) ?></td>
            <td><?= htmlspecialchars((string)$timeLabel) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</body>
</html>