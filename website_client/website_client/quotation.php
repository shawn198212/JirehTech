<?php
declare(strict_types=1);
require __DIR__ . '/quotation-lib.php';
$config = quotation_config();
$dbConnected = quotation_db() instanceof PDO;
$dbReady = $dbConnected && !empty($config['write_enabled']);
$today = date('Y-m-d');
$displayNumber = 'INV-' . date('Y-m') . ' 001';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <title>Quotation Builder | Shan Jireh Enterprise</title>
    <link rel="icon" type="image/jpeg" href="Logo.jpeg">
    <link rel="stylesheet" href="style.css?v=3.2">
    <link rel="stylesheet" href="quotation.css?v=1.3">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body class="quotation-app">
    <?php if (!$dbReady): ?>
    <div class="setup-notice no-print">
        The quotation page is ready for visual testing and PDF printing. MySQL saving will activate after the private database details are added.
    </div>
    <?php endif; ?>

    <main class="quotation-workspace">
        <aside class="quotation-editor no-print">
            <h1>Quotation details</h1>
            <p>Type your quotation information, review the A4 preview, then print.</p>
            <div class="quotation-toolbar-actions">
                <span class="db-status <?= $dbReady ? 'ready' : 'demo' ?>">
                <?= $dbConnected ? 'MySQL configured' : 'Preview mode' ?>
                </span>
                <button type="button" class="q-btn secondary" id="new-quotation">New</button>
                <button type="button" class="q-btn" id="save-quotation" <?= $dbReady ? '' : 'disabled' ?>>Save</button>
                <button type="button" class="q-btn primary" id="print-quotation">Print / PDF</button>
            </div>

            <label>Header and quotation details
                <textarea id="custom-header" rows="7" placeholder="Type your company name, quotation number, date, address or any other header information here"></textarea>
            </label>
            <input type="hidden" id="quotation-date" value="<?= htmlspecialchars($today) ?>">
            <input type="hidden" id="due-date" value="">
            <div class="field-grid two">
                <label>Customer / company
                    <input type="text" id="customer-name" placeholder="Customer or company name">
                </label>
                <label>Location
                    <input type="text" id="customer-location" placeholder="Location">
                </label>
            </div>
            <label>Attention
                <input type="text" id="attention" placeholder="Contact person">
            </label>

            <div class="editor-heading">
                <h2>Items</h2>
                <button type="button" class="q-btn secondary small" id="add-item">+ Add item</button>
            </div>
            <div id="item-editor"></div>

            <label>Tax (RM)
                <input type="number" id="tax" min="0" step="0.01" value="0.00">
            </label>
            <label>Work completed / scope
                <textarea id="work-completed" rows="5" placeholder="Enter the work scope or completed work"></textarea>
            </label>
            <label>Payment information
                <textarea id="payment-notes" rows="5">Amount Due: RM0.00
Bank Name: Bank Simpanan Nasional (BSN)
Account Number: 01149-41-10010755-2
Account Holder: Shanmuganathan</textarea>
            </label>
            <label>Important notes
                <textarea id="important-notes" rows="4">Thank you for your support and trust in our services!
Please include the quotation number as the payment reference when making your bank transfer.</textarea>
            </label>
            <label>Status
                <select id="status">
                    <option>Draft</option><option>Sent</option><option>Accepted</option>
                    <option>Paid</option><option>Cancelled</option>
                </select>
            </label>
            <div id="form-message" role="status"></div>
        </aside>

        <section class="paper-wrap">
            <article class="quotation-paper" id="quotation-paper">
                <header class="permanent-document-header">
                    <img src="Logo.jpeg" alt="Shan Jireh Enterprise logo">
                    <div class="permanent-company-details">
                        <strong>SHAN JIREH ENTERPRISE</strong>
                        <span>EB-A2025082001277</span>
                        <address>
                            No. 33, Jalan Perjiranan 15/17,<br>
                            Bandar Dato Onn, 81100 Johor Bahru, Johor<br>
                            Tel: 017-7611050 &nbsp;|&nbsp; Email: shan@jireh-tech.my
                        </address>
                    </div>
                </header>
                <div class="custom-document-header" id="preview-custom-header"></div>
                <span id="preview-number" hidden><?= htmlspecialchars($displayNumber) ?></span>
                <span id="preview-date" hidden></span>
                <span id="preview-due" hidden></span>

                <section class="bill-to">
                    <h3>BILL TO</h3>
                    <p><strong id="preview-customer"></strong><span id="preview-location"></span><br>
                    <span id="preview-attention"></span></p>
                </section>

                <table class="document-items">
                    <thead><tr><th>NO.</th><th>DESCRIPTION</th><th>QTY</th><th>AMOUNT (RM)</th></tr></thead>
                    <tbody id="preview-items"></tbody>
                </table>

                <table class="document-totals">
                    <tr><th>Subtotal</th><td id="preview-subtotal">RM 0.00</td></tr>
                    <tr><th>Tax</th><td id="preview-tax">RM 0.00</td></tr>
                    <tr class="grand-total"><th>TOTAL AMOUNT DUE</th><td id="preview-total">RM 0.00</td></tr>
                </table>

                <section class="document-notes">
                    <h3>WORK COMPLETED</h3>
                    <p id="preview-work"></p>
                    <h3>PAYMENT INFORMATION</h3>
                    <p id="preview-payment"></p>
                    <h3>IMPORTANT NOTES</h3>
                    <p id="preview-notes"></p>
                </section>

                <footer>Thank you for your business&nbsp; • &nbsp;shan@jireh-tech.my&nbsp; • &nbsp;017-7611050</footer>
            </article>
        </section>
    </main>
    <script>window.QUOTATION_DB_READY = <?= $dbReady ? 'true' : 'false' ?>;</script>
    <script src="quotation.js?v=1.3"></script>
</body>
</html>
