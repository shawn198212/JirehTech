<?php
declare(strict_types=1);
require __DIR__.'/owner-lib.php';
requireOwner();
require __DIR__ . '/quotation-lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    quotation_json(['ok' => false, 'message' => 'POST is required.'], 405);
}

$pdo = quotation_db();
$config = quotation_config();
if (!$pdo || empty($config['write_enabled'])) {
    quotation_json([
        'ok' => false,
        'demo' => true,
        'message' => 'Preview works, but MySQL is not connected yet.'
    ], 503);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    quotation_json(['ok' => false, 'message' => 'Invalid request.'], 400);
}

$date = (string)($input['quotation_date'] ?? '');
$customer = trim((string)($input['customer_name'] ?? ''));
$items = $input['items'] ?? [];
if (!$date || !$customer || !is_array($items) || count($items) < 1) {
    quotation_json(['ok' => false, 'message' => 'Date, customer and at least one item are required.'], 422);
}

$subtotal = 0.0;
foreach ($items as $item) {
    $subtotal += max(0, (float)($item['line_total'] ?? 0));
}
$tax = max(0, (float)($input['tax'] ?? 0));
$grandTotal = $subtotal + $tax;

try {
    $pdo->beginTransaction();
    $number = quotation_next_number($pdo, $date);
    $stmt = $pdo->prepare("INSERT INTO quotations
        (quotation_no, quotation_date, due_date, customer_name, customer_location,
         attention, work_completed, payment_notes, important_notes, subtotal, tax,
         grand_total, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $number,
        $date,
        trim((string)($input['due_date'] ?? 'Upon Receipt')),
        $customer,
        trim((string)($input['customer_location'] ?? '')),
        trim((string)($input['attention'] ?? '')),
        trim((string)($input['work_completed'] ?? '')),
        trim((string)($input['payment_notes'] ?? '')),
        trim((string)($input['important_notes'] ?? '')),
        $subtotal,
        $tax,
        $grandTotal,
        in_array(($input['status'] ?? ''), ['Draft','Sent','Accepted','Paid','Cancelled'], true)
            ? $input['status'] : 'Draft',
    ]);
    $quotationId = (int)$pdo->lastInsertId();
    $itemStmt = $pdo->prepare("INSERT INTO quotation_items
        (quotation_id, line_no, description, quantity, unit_price, display_amount, line_total)
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach (array_values($items) as $index => $item) {
        $lineTotal = max(0, (float)($item['line_total'] ?? 0));
        $itemStmt->execute([
            $quotationId,
            $index + 1,
            trim((string)($item['description'] ?? '')),
            trim((string)($item['quantity'] ?? '1')),
            is_numeric($item['unit_price'] ?? null) ? (float)$item['unit_price'] : null,
            trim((string)($item['display_amount'] ?? number_format($lineTotal, 2))),
            $lineTotal,
        ]);
    }
    $pdo->commit();
    quotation_json([
        'ok' => true,
        'id' => $quotationId,
        'quotation_no' => $number,
        'subtotal' => $subtotal,
        'grand_total' => $grandTotal,
    ]);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Quotation save error: ' . $error->getMessage());
    quotation_json(['ok' => false, 'message' => 'The quotation could not be saved.'], 500);
}
