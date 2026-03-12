<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';
$role = isset($_SESSION['user_role']) ? (string)$_SESSION['user_role'] : 'viewer';
function can_manage_invoices(string $role): bool { return in_array($role, ['admin','editor'], true); }
if (!can_manage_invoices($role)) {
    header('Location: dashboard.php#invoices-content');
    exit;
}

function gen_number(PDO $pdo): string {
    do {
        $n = 'INV-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE number=?");
        $stmt->execute([$n]);
        $exists = (int)$stmt->fetchColumn() > 0;
    } while ($exists);
    return $n;
}

$action = $_POST['action'] ?? '';
try {
    if ($action === 'create') {
        $client_id = (int)($_POST['client_id'] ?? 0);
        $currency = trim((string)($_POST['currency'] ?? 'USD'));
        $issue_date = (string)($_POST['issue_date'] ?? date('Y-m-d'));
        $due_date = (string)($_POST['due_date'] ?? '');
        $tax_percent = (float)($_POST['tax_percent'] ?? 0);
        $notes = trim((string)($_POST['notes'] ?? ''));
        $items = $_POST['items'] ?? [];
        $number = gen_number($pdo);
        $subtotal = 0.0;
        foreach ($items as $it) {
            $qty = (float)($it['qty'] ?? 0);
            $price = (float)($it['price'] ?? 0);
            $subtotal += ($qty * $price);
        }
        $tax_amount = $subtotal * ($tax_percent / 100.0);
        $total = $subtotal + $tax_amount;
        $stmt = $pdo->prepare("INSERT INTO invoices (number, client_id, currency, issue_date, due_date, subtotal, tax_percent, tax_amount, total, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?)");
        $stmt->execute([$number, $client_id, $currency, $issue_date, ($due_date ?: null), $subtotal, $tax_percent, $tax_amount, $total, $notes]);
        $invoice_id = (int)$pdo->lastInsertId();
        $stmt2 = $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, amount) VALUES (?, ?, ?, ?, ?)");
        foreach ($items as $it) {
            $desc = trim((string)($it['description'] ?? 'Item'));
            $qty = (float)($it['qty'] ?? 0);
            $price = (float)($it['price'] ?? 0);
            $stmt2->execute([$invoice_id, $desc, $qty, $price, $qty * $price]);
        }
        header('Location: invoice.php?id=' . $invoice_id);
        exit;
    } elseif ($action === 'set_status') {
        $id = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? 'draft');
        if ($id > 0 && in_array($status, ['draft','sent','paid','overdue'], true)) {
            $stmt = $pdo->prepare("UPDATE invoices SET status=? WHERE id=?");
            $stmt->execute([$status, $id]);
        }
    }
} catch (Throwable $e) {
}
header('Location: dashboard.php#invoices-content');
exit;
