<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';

$action = $_POST['action'] ?? '';

try {
    if ($action === 'send') {
        $sender_id = $_SESSION['user_id'];
        $recipient_id = !empty($_POST['recipient_id']) ? (int)$_POST['recipient_id'] : null;
        $content = trim((string)($_POST['content'] ?? ''));

        if ($content === '') throw new RuntimeException('Message content cannot be empty');

        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, recipient_id, content) VALUES (?, ?, ?)");
        $stmt->execute([$sender_id, $recipient_id, $content]);
        
        $_SESSION['flash'] = 'Message sent';
    }
} catch (Throwable $e) {
    $_SESSION['flash'] = 'Operation failed: ' . $e->getMessage();
}

header('Location: dashboard.php#messages');
exit;
?>