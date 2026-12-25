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
$doctors = [];

function table_exists_add($pdo, $conn, string $table): bool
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

$scheduleTable = null;
foreach (['doctor_schedules', 'schedules'] as $candidate) {
    if (table_exists_add($pdo ?? null, $conn ?? null, $candidate)) {
        $scheduleTable = $candidate;
        break;
    }
}

if (isset($pdo) && $pdo instanceof PDO) {
    $doctors = $pdo->query("SELECT id, full_name FROM doctors ORDER BY full_name ASC")->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($conn) && $conn instanceof mysqli) {
    $res = $conn->query("SELECT id, full_name FROM doctors ORDER BY full_name ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $doctors[] = $row;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('check_csrf')) {
        check_csrf();
    }

    $doctorId  = (int)($_POST['doctor_id'] ?? 0);
    $dayOfWeek = trim((string)($_POST['day_of_week'] ?? ''));
    $startTime = trim((string)($_POST['start_time'] ?? ''));
    $endTime   = trim((string)($_POST['end_time'] ?? ''));

    $validDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $startTs = strtotime($startTime);
    $endTs   = strtotime($endTime);

    if ($scheduleTable === null) {
        $error = 'Table-ka jadwalka lama helin.';
    } elseif ($doctorId <= 0) {
        $error = 'Fadlan dooro dhakhtar sax ah.';
    } elseif (!in_array($dayOfWeek, $validDays, true)) {
        $error = 'Fadlan dooro maalin sax ah.';
    } elseif ($startTime === '' || $endTime === '' || $startTs === false || $endTs === false || $startTs >= $endTs) {
        $error = 'Waqtiga bilowgu waa inuu ka yar yahay waqtiga dhammaadka (start_time < end_time).';
    } else {
        try {
            if (isset($pdo) && $pdo instanceof PDO) {
                $check = $pdo->prepare("SELECT COUNT(*) FROM `{$scheduleTable}` WHERE doctor_id = :doctor_id AND day_of_week = :day_of_week");
                $check->execute([':doctor_id' => $doctorId, ':day_of_week' => $dayOfWeek]);
                if ((int)$check->fetchColumn() > 0) {
                    $error = 'Dhakhtarkan waxaa hore ugu yaallay jadwal maalintan ah.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO `{$scheduleTable}` (doctor_id, day_of_week, start_time, end_time)
                        VALUES (:doctor_id, :day_of_week, :start_time, :end_time)
                    ");
                    $stmt->execute([
                        ':doctor_id'   => $doctorId,
                        ':day_of_week' => $dayOfWeek,
                        ':start_time'  => $startTime,
                        ':end_time'    => $endTime,
                    ]);
                    $success = 'Jadwalka si guul leh ayaa loo daray.';
                }
            } elseif (isset($conn) && $conn instanceof mysqli) {
                $check = $conn->prepare("SELECT COUNT(*) FROM `{$scheduleTable}` WHERE doctor_id = ? AND day_of_week = ?");
                $check->bind_param('is', $doctorId, $dayOfWeek);
                $check->execute();
                $check->bind_result($existingCount);
                $check->fetch();
                $check->close();

                if ((int)$existingCount > 0) {
                    $error = 'Dhakhtarkan waxaa hore ugu yaallay jadwal maalintan ah.';
                } else {
                    $stmt = $conn->prepare("
                        INSERT INTO `{$scheduleTable}` (doctor_id, day_of_week, start_time, end_time)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->bind_param('isss', $doctorId, $dayOfWeek, $startTime, $endTime);
                    if (!$stmt->execute()) {
                        $errno = $stmt->errno;
                        $errMsg = $stmt->error;
                        $stmt->close();
                        if ($errno === 1062) {
                            $error = 'Dhakhtarkan waxaa hore ugu yaallay jadwal maalintan ah.';
                        } else {
                            throw new RuntimeException($errMsg);
                        }
                    } else {
                        $stmt->close();
                        $success = 'Jadwalka si guul leh ayaa loo daray.';
                    }
                }
            } else {
                $error = 'Xiriirka database-ka lama helin.';
            }
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062 || $e->getCode() === '23000') {
                $error = 'Dhakhtarkan waxaa hore ugu yaallay jadwal maalintan ah.';
            } else {
                $error = 'Cillad database ayaa dhacday: ' . $e->getMessage();
            }
        } catch (Throwable $e) {
            $error = 'Cillad ayaa dhacday: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
  <meta charset="UTF-8">
  <title>Add Schedule - DaryeelCare</title>
</head>
<body>
  <h2>Add Doctor Schedule</h2>
  <p><a href="index.php">Back to Schedules</a></p>

  <?php if ($error !== ''): ?>
    <p style="color:red;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
  <?php endif; ?>

  <?php if ($success !== ''): ?>
    <p style="color:green;"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
  <?php endif; ?>

  <form method="POST">
    <?php if (function_exists('csrf_field')) { csrf_field(); } ?>

    <p>
      <label>Doctor:</label><br>
      <select name="doctor_id" required>
        <option value="">-- Dooro --</option>
        <?php foreach ($doctors as $doc): ?>
          <?php
            $docName = trim((string)($doc['full_name'] ?? ''));
            if ($docName === '' || is_numeric($docName)) {
                $docName = 'Doctor #' . (int)$doc['id'];
            }
          ?>
          <option value="<?= (int)$doc['id'] ?>">
            <?= htmlspecialchars($docName, ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </p>

    <p>
      <label>Day of Week:</label><br>
      <select name="day_of_week" required>
        <option value="Monday">Monday</option>
        <option value="Tuesday">Tuesday</option>
        <option value="Wednesday">Wednesday</option>
        <option value="Thursday">Thursday</option>
        <option value="Friday">Friday</option>
        <option value="Saturday">Saturday</option>
        <option value="Sunday">Sunday</option>
      </select>
    </p>

    <p>
      <label>Start Time:</label><br>
      <input type="time" name="start_time" required>
    </p>

    <p>
      <label>End Time:</label><br>
      <input type="time" name="end_time" required>
    </p>

    <button type="submit">Save Schedule</button>
  </form>
</body>
</html>