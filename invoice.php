<?php
require_once __DIR__ . '/db.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$invoice = null;
$items = [];
if ($id > 0) {
    try {
        $stmt = $pdo->prepare('SELECT i.*, c.name AS client_name, c.email AS client_email, c.phone AS client_phone, c.industry AS client_industry, c.image_path AS client_image FROM invoices i JOIN clients c ON c.id = i.client_id WHERE i.id = ? LIMIT 1');
        $stmt->execute([$id]);
        $invoice = $stmt->fetch();
        if ($invoice) {
            $it = $pdo->prepare('SELECT description, quantity, unit_price, amount FROM invoice_items WHERE invoice_id = ?');
            $it->execute([$id]);
            $items = $it->fetchAll();
        }
    } catch (Throwable $e) {
        $invoice = null;
        $items = [];
    }
}
if (!$invoice) {
    http_response_code(404);
    echo 'Invoice not found.';
    exit;
}
function fmt($v) {
    return number_format((float)$v, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice <?php echo htmlspecialchars($invoice['number'], ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <style>
        .invoice-container { max-width: 900px; margin: 30px auto; background: #fff; border: 1px solid #eee; border-radius: 8px; padding: 30px; }
        .invoice-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .brand { font-weight: 700; font-size: 24px; color: #337A83; }
        .brand-logo { height: 40px; width: auto; display: inline-block; }
        .client-box { display:flex; align-items:center; }
        .client-box img { width: 48px; height: 48px; object-fit: cover; border-radius: 50%; margin-right: 10px; border: 2px solid rgba(0,0,0,0.05); }
        .invoice-meta { text-align: right; }
        .table thead { background: #f8f9fa; }
        .totals { max-width: 300px; margin-left: auto; }
        .print-btn { position: fixed; right: 20px; bottom: 20px; }
        .badge { display: inline-block; padding: 0.35em 0.65em; font-size: 0.75em; border-radius: 999px; font-weight: 700; letter-spacing: 0.3px; border: 1px solid rgba(0,0,0,0.12); }
        .badge-status-draft { background-color: #495057; color: #fff; }
        .badge-status-sent { background-color: #0d6efd; color: #fff; }
        .badge-status-paid { background-color: #198754; color: #fff; }
        .badge-status-overdue { background-color: #dc3545; color: #fff; }
        @media print {
            .print-btn, .back-link { display: none !important; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .invoice-container { border: none; box-shadow: none; }
        }
    </style>
</head>
<body class="bg-light">
    <div class="invoice-container">
        <div class="invoice-header">
            <div class="d-flex align-items-center">
                <a href="dashboard.php#invoices-content" class="btn btn-outline-secondary back-link me-3"><i class="bi bi-arrow-left"></i> Back</a>
                <img src="img/logo.jpg" alt="Company Logo" class="brand-logo me-2">
                <div>
                    <div class="brand">CONSULT</div>
                    <small>Invoice #: <?php echo htmlspecialchars($invoice['number'], ENT_QUOTES, 'UTF-8'); ?></small>
                </div>
                <?php
                $statusClassLeft = 'badge-status-draft';
                if ($invoice['status'] === 'paid') $statusClassLeft = 'badge-status-paid';
                elseif ($invoice['status'] === 'overdue') $statusClassLeft = 'badge-status-overdue';
                elseif ($invoice['status'] === 'sent') $statusClassLeft = 'badge-status-sent';
                // Inline style fallback to guarantee visibility regardless of external CSS
                $statusStyleLeft = 'padding:0.35em 0.65em;font-size:0.75em;border-radius:999px;font-weight:700;letter-spacing:0.3px;border:1px solid rgba(0,0,0,0.12);';
                if ($invoice['status'] === 'paid') $statusStyleLeft .= 'background-color:#198754;color:#fff;';
                elseif ($invoice['status'] === 'overdue') $statusStyleLeft .= 'background-color:#dc3545;color:#fff;';
                elseif ($invoice['status'] === 'sent') $statusStyleLeft .= 'background-color:#0d6efd;color:#fff;';
                else $statusStyleLeft .= 'background-color:#495057;color:#fff;';
                ?>
                <span class="badge <?php echo $statusClassLeft; ?> ms-2" style="<?php echo $statusStyleLeft; ?>"><?php echo htmlspecialchars(ucfirst($invoice['status']), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="invoice-meta">
                <div><strong>Issue Date:</strong> <?php echo htmlspecialchars($invoice['issue_date'], ENT_QUOTES, 'UTF-8'); ?></div>
                <?php if (!empty($invoice['due_date'])): ?>
                <div><strong>Due Date:</strong> <?php echo htmlspecialchars($invoice['due_date'], ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <?php
                $statusClass = 'badge-status-draft';
                if ($invoice['status'] === 'paid') $statusClass = 'badge-status-paid';
                elseif ($invoice['status'] === 'overdue') $statusClass = 'badge-status-overdue';
                elseif ($invoice['status'] === 'sent') $statusClass = 'badge-status-sent';
                $statusStyle = 'padding:0.35em 0.65em;font-size:0.75em;border-radius:999px;font-weight:700;letter-spacing:0.3px;border:1px solid rgba(0,0,0,0.12);';
                if ($invoice['status'] === 'paid') $statusStyle .= 'background-color:#198754;color:#fff;';
                elseif ($invoice['status'] === 'overdue') $statusStyle .= 'background-color:#dc3545;color:#fff;';
                elseif ($invoice['status'] === 'sent') $statusStyle .= 'background-color:#0d6efd;color:#fff;';
                else $statusStyle .= 'background-color:#495057;color:#fff;';
                ?>
                <div><strong>Status:</strong> <span class="badge <?php echo $statusClass; ?>" style="<?php echo $statusStyle; ?>"><?php echo htmlspecialchars(ucfirst($invoice['status']), ENT_QUOTES, 'UTF-8'); ?></span></div>
            </div>
        </div>
        <hr>
        <div class="row mb-3">
            <div class="col-md-6">
                <h5 class="mb-2">Billed To</h5>
                <div class="client-box">
                    <?php if (!empty($invoice['client_image'])): ?>
                    <img src="<?php echo htmlspecialchars($invoice['client_image'], ENT_QUOTES, 'UTF-8'); ?>" alt="">
                    <?php endif; ?>
                    <div>
                        <div class="fw-bold"><?php echo htmlspecialchars($invoice['client_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php if (!empty($invoice['client_email'])): ?><div><?php echo htmlspecialchars($invoice['client_email'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                        <?php if (!empty($invoice['client_phone'])): ?><div><?php echo htmlspecialchars($invoice['client_phone'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                        <?php if (!empty($invoice['client_industry'])): ?><small class="text-muted"><?php echo htmlspecialchars($invoice['client_industry'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-md-end">
                <h5 class="mb-2">From</h5>
                <div class="fw-bold">CiMEL Rwanda</div>
                <div>info@example.com</div>
                <div>+012 345 6789</div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th style="width:120px" class="text-end">Qty</th>
                        <th style="width:160px" class="text-end">Unit Price (<?php echo htmlspecialchars($invoice['currency'], ENT_QUOTES, 'UTF-8'); ?>)</th>
                        <th style="width:160px" class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($it['description'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="text-end"><?php echo htmlspecialchars($it['quantity'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="text-end"><?php echo htmlspecialchars(fmt($it['unit_price']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="text-end"><?php echo htmlspecialchars(fmt($it['amount']), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="totals mt-3">
            <div class="d-flex justify-content-between">
                <div>Subtotal</div>
                <div><?php echo htmlspecialchars(fmt($invoice['subtotal']), ENT_QUOTES, 'UTF-8'); ?> <?php echo htmlspecialchars($invoice['currency'], ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
            <div class="d-flex justify-content-between">
                <div>Tax (<?php echo htmlspecialchars(fmt($invoice['tax_percent']), ENT_QUOTES, 'UTF-8'); ?>%)</div>
                <div><?php echo htmlspecialchars(fmt($invoice['tax_amount']), ENT_QUOTES, 'UTF-8'); ?> <?php echo htmlspecialchars($invoice['currency'], ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
            <div class="d-flex justify-content-between fw-bold fs-5">
                <div>Total</div>
                <div><?php echo htmlspecialchars(fmt($invoice['total']), ENT_QUOTES, 'UTF-8'); ?> <?php echo htmlspecialchars($invoice['currency'], ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
        </div>
        <?php if (!empty($invoice['notes'])): ?>
        <div class="mt-4">
            <h6>Payment Details</h6>
            <div class="border rounded p-3">
                <p class="mb-2">Please send payment to:</p>
                <p class="mb-1 fw-bold">CiMEL Rwanda</p>
                <p class="mb-0"><?php echo nl2br(htmlspecialchars($invoice['notes'], ENT_QUOTES, 'UTF-8')); ?></p>
            </div>
        </div>
        <?php endif; ?>
        <hr>
        <div class="d-flex justify-content-between align-items-center">
            <a href="dashboard.php#invoices-content" class="back-link btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
            <button class="btn btn-primary print-btn" onclick="window.print()"><i class="bi bi-file-earmark-pdf"></i> Download PDF</button>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
