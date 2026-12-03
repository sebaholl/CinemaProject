<?php
declare(strict_types=1);

require_once __DIR__ . '/_guard.php';

$repository = new AdminBookingRepository($pdo);
$error = null;

$date = trim((string) ($_GET['date'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$email = trim((string) ($_GET['email'] ?? ''));
$movieInput = (string) ($_GET['movie_id'] ?? '');
$pageInput = (string) ($_GET['page'] ?? '1');

$movieId = $movieInput === '' ? 0 : filter_var(
    $movieInput,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$page = filter_var(
    $pageInput,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($date !== '') {
    $parsedDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date,
        new DateTimeZone('UTC')
    );

    if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date) {
        $error = 'Choose a valid showing date.';
    }
}

if (!in_array($status, ['', 'confirmed', 'cancelled'], true)) {
    $error = 'Choose a valid status.';
}

if ($movieId === false || $page === false) {
    $error = 'Invalid movie or page number.';
}

if (strlen($email) > 254 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
    $error = 'Enter a valid customer email address.';
}

$filters = [
    'date' => $date,
    'movie_id' => $movieId === false ? 0 : $movieId,
    'status' => $status,
    'email' => $email,
];

$perPage = 20;
$total = 0;
$totalPages = 1;
$bookings = [];

if ($error === null) {
    $total = $repository->count($filters);
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $bookings = $repository->search(
        $filters,
        $perPage,
        ($page - 1) * $perPage
    );
}

$movies = $repository->movies();
$flash = admin_take_flash();
$pageTitle = 'Manage bookings';
$adminPage = 'bookings';

require __DIR__ . '/../templates/admin/header.php';
?>

<h1 class="text-3xl font-bold mb-6">Bookings</h1>

<?php if ($error !== null): ?>
    <p role="alert" class="mb-5 text-red-400"><?= e($error) ?></p>
<?php endif; ?>

<form method="get"
      action="<?= e(url('admin/bookings.php')) ?>"
      class="mb-6 grid gap-4 md:grid-cols-2 lg:grid-cols-5">

    <label class="flex flex-col gap-1">
        Showing date
        <input type="date" name="date" value="<?= e($date) ?>"
               class="rounded-lg p-2 text-black">
    </label>

    <label class="flex flex-col gap-1">
        Movie
        <select name="movie_id" class="rounded-lg p-2 text-black">
            <option value="">All movies</option>
            <?php foreach ($movies as $movie): ?>
                <option value="<?= (int) $movie['movie_id'] ?>"
                    <?= $filters['movie_id'] === (int) $movie['movie_id']
                        ? 'selected'
                        : '' ?>>
                    <?= e($movie['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label class="flex flex-col gap-1">
        Status
        <select name="status" class="rounded-lg p-2 text-black">
            <option value="">All statuses</option>
            <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>
                Confirmed
            </option>
            <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>
                Cancelled
            </option>
        </select>
    </label>

    <label class="flex flex-col gap-1">
        Customer email
        <input type="email" name="email" maxlength="254"
               value="<?= e($email) ?>"
               class="rounded-lg p-2 text-black">
    </label>

    <button type="submit"
            class="self-end rounded-xl bg-primary-container px-5 py-2 text-on-primary">
        Filter
    </button>
</form>

<p class="mb-4 text-on-surface-variant">
    <?= $total ?> booking<?= $total === 1 ? '' : 's' ?> found
</p>

<div class="overflow-x-auto rounded-xl bg-surface-container-low">
    <table class="w-full text-left">
        <thead>
            <tr class="border-b border-white/10">
                <th class="p-3">ID</th>
                <th class="p-3">Customer</th>
                <th class="p-3">Movie</th>
                <th class="p-3">Showing (UTC)</th>
                <th class="p-3">Seats</th>
                <th class="p-3">Total</th>
                <th class="p-3">Status</th>
                <th class="p-3">Details</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $booking): ?>
                <tr class="border-b border-white/10">
                    <td class="p-3">#<?= (int) $booking['booking_id'] ?></td>
                    <td class="p-3">
                        <?= e($booking['customer_name']) ?><br>
                        <span class="text-sm text-on-surface-variant">
                            <?= e($booking['email']) ?>
                        </span>
                    </td>
                    <td class="p-3"><?= e($booking['movie_title']) ?></td>
                    <td class="p-3">
                        <?= e($booking['screening_date']) ?>
                        <?= e(substr((string) $booking['screening_time'], 0, 5)) ?>
                    </td>
                    <td class="p-3">
                        <?= $booking['status'] === 'cancelled'
                            ? 'Released'
                            : e($booking['seat_labels'] ?: 'None') ?>
                    </td>
                    <td class="p-3">
                        <?= e($booking['invoice_total'] ?? $booking['price']) ?> kr
                    </td>
                    <td class="p-3"><?= e($booking['status']) ?></td>
                    <td class="p-3">
                        <a class="underline"
                           href="<?= e(url(
                               'admin/booking_view.php?id=' .
                               (int) $booking['booking_id']
                           )) ?>">View</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($error === null && $totalPages > 1): ?>
    <nav aria-label="Booking pages" class="mt-6 flex items-center gap-4">
        <?php
        $query = [
            'date' => $date,
            'movie_id' => $filters['movie_id'] ?: '',
            'status' => $status,
            'email' => $email,
        ];
        ?>
        <?php if ($page > 1): ?>
            <a class="underline"
               href="<?= e(url(
                   'admin/bookings.php?' .
                   http_build_query($query + ['page' => $page - 1])
               )) ?>">Previous</a>
        <?php endif; ?>

        <span>Page <?= $page ?> of <?= $totalPages ?></span>

        <?php if ($page < $totalPages): ?>
            <a class="underline"
               href="<?= e(url(
                   'admin/bookings.php?' .
                   http_build_query($query + ['page' => $page + 1])
               )) ?>">Next</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<?php require __DIR__ . '/../templates/admin/footer.php'; ?>