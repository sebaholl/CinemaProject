<?php
declare(strict_types=1);

require_once __DIR__ . '/_guard.php';

$bookingId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($bookingId === false || $bookingId === null) {
    http_response_code(404);
    exit('Booking not found.');
}

$repository = new AdminBookingRepository($pdo);
$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrf_check()) {
        http_response_code(400);
        $error = 'Form expired. Refresh and try again.';
    } elseif (($_POST['action'] ?? '') !== 'cancel'
        || (string) ($_POST['booking_id'] ?? '') !== (string) $bookingId) {
        http_response_code(400);
        $error = 'Invalid cancellation request.';
    } elseif (!$repository->cancel($bookingId)) {
        $error = 'This booking was already cancelled or does not exist.';
    } else {
        admin_flash('Booking cancelled. Its seats have been released.');
        header(
            'Location: ' . url('admin/booking_view.php?id=' . $bookingId),
            true,
            303
        );
        exit;
    }
}

$booking = $repository->findById($bookingId);

if ($booking === null) {
    http_response_code(404);
    exit('Booking not found.');
}

$seats = $booking['status'] === 'cancelled'
    ? []
    : $repository->seatLabels($bookingId);
$log = $repository->cancellationLog($bookingId);

$flash = admin_take_flash();
$pageTitle = 'Booking #' . $bookingId;
$adminPage = 'bookings';

require __DIR__ . '/../templates/admin/header.php';
?>

<a class="underline" href="<?= e(url('admin/bookings.php')) ?>">
    ← Back to bookings
</a>

<h1 class="text-3xl font-bold mt-5 mb-6">
    Booking #<?= $bookingId ?>
</h1>

<?php if ($error !== null): ?>
    <p role="alert" class="mb-5 text-red-400"><?= e($error) ?></p>
<?php endif; ?>

<dl class="rounded-xl bg-surface-container-low p-6 grid gap-4 md:grid-cols-2">
    <div>
        <dt class="text-on-surface-variant">Customer</dt>
        <dd><?= e($booking['customer_name']) ?></dd>
        <dd><?= e($booking['email']) ?></dd>
    </div>
    <div>
        <dt class="text-on-surface-variant">Movie</dt>
        <dd><?= e($booking['movie_title']) ?></dd>
    </div>
    <div>
        <dt class="text-on-surface-variant">Showing (UTC)</dt>
        <dd>
            <?= e($booking['screening_date']) ?>
            at <?= e(substr((string) $booking['screening_time'], 0, 5)) ?>
            · <?= e($booking['hall_name']) ?>
        </dd>
    </div>
    <div>
        <dt class="text-on-surface-variant">Seats</dt>
        <dd>
            <?= $booking['status'] === 'cancelled'
                ? 'Released'
                : e($seats === [] ? 'None' : implode(', ', $seats)) ?>
        </dd>
    </div>
    <div>
        <dt class="text-on-surface-variant">Total</dt>
        <dd><?= e($booking['invoice_total'] ?? $booking['price']) ?> kr</dd>
    </div>
    <div>
        <dt class="text-on-surface-variant">Status</dt>
        <dd><?= e($booking['status']) ?></dd>
    </div>
    <div>
        <dt class="text-on-surface-variant">Booked (UTC)</dt>
        <dd><?= e($booking['booking_date']) ?></dd>
    </div>
    <div>
        <dt class="text-on-surface-variant">Invoice</dt>
        <dd>
            <?php if ($booking['invoice_id'] !== null): ?>
                <a class="underline"
                   href="<?= e(url(
                       'admin/invoice.php?booking=' . $bookingId
                   )) ?>">
                    Invoice #<?= (int) $booking['invoice_id'] ?>
                </a>
            <?php else: ?>
                None
            <?php endif; ?>
        </dd>
    </div>
</dl>

<?php if ($booking['status'] === 'confirmed'): ?>
    <form method="post"
          action="<?= e(url('admin/booking_view.php?id=' . $bookingId)) ?>"
          class="mt-6"
          onsubmit="return confirm('Cancel this booking and release its seats?')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel">
        <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
        <button type="submit" class="rounded-xl bg-red-600 px-5 py-3 text-white">
            Cancel booking
        </button>
    </form>
<?php endif; ?>

<h2 class="text-2xl font-bold mt-8 mb-4">Cancellation log</h2>

<?php if ($log === []): ?>
    <p>No cancellation recorded.</p>
<?php else: ?>
    <ul class="space-y-2">
        <?php foreach ($log as $entry): ?>
            <li class="rounded-xl bg-surface-container-low p-4">
                <?= e($entry['changed_at']) ?> UTC:
                <?= e($entry['old_status']) ?> →
                <?= e($entry['new_status']) ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require __DIR__ . '/../templates/admin/footer.php'; ?>