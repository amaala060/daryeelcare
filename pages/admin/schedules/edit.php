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

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM schedules WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$schedule = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$schedule) {
    header('Location: index.php');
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
            $upd = $pdo->prepare("
                UPDATE schedules
                SET doctor_id = ?, day_of_week = ?, start_time = ?, end_time = ?, is_active = ?
                WHERE id = ?
            ");
            $upd->execute([$doctor_id, $day_of_week, $start_time, $end_time, $is_active, $id]);
        } catch (Throwable $e) {
            $upd = $pdo->prepare("
                UPDATE schedules
                SET doctor_id = ?, day_of_week = ?, start_time = ?, end_time = ?
                WHERE id = ?
            ");
            $upd->execute([$doctor_id, $day_of_week, $start_time, $end_time, $id]);
        }
        header('Location: index.php');
        exit;
    }
}

$days = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday'];
$currentDoctorId = (int)($_POST['doctor_id'] ?? $schedule['doctor_id'] ?? 0);
$currentDay = $_POST['day_of_week'] ?? $schedule['day_of_week'] ?? 'Saturday';
$currentStart = substr((string)($_POST['start_time'] ?? $schedule['start_time'] ?? '08:00'), 0, 5);
$currentEnd = substr((string)($_POST['end_time'] ?? $schedule['end_time'] ?? '12:00'), 0, 5);
$currentActive = isset($_POST['is_active'])
    ? 1
    : ($_SERVER['REQUEST_METHOD'] === 'POST' ? 0 : (int)($schedule['is_active'] ?? 1));
?>
<!DOCTYPE html>
<html lang="so">
<head>
  <meta charset="utf-8">
  <title>Edit Schedule - DaryeelCare</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 24px; }
    label { display: block; margin-top: 12px; font-weight: bold; }
    input, select { padding: 7px; width: 320px; max-width: 100%; }
    .btn { display: inline-block; padding: 8px 14px; margin-top: 16px; border: 1px solid #333; text-decoration: none; background: #f4f4f4; color: #000; cursor: pointer; }
  </style>
</head>
<body>
  <h2>Edit Doctor Schedule #<?= (int)$id ?></h2>
  <?php if ($error !== ''): ?>
    <p style="color:red;"><?= e($error) ?></p>
  <?php endif; ?>

  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <label for="doctor_id">Doctor</label>
    <select name="doctor_id" id="doctor_id" required>
      <option value="">-- Dooro Dhakhtar --</option>
      <?php foreach ($doctors as $doc): ?>
        <?php
          $label = $doc['full_name'] ?? ('Doctor #' . $doc['id']);
          if (!empty($doc['dept_name'])) {
              $label .= ' (' . $doc['dept_name'] . ')';
          }
          $selected = ((int)$doc['id'] === $currentDoctorId) ? ' selected' : '';
        ?>
        <option value="<?= (int)$doc['id'] ?>"<?= $selected ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>

    <label for="day_of_week">Day of Week</label>
    <select name="day_of_week" id="day_of_week" required>
      <?php foreach ($days as $day): ?>
        <option value="<?= e($day) ?>"<?= ($day === $currentDay) ? ' selected' : '' ?>><?= e($day) ?></option>
      <?php endforeach; ?>
    </select>

    <label for="start_time">Start Time</label>
    <input type="time" name="start_time" id="start_time" value="<?= e($currentStart) ?>" required>

    <label for="end_time">End Time</label>
    <input type="time" name="end_time" id="end_time" value="<?= e($currentEnd) ?>" required>

    <label>
      <input type="checkbox" name="is_active" value="1"<?= $currentActive ? ' checked' : '' ?> style="width:auto;"> Active
    </label>

    <button class="btn" type="submit">Update Schedule</button>
    <a class="btn" href="index.php">Cancel</a>
  </form>
</body>
</html>