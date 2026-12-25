<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/functions.php';

if (function_exists('require_role')) {
    require_role('admin');
} elseif (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /ISRACCARE2/login.php');
    exit;
}

$error = '';

$doctorsSql = "
    SELECT doc.id, u.full_name, d.name AS dept_name
    FROM doctors doc
    LEFT JOIN users u ON doc.user_id = u.id
    LEFT JOIN departments d ON doc.department_id = d.id
    ORDER BY doc.id ASC
";
try {
    $doctors = $pdo->query($doctorsSql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $doctors = $pdo->query("SELECT id FROM doctors ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $doctor_id = (int)($_POST['doctor_id'] ?? 0);
    $day_of_week = trim($_POST['day_of_week'] ?? '');
    $start_time = trim($_POST['start_time'] ?? '');
    $end_time = trim($_POST['end_time'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($doctor_id <= 0 || $day_of_week === '' || $start_time === '' || $end_time === '') {
        $error = 'Fadlan buuxi dhammaan xogta jadwal-ka.';
    } elseif ($end_time <= $start_time) {
        $error = 'Waqtiga dhammaadka waa inuu ka dambeeyaa kan bilowga.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO schedules (doctor_id, day_of_week, start_time, end_time, is_active)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$doctor_id, $day_of_week, $start_time, $end_time, $is_active]);
        } catch (Throwable $e) {
            $stmt = $pdo->prepare("
                INSERT INTO schedules (doctor_id, day_of_week, start_time, end_time)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$doctor_id, $day_of_week, $start_time, $end_time]);
        }
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
  <meta charset="utf-8">
  <title>Add Schedule - DaryeelCare</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 24px; }
    label { display: block; margin-top: 12px; font-weight: bold; }
    input, select { padding: 7px; width: 320px; max-width: 100%; }
    .btn { display: inline-block; padding: 8px 14px; margin-top: 16px; border: 1px solid #333; text-decoration: none; background: #f4f4f4; color: #000; cursor: pointer; }
  </style>
</head>
<body>
  <h2>Add Doctor Schedule</h2>
  <?php if ($error !== ''): ?>
    <p style="color:red;"><?= e($error) ?></p>
  <?php endif; ?>

  <form method="post">
    <?= csrf_field() ?>

    <label for="doctor_id">Doctor</label>
    <select name="doctor_id" id="doctor_id" required>
      <option value="">-- Dooro Dhakhtar --</option>
      <?php foreach ($doctors as $doc): ?>
        <?php
          $label = $doc['full_name'] ?? ('Doctor #' . $doc['id']);
          if (!empty($doc['dept_name'])) {
              $label .= ' (' . $doc['dept_name'] . ')';
          }
        ?>
        <option value="<?= (int)$doc['id'] ?>"><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>

    <label for="day_of_week">Day of Week</label>
    <select name="day_of_week" id="day_of_week" required>
      <option value="Saturday">Saturday</option>
      <option value="Sunday">Sunday</option>
      <option value="Monday">Monday</option>
      <option value="Tuesday">Tuesday</option>
      <option value="Wednesday">Wednesday</option>
      <option value="Thursday">Thursday</option>
    </select>

    <label for="start_time">Start Time</label>
    <input type="time" name="start_time" id="start_time" value="08:00" required>

    <label for="end_time">End Time</label>
    <input type="time" name="end_time" id="end_time" value="12:00" required>

    <label>
      <input type="checkbox" name="is_active" value="1" checked style="width:auto;"> Active
    </label>

    <button class="btn" type="submit">Save Schedule</button>
    <a class="btn" href="index.php">Cancel</a>
  </form>
</body>
</html>