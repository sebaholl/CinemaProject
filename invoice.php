<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = Database::getInstance()->getConnection();
$auth = new Auth($pdo);
$auth->requireLogin();

$user = $auth->currentUser();

if ($user === null || $user['role'] !== 'customer') {
    http_response_code(403);
    exit('Customer account required.');
}

$bookingId = filter_var(
    $_GET['booking'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$repository = new InvoiceRepository($pdo);
$invoice = $bookingId
    ? $repository->findByBookingId($bookingId)
    : null;

if ($invoice === null || (int) $invoice['customer_id'] !== (int) $user['id']) {
    http_response_code(404);
    exit('Invoice not found.');
}

$lines = [];
$seats = $invoice['booking_status'] === 'cancelled'
    ? 'Released'
    : $repository->seatLabels((int) $bookingId);

$backUrl = url('profile.php');
$pageTitle = 'Invoice #' . $invoice['invoice_id'];
$currentPage = '';

header('Cache-Control: private, no-store');

require __DIR__ . '/templates/layout/header.php';
require __DIR__ . '/templates/invoice.php';
require __DIR__ . '/templates/layout/footer.php';