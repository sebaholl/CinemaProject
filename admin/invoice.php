<?php
declare(strict_types=1);

require_once __DIR__ . '/_guard.php';

$repository = new InvoiceRepository($pdo);

$invoiceId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$bookingId = filter_var(
    $_GET['booking'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$invoice = $invoiceId
    ? $repository->findById($invoiceId)
    : ($bookingId ? $repository->findByBookingId($bookingId) : null);

if ($invoice === null) {
    http_response_code(404);
    exit('Invoice not found.');
}

$lines = $repository->lines((int) $invoice['invoice_id']);
$seats = $invoice['booking_id'] === null
    ? ''
    : (
        $invoice['booking_status'] === 'cancelled'
            ? 'Released'
            : $repository->seatLabels((int) $invoice['booking_id'])
    );

$backUrl = url('admin/invoices.php');
$flash = admin_take_flash();
$pageTitle = 'Invoice #' . $invoice['invoice_id'];
$adminPage = 'invoices';

require __DIR__ . '/../templates/admin/header.php';
require __DIR__ . '/../templates/invoice.php';
require __DIR__ . '/../templates/admin/footer.php';