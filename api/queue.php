<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

if (function_exists('require_login')) {
    require_login();
}

$method = $_SERVER['REQUEST_METHOD'];
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);
if (!is_array($input)) {
    $input = [];
}

function getTableColumns(PDO $pdo, string $table): array {
    $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
    $cols = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cols[$row['Field']] = $row;
    }
    return $cols;
}

try {
    if ($method === 'GET') {
        $stmt = $pdo->query("SELECT * FROM `triage_queue` ORDER BY `id` DESC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if ($method === 'POST') {
        $cols = getTableColumns($pdo, 'triage_queue');

        $patientId = isset($input['patient_id']) && $input['patient_id'] !== '' ? (int)$input['patient_id'] : null;
        $priority  = isset($input['priority']) && $input['priority'] !== '' ? trim((string)$input['priority']) : 'Normal';
        $notes     = isset($input['notes']) ? trim((string)$input['notes']) : '';
        $status    = isset($input['status']) && $input['status'] !== '' ? trim((string)$input['status']) : 'waiting';

        $data = [];
        if (isset($cols['patient_id'])) {
            $data['patient_id'] = $patientId;
        }
        if (isset($cols['patient_name'])) {
            $data['patient_name'] = isset($input['patient_name']) ? trim((string)$input['patient_name']) : '';
        }
        if (isset($cols['visit_type'])) {
            $data['visit_type'] = isset($input['visit_type']) && $input['visit_type'] !== ''
                ? trim((string)$input['visit_type'])
                : 'General Consultation';
        }
        if (isset($cols['priority'])) {
            $data['priority'] = $priority;
        }
        if (isset($cols['status'])) {
            $data['status'] = $status;
        }
        if (isset($cols['notes'])) {
            $data['notes'] = $notes;
        }

        foreach ($cols as $field => $info) {
            if ($field === 'id' || array_key_exists($field, $data)) {
                continue;
            }
            $isNullable = strtoupper((string)$info['Null']) === 'YES';
            $hasDefault = $info['Default'] !== null || strpos(strtolower((string)$info['Extra']), 'auto_increment') !== false || strpos(strtolower((string)$info['Extra']), 'generated') !== false;
            if (!$isNullable && !$hasDefault) {
                $type = strtolower((string)$info['Type']);
                if (strpos($type, 'int') !== false || strpos($type, 'decimal') !== false || strpos($type, 'float') !== false) {
                    $data[$field] = 0;
                } elseif (strpos($type, 'date') !== false || strpos($type, 'time') !== false) {
                    $data[$field] = date('Y-m-d H:i:s');
                } else {
                    $data[$field] = '';
                }
            }
        }

        $fields = array_keys($data);
        $placeholders = implode(', ', array_fill(0, count($fields), '?'));
        $quotedFields = implode(', ', array_map(fn($f) => "`{$f}`", $fields));

        $sql = "INSERT INTO `triage_queue` ({$quotedFields}) VALUES ({$placeholders})";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($data));

        echo json_encode([
            'success' => true,
            'id' => (int)$pdo->lastInsertId()
        ]);
        exit;
    }

    if ($method === 'PUT') {
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid id']);
            exit;
        }

        $cols = getTableColumns($pdo, 'triage_queue');
        $updates = [];
        $params = [];

        if (isset($input['status']) && isset($cols['status'])) {
            $updates[] = "`status` = ?";
            $params[] = trim((string)$input['status']);
        }
        if (isset($input['priority']) && isset($cols['priority'])) {
            $updates[] = "`priority` = ?";
            $params[] = trim((string)$input['priority']);
        }
        if (isset($input['notes']) && isset($cols['notes'])) {
            $updates[] = "`notes` = ?";
            $params[] = trim((string)$input['notes']);
        }

        if (empty($updates)) {
            http_response_code(400);
            echo json_encode(['error' => 'No valid fields to update']);
            exit;
        }

        $params[] = $id;
        $sql = "UPDATE `triage_queue` SET " . implode(', ', $updates) . " WHERE `id` = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode([
            'success' => true,
            'affected' => $stmt->rowCount()
        ]);
        exit;
    }

    if ($method === 'DELETE') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($input['id']) ? (int)$input['id'] : 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid id']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM `triage_queue` WHERE `id` = ?");
        $stmt->execute([$id]);

        echo json_encode([
            'success' => true,
            'affected' => $stmt->rowCount()
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}