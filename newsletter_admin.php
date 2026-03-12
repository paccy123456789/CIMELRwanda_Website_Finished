<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';
$role = isset($_SESSION['user_role']) ? (string)$_SESSION['user_role'] : 'viewer';
if (!in_array($role, ['admin','editor','super_admin'], true)) {
    header('Location: dashboard.php#home');
    exit;
}
$action = $_REQUEST['action'] ?? '';
try {
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM newsletter_subscribers WHERE id=?");
            $stmt->execute([$id]);
            $_SESSION['flash'] = 'Subscriber deleted.';
        }
        header('Location: dashboard.php#subscribers');
        exit;
    } elseif ($action === 'export') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=subscribers.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Email','Subscribed At']);
        $stmt = $pdo->query("SELECT email, created_at FROM newsletter_subscribers ORDER BY created_at DESC");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($out, [$row['email'], $row['created_at']]);
        }
        fclose($out);
        exit;
    }
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Error: ' . $e->getMessage();
    header('Location: dashboard.php#subscribers');
    exit;
}
header('Location: dashboard.php#subscribers');
exit;
?>
