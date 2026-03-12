<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';

$role = isset($_SESSION['user_role']) ? (string)$_SESSION['user_role'] : 'viewer';
function can_manage_clients(string $role): bool { return in_array($role, ['admin','editor', 'super_admin'], true); }

if (!can_manage_clients($role)) {
    header('Location: dashboard.php#clients');
    exit;
}

$action = $_POST['action'] ?? '';
try {
    if ($action === 'create') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $industry = trim((string)($_POST['industry'] ?? ''));
        if ($name === '' || $email === '') throw new RuntimeException('Name and Email are required.');

        // Pre-check for existing name AND email
        $check = $pdo->prepare("SELECT id FROM clients WHERE name = ? AND email = ?");
        $check->execute([$name, $email]);
        if ($check->fetch()) {
            throw new RuntimeException("A client with this name and email already exists.");
        }
        
        // Check for email uniqueness (it's usually the unique identifier)
        $checkEmail = $pdo->prepare("SELECT id FROM clients WHERE email = ?");
        $checkEmail->execute([$email]);
        if ($checkEmail->fetch()) {
            throw new RuntimeException("This email address is already registered to another client.");
        }

        $stmt = $pdo->prepare("INSERT INTO clients (name, email, phone, industry) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $industry]);
        $_SESSION['flash'] = 'Client created successfully.';
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) throw new RuntimeException('Invalid client ID');
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $industry = trim((string)($_POST['industry'] ?? ''));
        if ($name === '' || $email === '') throw new RuntimeException('Name and Email are required.');

        // Check for email uniqueness among other clients
        $checkEmail = $pdo->prepare("SELECT id FROM clients WHERE email = ? AND id != ?");
        $checkEmail->execute([$email, $id]);
        if ($checkEmail->fetch()) {
            throw new RuntimeException("This email address is already used by another client.");
        }

        $stmt = $pdo->prepare("UPDATE clients SET name=?, email=?, phone=?, industry=? WHERE id=?");
        $stmt->execute([$name, $email, $phone, $industry, $id]);
        $_SESSION['flash'] = 'Client updated successfully.';
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM clients WHERE id=?");
            $stmt->execute([$id]);
            $_SESSION['flash'] = 'Client deleted';
        }
    }
} catch (Throwable $e) {
    $msg = $e->getMessage();
    if ($e instanceof PDOException) {
        $code = $e->getCode();
        $text = (string)$e->getMessage();
        if ($code === '23000' || stripos($text, 'Duplicate entry') !== false) {
            if (stripos($text, 'uq_clients_name_email') !== false) {
                $msg = 'A client with the same name and email already exists.';
            } elseif (stripos($text, 'uq_clients_email') !== false) {
                $msg = 'This email address is already registered to another client.';
            } else {
                $msg = 'Duplicate client detected. Please verify name and email.';
            }
        }
    }
    $_SESSION['flash'] = 'Error: ' . $msg;
}
header('Location: dashboard.php#clients');
exit;
?>
