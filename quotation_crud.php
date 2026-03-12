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
    if ($action === 'create') {
        $client_id = (int)$_POST['client_id'];
        $quotation_number = trim($_POST['quotation_number']);
        $issue_date = $_POST['issue_date'];
        $notes = trim($_POST['notes'] ?? '');
        $items = $_POST['items'] ?? [];

        if (empty($client_id) || empty($quotation_number) || empty($items)) {
            throw new RuntimeException("Missing required fields.");
        }

        $pdo->beginTransaction();

        // Calculate total amount
        $total_amount = 0;
        foreach ($items as $item) {
            $total_amount += (float)$item['quantity'] * (float)$item['unit_price'];
        }

        // Insert Quotation
        $stmt = $pdo->prepare("INSERT INTO quotations (client_id, quotation_number, issue_date, total_amount, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$client_id, $quotation_number, $issue_date, $total_amount, $notes]);
        $quotation_id = (int)$pdo->lastInsertId();

        // Insert Items
        $stmtItem = $pdo->prepare("INSERT INTO quotation_items (quotation_id, description, quantity, unit_price, amount) VALUES (?, ?, ?, ?, ?)");
        foreach ($items as $item) {
            $amt = (float)$item['quantity'] * (float)$item['unit_price'];
            $stmtItem->execute([$quotation_id, $item['description'], $item['quantity'], $item['unit_price'], $amt]);
        }

        $pdo->commit();
        $_SESSION['flash'] = "Quotation created successfully.";

    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM quotations WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash'] = "Quotation deleted.";

    } elseif ($action === 'send_email') {
        $id = (int)$_POST['id'];
        // This is a placeholder for actual email logic. 
        // In a real environment, you would generate the PDF and attach it using PHPMailer.
        $stmt = $pdo->prepare("UPDATE quotations SET status = 'sent' WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash'] = "Quotation marked as sent to client.";
    }

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['flash'] = "Error: " . $e->getMessage();
}

header("Location: dashboard.php#quotations");
exit;
