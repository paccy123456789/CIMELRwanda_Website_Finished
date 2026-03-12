<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/db.php';

function redirect_back(string $fallback = 'index.php'): void {
    $target = $fallback;
    if (!empty($_POST['redirect'])) {
        $base = basename((string)$_POST['redirect']);
        if (preg_match('/^[a-zA-Z0-9._-]+\.php$/', $base)) {
            $target = $base;
        }
    } elseif (!empty($_SERVER['HTTP_REFERER'])) {
        $ref = parse_url((string)$_SERVER['HTTP_REFERER'], PHP_URL_PATH);
        if ($ref) {
            $base = basename($ref);
            if (preg_match('/^[a-zA-Z0-9._-]+\.php$/', $base)) $target = $base;
        }
    }
    header('Location: ' . $target . '?subscribed=1');
    exit;
}

$email = isset($_POST['email']) ? trim((string)$_POST['email']) : '';
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['subscription_flash'] = 'Please enter a valid email address.';
    redirect_back();
}

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS newsletter_subscribers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (email) VALUES (?) 
                           ON DUPLICATE KEY UPDATE email = VALUES(email)");
    $stmt->execute([$email]);
    $_SESSION['subscription_flash'] = 'You have been subscribed successfully.';
} catch (Throwable $e) {
    $_SESSION['subscription_flash'] = 'Subscription failed. Please try again later.';
}

redirect_back();
?>
