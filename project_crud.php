<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';

$role = isset($_SESSION['user_role']) ? (string)$_SESSION['user_role'] : 'viewer';
function can_manage_projects(string $role): bool { return in_array($role, ['admin','editor', 'super_admin'], true); }

if (!can_manage_projects($role)) {
    $_SESSION['flash'] = 'Error: You do not have permission to manage projects.';
    header('Location: dashboard.php#projects');
    exit;
}

$action = $_POST['action'] ?? '';
try {
    if ($action === 'create') {
        $title = trim((string)($_POST['title'] ?? ''));
        $client_id = (int)($_POST['client_id'] ?? 0);
        $status = trim((string)($_POST['status'] ?? 'not_started'));
        $start_date = !empty($_POST['start_date']) ? trim((string)$_POST['start_date']) : null;
        $end_date = !empty($_POST['end_date']) ? trim((string)$_POST['end_date']) : null;
        $budget_str = trim((string)($_POST['budget'] ?? ''));
        $budget = $budget_str !== '' ? (float)preg_replace('/[^0-9.]/', '', $budget_str) : null;

        if ($title === '' || $client_id <= 0) {
            throw new RuntimeException('Title and Client are required.');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO projects (title, client_id, status, start_date, end_date, budget) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$title, $client_id, $status, $start_date, $end_date, $budget]);
        $_SESSION['flash'] = 'Project created successfully.';
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) throw new RuntimeException('Invalid project ID');
        
        $title = trim((string)($_POST['title'] ?? ''));
        $client_id = (int)($_POST['client_id'] ?? 0);
        $status = trim((string)($_POST['status'] ?? 'not_started'));
        $start_date = !empty($_POST['start_date']) ? trim((string)$_POST['start_date']) : null;
        $end_date = !empty($_POST['end_date']) ? trim((string)$_POST['end_date']) : null;
        $budget_str = trim((string)($_POST['budget'] ?? ''));
        $budget = $budget_str !== '' ? (float)preg_replace('/[^0-9.]/', '', $budget_str) : null;

        if ($title === '' || $client_id <= 0) {
            throw new RuntimeException('Title and Client are required.');
        }

        $stmt = $pdo->prepare("UPDATE projects SET title=?, client_id=?, status=?, start_date=?, end_date=?, budget=? WHERE id=?");
        $stmt->execute([$title, $client_id, $status, $start_date, $end_date, $budget, $id]);
        $_SESSION['flash'] = 'Project updated successfully.';
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM projects WHERE id=?");
            $stmt->execute([$id]);
            $_SESSION['flash'] = 'Project deleted successfully.';
        }
    }
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Operation failed: ' . $e->getMessage();
}
header('Location: dashboard.php#projects');
exit;
?>