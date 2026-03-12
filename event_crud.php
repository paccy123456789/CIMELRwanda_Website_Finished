<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';

$role = isset($_SESSION['user_role']) ? (string)$_SESSION['user_role'] : 'viewer';
function can_manage_events(string $role): bool { return in_array($role, ['admin','editor', 'super_admin'], true); }

if (!can_manage_events($role)) {
    header('Location: dashboard.php#events');
    exit;
}

$action = $_POST['action'] ?? '';
try {
    if ($action === 'create') {
        $title = trim((string)($_POST['title'] ?? ''));
        $start_date = trim((string)($_POST['start_date'] ?? ''));
        $end_date = trim((string)($_POST['end_date'] ?? ''));
        $venue_type = trim((string)($_POST['venue_type'] ?? 'physical'));
        $location_name = trim((string)($_POST['location_name'] ?? ''));
        $meeting_link = trim((string)($_POST['meeting_link'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        if ($title === '' || $start_date === '' || $end_date === '') throw new RuntimeException('Invalid input');
        $stmt = $pdo->prepare("INSERT INTO events (title, start_date, end_date, venue_type, location_name, meeting_link, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $start_date, $end_date, $venue_type, $location_name, $meeting_link, $description]);
        $_SESSION['flash'] = 'Event created';
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) throw new RuntimeException('Invalid id');
        $title = trim((string)($_POST['title'] ?? ''));
        $start_date = trim((string)($_POST['start_date'] ?? ''));
        $end_date = trim((string)($_POST['end_date'] ?? ''));
        $venue_type = trim((string)($_POST['venue_type'] ?? 'physical'));
        $location_name = trim((string)($_POST['location_name'] ?? ''));
        $meeting_link = trim((string)($_POST['meeting_link'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        if ($title === '' || $start_date === '' || $end_date === '') throw new RuntimeException('Invalid input');
        $stmt = $pdo->prepare("UPDATE events SET title=?, start_date=?, end_date=?, venue_type=?, location_name=?, meeting_link=?, description=? WHERE id=?");
        $stmt->execute([$title, $start_date, $end_date, $venue_type, $location_name, $meeting_link, $description, $id]);
        $_SESSION['flash'] = 'Event updated';
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM events WHERE id=?");
            $stmt->execute([$id]);
            $_SESSION['flash'] = 'Event deleted';
        }
    }
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Operation failed';
}
header('Location: dashboard.php#events');
exit;
?>