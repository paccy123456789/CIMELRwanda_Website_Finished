<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';
$role = isset($_SESSION['user_role']) ? (string)$_SESSION['user_role'] : 'viewer';
function can_moderate_comments(string $role): bool { return in_array($role, ['admin','editor'], true); }

$action = $_POST['action'] ?? '';
try {
    if (!can_moderate_comments($role)) { throw new RuntimeException('Unauthorized'); }
    if ($action === 'approve') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE comments SET status='approved', approved_at=NOW() WHERE id=?");
            $stmt->execute([$id]);
        }
    } elseif ($action === 'reject') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE comments SET status='rejected' WHERE id=?");
            $stmt->execute([$id]);
        }
    } elseif ($action === 'delete') {
        // delete only admin
        if ($role !== 'admin') { throw new RuntimeException('Unauthorized'); }
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM comments WHERE id=?");
            $stmt->execute([$id]);
        }
    }
} catch (Throwable $e) {
}
header('Location: dashboard.php#comments-content');
exit;
