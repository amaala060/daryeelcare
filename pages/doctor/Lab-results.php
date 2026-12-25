<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (function_exists('require_role')) {
    require_role('doctor');
} elseif (function_exists('require_login')) {
    require_login();
}

$error = '';
$success = '';
$maxBytes = 5 * 1024 * 1024; // 5 MB
$allowedMimes = [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
];

$uploadDir = realpath(__DIR__ . '/../../uploads');
if ($uploadDir === false) {
    $uploadDir = __DIR__ . '/../../uploads';
}

$currentUserId = (int)($_SESSION['user_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('check_csrf')) {
        check_csrf();
    }

    $patientId = (int)($_POST['patient_id'] ?? 0);
    $visitId   = (int)($_POST['visit_id'] ?? 0);
    $notes     = trim((string)($_POST['notes'] ?? ''));

    if ($patientId <= 0) {
        $error = 'Fadlan geli Patient ID sax ah.';
    } elseif (!isset($_FILES['lab_file']) || !is_array($_FILES['lab_file'])) {
        $error = 'Fadlan dooro fayl shaybaar (Lab file).';
    } else {
        $file = $_FILES['lab_file'];

        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = 'Upload-ku wuu fashilmay (error code: ' . (int)$file['error'] . ').';
        } elseif ((int)($file['size'] ?? 0) <= 0 || (int)($file['size'] ?? 0) > $maxBytes) {
            $error = 'Xajmiga faylka waa inuu ka yaraadaa ama la mid noqdaa 5MB.';
        } else {
            $tmpPath = (string)$file['tmp_name'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $realMime = (string)$finfo->file($tmpPath);

            if (!isset($allowedMimes[$realMime])) {
                $error = 'Nooca faylka lama oggola. Kaliya PDF, JPG, ama PNG ayaa la aqbalayaa.';
            } else {
                $ext = $allowedMimes[$realMime];
                $safeName = 'lab_' . bin2hex(random_bytes(16)) . '.' . $ext;
                $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $safeName;
                $relativePath = 'uploads/' . $safeName;

                if (!is_dir($uploadDir) || !move_uploaded_file($tmpPath, $targetPath)) {
                    $error = 'Faylka laguma kaydin karin galka uploads/.';
                } else {
                    try {
                        if (isset($pdo) && $pdo instanceof PDO) {
                            $stmt = $pdo->prepare("
                                INSERT INTO lab_results (patient_id, visit_id, uploaded_by, file_path, mime_type, notes, created_at)
                                VALUES (:patient_id, :visit_id, :uploaded_by, :file_path, :mime_type, :notes, NOW())
                            ");
                            $stmt->execute([
                                ':patient_id'  => $patientId,
                                ':visit_id'    => $visitId > 0 ? $visitId : null,
                                ':uploaded_by' => $currentUserId,
                                ':file_path'   => $relativePath,
                                ':mime_type'   => $realMime,
                                ':notes'       => $notes,
                            ]);
                        } elseif (isset($conn) && $conn instanceof mysqli) {
                            $visitVal = $visitId > 0 ? $visitId : null;
                            $stmt = $conn->prepare("
                                INSERT INTO lab_results (patient_id, visit_id, uploaded_by, file_path, mime_type, notes, created_at)
                                VALUES (?, ?, ?, ?, ?, ?, NOW())
                            ");
                            $stmt->bind_param(
                                'iiisss',
                                $patientId,
                                $visitVal,
                                $currentUserId,
                                $relativePath,
                                $realMime,
                                $notes
                            );
                            $stmt->execute();
                            $stmt->close();
                        }
                        $success = 'Natiijada shaybaarka si ammaan ah ayaa loo kaydiyay.';
                    } catch (Throwable $e) {
                        if (is_file($targetPath)) {
                            @unlink($targetPath);
                        }
                        $error = 'Xogta database-ka laguma kaydin karin.';
                    }
                }
            }
        }
    }
}

$results = [];
if (isset($pdo) && $pdo instanceof PDO) {
    $stmt = $pdo->query("SELECT id, patient_id, visit_id, file_path, mime_type, notes, created_at FROM lab_results ORDER BY id DESC LIMIT 50");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($conn) && $conn instanceof mysqli) {
    $res = $conn->query("SELECT id, patient_id, visit_id, file_path, mime_type, notes, created_at FROM lab_results ORDER BY id DESC LIMIT 50");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $results[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="so">
<head>
    <meta charset="UTF-8">
    <title>Lab Results - DaryeelCare</title>
</head>
<body>
    <h2>Lab Results Upload</h2>
    <p><a href="dashboard.php">Doctor Dashboard</a> | <a href="visits.php">Visits</a></p>

    <?php if ($error !== ''): ?>
        <p style="color:red;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <p style="color:green;"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?php if (function_exists('csrf_field')) { csrf_field(); } ?>
        <p>
            <label>Patient ID:</label><br>
            <input type="number" name="patient_id" required>
        </p>
        <p>
            <label>Visit ID (ikhtiyaari):</label><br>
            <input type="number" name="visit_id">
        </p>
        <p>
            <label>Faylka (PDF, JPG, PNG - max 5MB):</label><br>
            <input type="file" name="lab_file" accept=".pdf,.jpg,.jpeg,.png" required>
        </p>
        <p>
            <label>Notes:</label><br>
            <textarea name="notes" rows="3" cols="40"></textarea>
        </p>
        <button type="submit">Upload Lab Result</button>
    </form>

    <h3>Natiijooyinkii u dambeeyay</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <tr>
            <th>#</th>
            <th>Patient ID</th>
            <th>Visit ID</th>
            <th>Type</th>
            <th>Notes</th>
            <th>Date</th>
            <th>File</th>
        </tr>
        <?php if (empty($results)): ?>
            <tr><td colspan="7">Ma jiraan natiijooyin.</td></tr>
        <?php else: ?>
            <?php foreach ($results as $row): ?>
                <tr>
                    <td><?= (int)$row['id'] ?></td>
                    <td><?= (int)$row['patient_id'] ?></td>
                    <td><?= isset($row['visit_id']) ? (int)$row['visit_id'] : 0 ?></td>
                    <td><?= htmlspecialchars((string)($row['mime_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string)($row['notes'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string)($row['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?php $safeRel = basename((string)($row['file_path'] ?? '')); ?>
                        <?php if ($safeRel !== ''): ?>
                            <a href="../../uploads/<?= htmlspecialchars($safeRel, ENT_QUOTES, 'UTF-8') ?>" target="_blank">Fur</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
</body>
</html>