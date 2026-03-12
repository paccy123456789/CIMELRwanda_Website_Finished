<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';
$role = isset($_SESSION['user_role']) ? (string)$_SESSION['user_role'] : 'viewer';
if ($role !== 'admin' && $role !== 'super_admin') {
    header('Location: dashboard.php#users');
    exit;
}

$action = $_POST['action'] ?? '';
try {
    if ($action === 'create') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $pwd = (string)($_POST['password'] ?? '');
        $user_role = (string)($_POST['role'] ?? 'viewer');
        if ($name === '' || $email === '' || $pwd === '') throw new RuntimeException('Invalid input');
        $hash = password_hash($pwd, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $hash, in_array($user_role, ['admin','editor','viewer'], true)?$user_role:'viewer']);
        $_SESSION['flash'] = 'User created';
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) throw new RuntimeException('Invalid id');
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $pwd = (string)($_POST['password'] ?? '');
        $user_role = (string)($_POST['role'] ?? 'viewer');
        if ($pwd !== '') {
            $hash = password_hash($pwd, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, password_hash=?, role=? WHERE id=?");
            $stmt->execute([$name, $email, $hash, in_array($user_role, ['admin','editor','viewer'], true)?$user_role:'viewer', $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=? WHERE id=?");
            $stmt->execute([$name, $email, in_array($user_role, ['admin','editor','viewer'], true)?$user_role:'viewer', $id]);
        }
        $_SESSION['flash'] = 'User updated';
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            if ($id === (int)$_SESSION['user_id']) { throw new RuntimeException('Cannot delete self'); }
            $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
            $stmt->execute([$id]);
            $_SESSION['flash'] = 'User deleted';
        }
    } 
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Operation failed';
}
header('Location: dashboard.php#users');
exit;
?>