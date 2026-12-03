<?php
declare(strict_types=1);

require_once __DIR__ . '/_guard.php';

$bookingId = filter_var(
    $_GET['booking'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$repository = new AdminBookingRepository($pdo);
$booking = $bookingId
    ? $repository->findById((int) $bookingId)
    : null;

if ($booking === null || $booking['invoice_id'] === null) {
    http_response_code(404);
    exit('Invoice not found.');
}

$seats = $booking['status'] === 'cancelled'
    ? 'Released'
    : implode(', ', $repository->seatLabels((int) $bookingId));

$flash = admin_take_flash();
$pageTitle = 'Invoice #' . $booking['invoice_id'];
$adminPage = 'bookings';

require __DIR__ . '/../templates/admin/header.php';
?>

<a class="underline"
   href="<?= e(url('admin/booking_view.php?id=' . (int) $bookingId)) ?>">
    ← Back to booking
</a>

<div class="mt-6 max-w-2xl rounded-xl bg-surface-container-low p-6">
    <h1 class="text-3xl font-bold">
        Invoice #<?= (int) $booking['invoice_id'] ?>
    </h1>
    <p class="mt-2 text-on-surface-variant">Mock checkout · No real payment taken</p>

    <dl class="mt-6 grid gap-4">
        <div><dt>Customer</dt><dd><?= e($booking['customer_name']) ?></dd></div>
        <div><dt>Email</dt><dd><?= e($booking['email']) ?></dd></div>
        <div><dt>Invoice date</dt><dd><?= e($booking['invoice_date']) ?></dd></div>
        <div><dt>Movie</dt><dd><?= e($booking['movie_title']) ?></dd></div>
        <div>
            <dt>Showing (UTC)</dt>
            <dd>
                <?= e($booking['screening_date']) ?>
                at <?= e(substr((string) $booking['screening_time'], 0, 5)) ?>
            </dd>
        </div>
        <div><dt>Seats</dt><dd><?= e($seats) ?></dd></div>
        <div><dt>Status</dt><dd><?= e($booking['status']) ?></dd></div>
        <div><dt>Invoice total</dt><dd><?= e($booking['invoice_total']) ?> kr</dd></div>
    </dl>
</div>

<?php require __DIR__ . '/../templates/admin/footer.php'; ?>