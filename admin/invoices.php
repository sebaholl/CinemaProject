<?php
declare(strict_types=1);

require_once __DIR__ . '/_guard.php';

$repository = new InvoiceRepository($pdo);
$error = null;

$name = '';
$address = '';
$postedLines = [
    ['description' => '', 'quantity' => '1', 'unit_price' => ''],
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrf_check()) {
        http_response_code(400);
        $error = 'Form expired. Refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        try {
            if ($action === 'from_booking') {
                $bookingId = filter_var(
                    $_POST['booking_id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if ($bookingId === false || $bookingId === null) {
                    throw new DomainException('Choose a valid booking.');
                }

                $invoiceId = $repository->createForBooking($bookingId);
            } elseif ($action === 'manual') {
                $name = trim((string) ($_POST['customer_name'] ?? ''));
                $address = trim((string) ($_POST['customer_address'] ?? ''));

                if ($name === '' || mb_strlen($name) > 200) {
                    throw new DomainException('Customer name must be 1–200 characters.');
                }

                if ($address === '' || mb_strlen($address) > 500) {
                    throw new DomainException('Customer address must be 1–500 characters.');
                }

                $descriptions = $_POST['description'] ?? [];
                $quantities = $_POST['quantity'] ?? [];
                $prices = $_POST['unit_price'] ?? [];

                if (!is_array($descriptions)
                    || !is_array($quantities)
                    || !is_array($prices)
                    || count($descriptions) < 1
                    || count($descriptions) > 20
                    || count($descriptions) !== count($quantities)
                    || count($descriptions) !== count($prices)) {
                    throw new DomainException('Enter between 1 and 20 complete lines.');
                }

                $lines = [];
                $postedLines = [];

                foreach ($descriptions as $index => $rawDescription) {
                    if (!is_string($rawDescription)
                        || !is_string($quantities[$index])
                        || !is_string($prices[$index])) {
                        throw new DomainException('Invalid invoice line.');
                    }

                    $description = trim($rawDescription);
                    $quantity = trim($quantities[$index]);
                    $price = trim($prices[$index]);

                    $postedLines[] = [
                        'description' => $description,
                        'quantity' => $quantity,
                        'unit_price' => $price,
                    ];

                    // New rows start with quantity 1. An unused row is still blank.
                    if ($description === '' && $price === '') {
                        continue;
                    }

                    if ($description === '' || mb_strlen($description) > 255) {
                        throw new DomainException(
                            'Each line needs a description of at most 255 characters.'
                        );
                    }

                    if (!preg_match('/^[1-9][0-9]{0,3}$/D', $quantity)
                        || (int) $quantity > 1000) {
                        throw new DomainException('Quantity must be between 1 and 1000.');
                    }

                    // Price is entered in kroner; convert directly to integer øre.
                    if (!preg_match(
                        '/^(0|[1-9][0-9]{0,5})(?:\.([0-9]{1,2}))?$/D',
                        $price,
                        $match
                    )) {
                        throw new DomainException(
                            'Use prices such as 125 or 125.50, up to 100000.00.'
                        );
                    }

                    $ore = (int) $match[1] * 100
                        + (int) str_pad($match[2] ?? '', 2, '0');

                    if ($ore > 10000000) {
                        throw new DomainException(
                            'A unit price cannot exceed 100000.00 kr.'
                        );
                    }

                    $lines[] = [
                        'description' => $description,
                        'quantity' => (int) $quantity,
                        'unit_ore' => $ore,
                    ];
                }

                if ($lines === []) {
                    throw new DomainException('Add at least one invoice line.');
                }

                $invoiceId = $repository->createManual($name, $address, $lines);
            } else {
                throw new DomainException('Unknown invoice action.');
            }

            admin_flash('Invoice created.');
            header(
                'Location: ' . url('admin/invoice.php?id=' . $invoiceId),
                true,
                303
            );
            exit;
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            $error = 'Could not create the invoice. Check whether it already exists.';
        }
    }
}

$invoices = $repository->all();
$availableBookings = $repository->bookingsWithoutInvoice();

$flash = admin_take_flash();
$pageTitle = 'Invoices';
$adminPage = 'invoices';

require __DIR__ . '/../templates/admin/header.php';
?>

<h1 class="text-3xl font-bold mb-6">Invoices</h1>

<?php if ($error !== null): ?>
    <p role="alert" class="mb-6 text-red-400"><?= e($error) ?></p>
<?php endif; ?>

<section class="mb-8 rounded-xl bg-surface-container-low p-6">
    <h2 class="text-2xl font-bold mb-4">Create from booking</h2>

    <form method="post" class="flex flex-wrap gap-4 items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="from_booking">

        <label class="flex flex-col gap-2">
            Booking without an invoice
            <select name="booking_id" required class="rounded-lg p-2 text-black">
                <option value="">Select booking</option>
                <?php foreach ($availableBookings as $booking): ?>
                    <option value="<?= (int) $booking['booking_id'] ?>">
                        #<?= (int) $booking['booking_id'] ?>
                        · <?= e($booking['customer_name']) ?>
                        · <?= e($booking['movie_title']) ?>
                        · <?= e($booking['screening_date']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <button type="submit"
                class="rounded-xl bg-primary-container px-5 py-2 text-on-primary">
            Create invoice
        </button>
    </form>

    <?php if ($availableBookings === []): ?>
        <p class="mt-4 text-on-surface-variant">
            Every booking already has an invoice.
        </p>
    <?php endif; ?>
</section>

<section class="mb-8 rounded-xl bg-surface-container-low p-6">
    <h2 class="text-2xl font-bold mb-4">Manual invoice</h2>
    <p class="mb-4 text-on-surface-variant">
        Unit prices are before VAT. The server adds 25% VAT.
    </p>

    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="manual">

        <label class="flex flex-col gap-2">
            Customer name
            <input name="customer_name" required maxlength="200"
                   value="<?= e($name) ?>"
                   class="rounded-lg p-2 text-black">
        </label>

        <label class="flex flex-col gap-2">
            Customer address
            <textarea name="customer_address" required maxlength="500"
                      rows="3"
                      class="rounded-lg p-2 text-black"><?= e($address) ?></textarea>
        </label>

        <div id="invoice-lines" class="space-y-3">
            <?php foreach ($postedLines as $line): ?>
                <div class="grid gap-3 md:grid-cols-[1fr_110px_150px]">
                    <label class="flex flex-col gap-1">
                        Description
                        <input name="description[]" maxlength="255"
                               value="<?= e($line['description']) ?>"
                               class="rounded-lg p-2 text-black">
                    </label>
                    <label class="flex flex-col gap-1">
                        Quantity
                        <input name="quantity[]" type="number" min="1" max="1000"
                               value="<?= e($line['quantity']) ?>"
                               class="rounded-lg p-2 text-black">
                    </label>
                    <label class="flex flex-col gap-1">
                        Unit price (kr)
                        <input name="unit_price[]" inputmode="decimal"
                               value="<?= e($line['unit_price']) ?>"
                               placeholder="125.50"
                               class="rounded-lg p-2 text-black">
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <button type="button" id="add-line" class="underline">
            + Add another line
        </button>

        <div>
            <button type="submit"
                    class="rounded-xl bg-primary-container px-5 py-3 text-on-primary">
                Create manual invoice
            </button>
        </div>
    </form>
</section>

<h2 class="text-2xl font-bold mb-4">All invoices</h2>

<div class="overflow-x-auto rounded-xl bg-surface-container-low">
    <table class="w-full text-left">
        <thead>
            <tr class="border-b border-white/10">
                <th class="p-3">Number</th>
                <th class="p-3">Date</th>
                <th class="p-3">Customer</th>
                <th class="p-3">Type</th>
                <th class="p-3">Total</th>
                <th class="p-3">View / print</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($invoices as $invoice): ?>
                <tr class="border-b border-white/10">
                    <td class="p-3">#<?= (int) $invoice['invoice_id'] ?></td>
                    <td class="p-3"><?= e($invoice['invoice_date']) ?></td>
                    <td class="p-3"><?= e($invoice['customer_name']) ?></td>
                    <td class="p-3">
                        <?= $invoice['booking_id'] === null ? 'Manual' : 'Booking' ?>
                    </td>
                    <td class="p-3"><?= e($invoice['total']) ?> kr</td>
                    <td class="p-3">
                        <a class="underline"
                           href="<?= e(url(
                               'admin/invoice.php?id=' .
                               (int) $invoice['invoice_id']
                           )) ?>">Open</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
document.getElementById('add-line').addEventListener('click', () => {
    const container = document.getElementById('invoice-lines');
    if (container.children.length >= 20) return;

    const row = container.firstElementChild.cloneNode(true);
    row.querySelectorAll('input').forEach(input => {
        input.value = input.name === 'quantity[]' ? '1' : '';
    });
    container.appendChild(row);
});
</script>

<?php require __DIR__ . '/../templates/admin/footer.php'; ?>