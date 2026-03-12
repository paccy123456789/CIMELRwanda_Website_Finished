<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';

$role = isset($_SESSION['user_role']) ? (string)$_SESSION['user_role'] : 'viewer';
function can_manage_publications(string $role): bool { return in_array($role, ['admin','editor', 'super_admin'], true); }

function notify_subscribers(PDO $pdo, int $pubId, string $title, string $snippet): void {
    $stmt = $pdo->query("SELECT email FROM newsletter_subscribers");
    $emails = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($emails)) return;
    $base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/consultancy website/publication_detail.php?id=' . $pubId;
    $url = str_replace(' ', '%20', $base);
    $subject = 'New Publication: ' . $title;
    $body = '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#222;"><h2 style="margin:0 0 12px 0;">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2><p>' . htmlspecialchars($snippet, ENT_QUOTES, 'UTF-8') . '</p><p><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0d6efd;color:#fff;padding:10px 16px;border-radius:4px;text-decoration:none;">Read Publication</a></p><p style="font-size:12px;color:#666;">You received this because you subscribed to updates.</p></div>';
    $headers = "MIME-Version: 1.0\r\n" .
               "Content-type: text/html; charset=UTF-8\r\n" .
               "From: CiMEL Rwanda <no-reply@yourconsultancy.com>\r\n";
    foreach ($emails as $to) {
        @mail($to, $subject, $body, $headers);
    }
}

function save_publication_image(?array $file): ?string {
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 5 * 1024 * 1024) return null; // 5MB limit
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
    $filename = 'pub_' . bin2hex(random_bytes(8)) . $map[$type];
    $path = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $path)) return null;
    return 'uploads/publications/' . $filename;
}

$action = $_POST['action'] ?? '';
try {
    if (!can_manage_publications($role)) {
        throw new RuntimeException('You do not have permission to manage publications.');
    }

    if ($action === 'create') {
        $title = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
        
        if ($title === '' || $content === '') {
            throw new RuntimeException('Title and content are required.');
        }

        $image_path = save_publication_image($_FILES['image'] ?? null);
        $published_at = ($status === 'published') ? date('Y-m-d H:i:s') : null;

        $stmt = $pdo->prepare("INSERT INTO publications (title, content, author_id, image_path, status, published_at) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $content, (int)$_SESSION['user_id'], $image_path, $status, $published_at]);
        $newId = (int)$pdo->lastInsertId();
        $_SESSION['flash'] = 'Publication created successfully.';
        if ($status === 'published') {
            $snippet = mb_substr(strip_tags($content), 0, 160) . (mb_strlen($content) > 160 ? '...' : '');
            notify_subscribers($pdo, $newId, $title, $snippet);
        }

    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) throw new RuntimeException('Invalid publication ID.');
        
        $prevStatus = 'draft';
        $check = $pdo->prepare("SELECT status FROM publications WHERE id = ?");
        $check->execute([$id]);
        $row = $check->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['status'])) $prevStatus = $row['status'];
        
        $title = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';

        if ($title === '' || $content === '') {
            throw new RuntimeException('Title and content are required.');
        }

        $image_path = save_publication_image($_FILES['image'] ?? null);
        $published_at = ($status === 'published') ? date('Y-m-d H:i:s') : null;

        if ($image_path) {
            $stmt = $pdo->prepare("UPDATE publications SET title=?, content=?, image_path=?, status=?, published_at=? WHERE id=?");
            $stmt->execute([$title, $content, $image_path, $status, $published_at, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE publications SET title=?, content=?, status=?, published_at=? WHERE id=?");
            $stmt->execute([$title, $content, $status, $published_at, $id]);
        }
        $_SESSION['flash'] = 'Publication updated successfully.';
        if ($prevStatus !== 'published' && $status === 'published') {
            $snippet = mb_substr(strip_tags($content), 0, 160) . (mb_strlen($content) > 160 ? '...' : '');
            notify_subscribers($pdo, $id, $title, $snippet);
        }

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            // Optional: delete image file from server
            $stmtSelect = $pdo->prepare("SELECT image_path FROM publications WHERE id = ?");
            $stmtSelect->execute([$id]);
            $pub = $stmtSelect->fetch();
            if ($pub && $pub['image_path'] && file_exists(__DIR__ . '/' . $pub['image_path'])) {
                unlink(__DIR__ . '/' . $pub['image_path']);
            }

            $stmt = $pdo->prepare("DELETE FROM publications WHERE id=?");
            $stmt->execute([$id]);
            $_SESSION['flash'] = 'Publication deleted successfully.';
        }
    }
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Error: ' . $e->getMessage();
}

header('Location: dashboard.php#publications');
exit;
