<?php
require_once 'includes/app.php';
require_once 'includes/simple_pdf.php';

if (!isLoggedIn()) {
    setFlashMessage('error', 'Please sign in first.');
    redirect('login.php');
}

$orderId = (int) ($_GET['id'] ?? 0);
$download = isset($_GET['download']) && $_GET['download'] === '1';
$order = null;
$orderItems = [];

if ($orderId <= 0 || !$pdo) {
    setFlashMessage('error', 'Invalid PDF invoice request.');
    redirect('order_history.php');
}

if (isAdmin()) {
    $statement = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $statement->execute([$orderId]);
} else {
    $statement = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
    $statement->execute([$orderId, $_SESSION['user_id']]);
}

$order = $statement->fetch();

if (!$order) {
    setFlashMessage('error', 'Invoice not found.');
    redirect('order_history.php');
}

$itemStatement = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
$itemStatement->execute([$orderId]);
$orderItems = $itemStatement->fetchAll();

$seller = getStoreProfile();
$invoiceNumber = generateInvoiceNumber($order['id'], $order['created_at']);
$paymentReference = generatePaymentReference($order['id'], $order['created_at']);
$fileName = strtolower($invoiceNumber) . '.pdf';
$subtotal = (float) $order['total_amount'];
$shippingFee = 0.00;
$paidAmount = $subtotal + $shippingFee;

$pdf = new SimplePdf();
$pdf->addPage();

function drawInvoiceHeader($pdf, $seller, $order, $invoiceNumber, $paymentReference)
{
    $pdf->setFillColor(38, 61, 124);
    $pdf->rect(12, 12, 186, 28, 'F');
    $pdf->setTextColor(255, 255, 255);
    $pdf->text(18, 21, 'URPhone', 24, true);
    $pdf->text(18, 31, 'Validated E-INVOICE', 10, false);

    $pdf->setTextColor(255, 255, 255);
    $pdf->text(140, 21, $invoiceNumber, 12, true);
    $pdf->text(140, 29, 'Issued: ' . formatDateTimeValue($order['created_at']), 9, false);

    $pdf->setLineWidth(0.2);
    $pdf->setFillColor(247, 249, 253);
    $pdf->setDrawColor(214, 220, 235);
    $pdf->rect(15, 44, 88, 48, 'F');
    $pdf->rect(15, 44, 88, 48, 'S');
    $pdf->setTextColor(20, 28, 45);
    $pdf->text(18, 52, 'Supplier', 11, true);
    $pdf->text(18, 58, $seller['name'], 10, true);
    $pdf->text(18, 64, 'Business Reg: ' . $seller['business_registration'], 8, false);
    $pdf->text(18, 69, 'Tax ID: ' . $seller['tax_id'], 8, false);
    $pdf->text(18, 74, 'SST Reg: ' . $seller['sst_registration'], 8, false);
    $pdf->wrappedText(18, 79, implode(', ', $seller['address_lines']), 84, 8, false, 4);

    $pdf->setFillColor(255, 255, 255);
    $pdf->rect(107, 44, 88, 48, 'F');
    $pdf->setFillColor(247, 249, 253);
    $pdf->rect(107, 44, 88, 48, 'S');
    $pdf->setTextColor(20, 28, 45);
    $pdf->text(110, 52, 'Bill To', 11, true);
    $pdf->text(110, 58, $order['customer_name'], 10, true);
    $pdf->text(110, 64, $order['customer_email'], 8, false);
    $pdf->text(110, 69, 'Phone: ' . $order['phone'], 8, false);
    $pdf->wrappedText(110, 74, 'Address: ' . $order['address'], 78, 8, false, 4);
}

function drawTableHeader($pdf, $y)
{
    $pdf->setFillColor(237, 242, 255);
    $pdf->setDrawColor(214, 220, 235);
    $pdf->rect(15, $y, 180, 10, 'B');
    $pdf->line(31, $y, 31, $y + 10);
    $pdf->line(113, $y, 113, $y + 10);
    $pdf->line(138, $y, 138, $y + 10);
    $pdf->line(162, $y, 162, $y + 10);

    $pdf->setTextColor(20, 28, 45);
    $pdf->text(18, $y + 6.5, 'No', 10, true);
    $pdf->text(34, $y + 6.5, 'Description', 10, true);
    $pdf->text(116, $y + 6.5, 'Unit Price', 10, true);
    $pdf->text(141, $y + 6.5, 'Qty', 10, true);
    $pdf->text(165, $y + 6.5, 'Amount', 10, true);
}

function drawInvoiceFooter($pdf, $seller, $y)
{
    $pdf->setFillColor(250, 251, 254);
    $pdf->setDrawColor(214, 220, 235);
    $pdf->rect(15, $y, 180, 20, 'B');
    $pdf->setTextColor(20, 28, 45);
    $pdf->text(18, $y + 7, 'Thank you for shopping with URPhone.', 10, true);
    $pdf->text(18, $y + 13, 'This is a computer-generated e-invoice and no signature is required.', 9, false);
    $pdf->text(18, $y + 18, 'Contact: ' . $seller['email'] . ' | ' . $seller['phone'] . ' | ' . $seller['website'], 9, false);
}

drawInvoiceHeader($pdf, $seller, $order, $invoiceNumber, $paymentReference);

drawTableHeader($pdf, 112);

$rowY = 122;
$rowNumber = 1;

foreach ($orderItems as $item) {
    $descriptionLines = $pdf->wrapText($item['item_name'], 76, 9);
    $lineCount = max(1, count($descriptionLines));
    $rowHeight = max(10, $lineCount * 5 + 3);

    if ($rowY + $rowHeight > 230) {
        drawInvoiceFooter($pdf, $seller, 260);
        $pdf->addPage();
        drawInvoiceHeader($pdf, $seller, $order, $invoiceNumber, $paymentReference);
        drawTableHeader($pdf, 126);
        $rowY = 136;
    }

    $pdf->setFillColor(255, 255, 255);
    $pdf->setDrawColor(224, 229, 241);
    $pdf->rect(15, $rowY, 180, $rowHeight, 'B');
    $pdf->line(31, $rowY, 31, $rowY + $rowHeight);
    $pdf->line(113, $rowY, 113, $rowY + $rowHeight);
    $pdf->line(138, $rowY, 138, $rowY + $rowHeight);
    $pdf->line(162, $rowY, 162, $rowY + $rowHeight);

    $pdf->setTextColor(20, 28, 45);
    $pdf->text(18, $rowY + 7, (string) $rowNumber, 9, false);
    $pdf->wrappedText(34, $rowY + 7, $item['item_name'], 76, 9, false, 5);
    $pdf->text(116, $rowY + 7, formatPrice($item['unit_price']), 9, false);
    $pdf->text(144, $rowY + 7, (string) (int) $item['quantity'], 9, false);
    $pdf->text(165, $rowY + 7, formatPrice($item['line_total']), 9, false);

    $rowY += $rowHeight;
    $rowNumber++;
}

$summaryTop = $rowY + 10;
if ($summaryTop < 200) {
    $summaryTop = 200;
}

$pdf->setFillColor(247, 249, 253);
$pdf->setDrawColor(214, 220, 235);
$pdf->rect(15, $summaryTop, 98, 36, 'B');
$pdf->setTextColor(20, 28, 45);
$pdf->text(18, $summaryTop + 8, 'Notes', 11, true);
$pdf->text(18, $summaryTop + 16, '- Goods sold are non-returnable after successful payment.', 9, false);
$pdf->text(18, $summaryTop + 22, '- Please keep this invoice for warranty and support.', 9, false);
$pdf->text(18, $summaryTop + 28, '- Payment reference: ' . $paymentReference, 9, false);

$pdf->setFillColor(255, 255, 255);
$pdf->setDrawColor(214, 220, 235);
$pdf->rect(120, $summaryTop, 75, 36, 'B');
$pdf->setTextColor(20, 28, 45);
$pdf->text(124, $summaryTop + 8, 'Amount Summary', 11, true);
$pdf->text(124, $summaryTop + 15, 'Subtotal', 9, false);
$pdf->textRight(194, $summaryTop + 15, formatPrice($order['total_amount'] - $order['shipping_fee']), 9, true);
$pdf->text(124, $summaryTop + 21, 'Shipping Fee', 9, false);
$pdf->textRight(194, $summaryTop + 21, formatPrice($order['shipping_fee']), 9, true);
$pdf->line(124, $summaryTop + 25, 195, $summaryTop + 25);
$pdf->text(124, $summaryTop + 32, 'Total Paid', 11, true);
$pdf->textRight(194, $summaryTop + 32, formatPrice($order['total_amount']), 11, true);

drawInvoiceFooter($pdf, $seller, 260);

$pdf->output($fileName, $download);
