<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function app_base_path(): string
{
    $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    $pos = strpos($scriptName, '/pages/');
    if ($pos !== false) {
        return substr($scriptName, 0, $pos);
    }
    $dir = str_replace('\\', '/', dirname($scriptName));
    return rtrim($dir, '/');
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        $base = app_base_path();
        header('Location: ' . $base . '/login.php');
        exit;
    }
}

function require_role(string $role): void
{
    require_login();
    if (($_SESSION['role'] ?? '') !== $role) {
        $base = app_base_path();
        header('Location: ' . $base . '/login.php');
        exit;
    }
}