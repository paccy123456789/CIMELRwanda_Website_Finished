<?php
require_once __DIR__ . '/db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) exit("Invalid ID");

try {
    $stmt = $pdo->prepare("SELECT q.*, c.name AS client_name, c.email AS client_email, c.phone AS client_phone FROM quotations q JOIN clients c ON q.client_id = c.id WHERE q.id = ?");
    $stmt->execute([$id]);
    $q = $stmt->fetch();

    if (!$q) exit("Quotation not found");

    $stmtItems = $pdo->prepare("SELECT * FROM quotation_items WHERE quotation_id = ?");
    $stmtItems->execute([$id]);
    $items = $stmtItems->fetchAll();

} catch (PDOException $e) {
    exit("Database error");
}

// Simple HTML structure for the PDF (printable view)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Quotation <?php echo $q['quotation_number']; ?></title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; margin: 40px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #337A83; padding-bottom: 20px; }
        .logo { font-size: 28px; font-weight: bold; color: #337A83; }
        .info { margin-top: 30px; display: flex; justify-content: space-between; }
        .table { width: 100%; border-collapse: collapse; margin-top: 40px; }
        .table th, .table td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        .table th { background-color: #337A83; color: white; }
        .total { text-align: right; margin-top: 20px; font-size: 20px; font-weight: bold; }
        .footer { margin-top: 50px; font-size: 12px; color: #777; text-align: center; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #337A83; color: white; border: none; cursor: pointer; border-radius: 5px;">Print / Save as PDF</button>
    </div>

    <div class="header">
        <div class="logo">CiMEL Rwanda</div>
        <div style="text-align: right;">
            <h2 style="margin: 0;">QUOTATION</h2>
            <p style="margin: 5px 0;"># <?php echo htmlspecialchars($q['quotation_number']); ?></p>
        </div>
    </div>

    <div class="info">
        <div>
            <strong>FROM:</strong><br>
            CiMEL Rwanda<br>
            Kigali, Rwanda<br>
            Email: info@cimel.rw
        </div>
        <div style="text-align: right;">
            <strong>TO:</strong><br>
            <?php echo htmlspecialchars($q['client_name']); ?><br>
            <?php echo htmlspecialchars($q['client_email']); ?><br>
            <?php echo htmlspecialchars($q['client_phone']); ?>
        </div>
    </div>

    <div style="margin-top: 20px;">
        <strong>Date:</strong> <?php echo $q['issue_date']; ?>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Items</th>
                <th style="width: 100px;">Quantity</th>
                <th style="width: 150px;">Unit Price</th>
                <th style="width: 150px;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['description']); ?></td>
                <td><?php echo number_format((float)$item['quantity'], 1); ?></td>
                <td>RWF <?php echo number_format((float)$item['unit_price'], 0); ?></td>
                <td>RWF <?php echo number_format((float)$item['amount'], 0); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="total">
        Total Amount: RWF <?php echo number_format((float)$q['total_amount'], 0); ?>
    </div>

    <?php if ($q['notes']): ?>
    <div style="margin-top: 40px;">
        <strong>Notes:</strong><br>
        <?php echo nl2br(htmlspecialchars($q['notes'])); ?>
    </div>
    <?php endif; ?>

    <div class="footer">
        Thank you for your business!<br>
        This is a computer-generated document.
    </div>
</body>
</html>
