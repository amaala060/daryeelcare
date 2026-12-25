<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (function_exists('require_role')) {
    require_role('admin');
} elseif (function_exists('require_login')) {
    require_login();
}

$total = $booked = $completed = $cancelled = $noShow = 0;
$recent = [];

if (isset($pdo) && $pdo instanceof PDO) {
    $stmt = $pdo->query("SELECT status, COUNT(*) AS cnt FROM appointments GROUP BY status");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $count = (int)$row['cnt'];
        $total += $count;
        switch ($row['status']) {
            case 'booked':
            case 'active':
                $booked += $count;
                break;
            case 'completed':
                $completed += $count;
                break;
            case 'cancelled':
                $cancelled += $count;
                break;
            case 'no_show':
            case 'no-show':
                $noShow += $count;
                break;
        }
    }

    $recent = $pdo->query("
        SELECT a.id, a.patient_id, a.appointment_date, a.appointment_time, a.reason, a.status,
               d.full_name AS doctor_name
        FROM appointments a
        LEFT JOIN doctors d ON d.id = a.doctor_id
        ORDER BY a.id DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($conn) && $conn instanceof mysqli) {
    $cntRes = $conn->query("SELECT status, COUNT(*) AS cnt FROM appointments GROUP BY status");
    if ($cntRes) {
        while ($row = $cntRes->fetch_assoc()) {
            $count = (int)$row['cnt'];
            $total += $count;
            switch ($row['status']) {
                case 'booked':
                case 'active':
                    $booked += $count;
                    break;
                case 'completed':
                    $completed += $count;
                    break;
                case 'cancelled':
                    $cancelled += $count;
                    break;
                case 'no_show':
                case 'no-show':
                    $noShow += $count;
                    break;
            }
        }
    }

    $res = $conn->query("
        SELECT a.id, a.patient_id, a.appointment_date, a.appointment_time, a.reason, a.status,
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
            <th>No-Show</th>
        </tr>
        <tr>
            <td><?= (int)$total ?></td>
            <td><?= (int)$booked ?></td>
            <td><?= (int)$completed ?></td>
            <td><?= (int)$cancelled ?></td>
            <td><?= (int)$noShow ?></td>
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
                    <td><?= htmlspecialchars($row['doctor_name'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int)$row['patient_id'] ?></td>
                    <td><?= htmlspecialchars($row['appointment_date'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($row['appointment_time'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($row['reason'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($row['status'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
</body>
</html>