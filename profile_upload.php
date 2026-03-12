<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';
try {
    if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        header('Location: dashboard.php');
        exit;
    }
    $file = $_FILES['avatar'];
    if ($file['size'] > 2 * 1024 * 1024) {
        header('Location: dashboard.php');
        exit;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => '.jpg',
        'image/png' => '.png',
        'image/webp' => '.webp',
    ];
    if (!isset($allowed[$mime])) {
        header('Location: dashboard.php');
        exit;
    }
    $ext = $allowed[$mime];
    $dir = __DIR__ . '/uploads/avatars';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $filename = 'u' . $_SESSION['user_id'] . '_' . bin2hex(random_bytes(6)) . $ext;
    $path = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $path)) {
        header('Location: dashboard.php');
        exit;
    }
    $relative = 'uploads/avatars/' . $filename;
    $stmt = $pdo->prepare("UPDATE users SET avatar_path = ? WHERE id = ?");
    $stmt->execute([$relative, $_SESSION['user_id']]);
    $_SESSION['user_avatar'] = $relative;
    header('Location: dashboard.php');
    exit;
} catch (Throwable $e) {
    header('Location: dashboard.php');
    exit;
}
