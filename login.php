<?php
session_start();
require_once __DIR__ . '/includes/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($phone === '' || $password === '') {
        $error = 'Fadlan geli phone iyo password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, role, password_hash FROM users WHERE phone = ? LIMIT 1');
        $stmt->execute([$phone]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: /ISRACCARE2/pages/admin/dashboard.php');
            } elseif ($user['role'] === 'doctor') {
                header('Location: /ISRACCARE2/pages/doctor/dashboard.php');
            } else {
                header('Location: /ISRACCARE2/pages/patient/dashboard.php');
            }
            exit;
        } else {
            $error = 'Phone ama password waa khalad.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>DaryeelCare Login</title></head>
<body>
  <h2>Gal DaryeelCare</h2>
  <?php if ($error): ?><p style="color:red"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <form method="post">
    <label>Phone:</label><br>
    <input type="text" name="phone" required><br><br>
    <label>Password:</label><br>
    <input type="password" name="password" required><br><br>
    <button type="submit">Gal</button>
  </form>
</body>
</html>