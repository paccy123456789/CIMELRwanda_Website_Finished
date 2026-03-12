<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';

$role = isset($_SESSION['user_role']) ? (string)$_SESSION['user_role'] : 'viewer';
function can_manage_publications(string $role): bool { return in_array($role, ['admin','editor'], true); }
function can_delete_publications(string $role): bool { return $role === 'admin'; }

function slugify(string $title): string {
    $s = strtolower(trim($title));
    $s = preg_replace('/[^a-z0-9]+/i', '-', $s);
    $s = trim((string)$s, '-');
    if ($s === '') $s = 'post';
    return $s . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
}

function save_image(?array $file): ?string {
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 3 * 1024 * 1024) return null;
    $info = @getimagesize($file['tmp_name']);
    if ($info === false) return null;
    $type = $info[2];
    $map = [
        IMAGETYPE_JPEG => '.jpg',
        IMAGETYPE_PNG => '.png',
        IMAGETYPE_WEBP => '.webp',
    ];
    if (!isset($map[$type])) return null;
    $dir = __DIR__ . '/uploads/publications';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $filename = 'p' . bin2hex(random_bytes(6)) . $map[$type];
    $path = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $path)) return null;
    return 'uploads/publications/' . $filename;
}

$action = $_POST['action'] ?? '';
try {
    if ($action === 'create') {
        if (!can_manage_publications($role)) { throw new RuntimeException('Unauthorized'); }
        $title = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
        if ($role !== 'admin') { $status = 'draft'; }
        if ($title === '' || $content === '') throw new RuntimeException('Invalid input');
        $slug = slugify($title);
        $image = save_image($_FILES['image'] ?? null);
        $stmt = $pdo->prepare("INSERT INTO blogs (title, slug, content, author_id, image_path, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $slug, $content, (int)$_SESSION['user_id'], $image, $status, $status==='published'?date('Y-m-d H:i:s'):null]);
    } elseif ($action === 'update') {
        if (!can_manage_publications($role)) { throw new RuntimeException('Unauthorized'); }
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) throw new RuntimeException('Invalid id');
        $title = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
        if ($role !== 'admin') { $status = 'draft'; }
        $image = save_image($_FILES['image'] ?? null);
        if ($image) {
            $stmt = $pdo->prepare("UPDATE blogs SET title=?, content=?, image_path=?, status=?, published_at=? WHERE id=?");
            $stmt->execute([$title, $content, $image, $status, $status==='published'?date('Y-m-d H:i:s'):null, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE blogs SET title=?, content=?, status=?, published_at=? WHERE id=?");
            $stmt->execute([$title, $content, $status, $status==='published'?date('Y-m-d H:i:s'):null, $id]);
        }
    } elseif ($action === 'delete') {
        if (!can_delete_publications($role)) { throw new RuntimeException('Unauthorized'); }
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM blogs WHERE id=?");
            $stmt->execute([$id]);
        }
    } elseif ($action === 'approve_idea') {
        if (!can_manage_publications($role)) { throw new RuntimeException('Unauthorized'); }
        $idea_id = (int)($_POST['idea_id'] ?? 0);
        if ($idea_id <= 0) throw new RuntimeException('Invalid idea');
        $stmt = $pdo->prepare("SELECT name, email, title, content FROM ideas WHERE id=? AND status='pending' LIMIT 1");
        $stmt->execute([$idea_id]);
        $idea = $stmt->fetch();
        if ($idea) {
            $slug = slugify($idea['title']);
            $stmt2 = $pdo->prepare("INSERT INTO blogs (title, slug, content, author_id, status, published_at) VALUES (?, ?, ?, ?, 'draft', NULL)");
            $stmt2->execute([$idea['title'], $slug, $idea['content'], (int)$_SESSION['user_id']]);
            $pdo->prepare("UPDATE ideas SET status='approved', approved_at=NOW() WHERE id=?")->execute([$idea_id]);
        }
    }
} catch (Throwable $e) {
}
header('Location: dashboard_new.php#publications-content');
exit;
