<style>
@media print {
    header, nav, .invoice-actions, footer {
        display: none !important;
    }

    body, main, .invoice-sheet {
        background: white !important;
        color: black !important;
    }

    .invoice-sheet {
        max-width: none !important;
        padding: 0 !important;
        box-shadow: none !important;
    }
}
</style>

<section class="invoice-sheet max-w-3xl mx-auto rounded-xl bg-surface-container-low p-6 md:p-10">
    <div class="invoice-actions mb-6 flex flex-wrap gap-5">
        <a class="underline" href="<?= e($backUrl) ?>">← Back</a>
        <button type="button" onclick="window.print()" class="underline">
            Print invoice
        </button>
    </div>

    <h1 class="text-3xl font-bold">
        <?= e(SITE_NAME) ?> · Invoice #<?= (int) $invoice['invoice_id'] ?>
    </h1>
    <p class="mt-2">Date: <?= e($invoice['invoice_date']) ?></p>

    <div class="mt-8">
        <h2 class="font-bold">Bill to</h2>
        <p><?= e($invoice['customer_name']) ?></p>
        <?php if ($invoice['customer_address'] !== null): ?>
            <p class="whitespace-pre-line"><?= e($invoice['customer_address']) ?></p>
        <?php endif; ?>
    </div>

    <?php if ($invoice['booking_id'] !== null): ?>
        <div class="mt-8 space-y-2">
            <h2 class="text-xl font-bold">Booking #<?= (int) $invoice['booking_id'] ?></h2>
            <p>Film: <?= e($invoice['movie_title']) ?></p>
            <p>
                Showing (UTC):
                <?= e($invoice['screening_date']) ?>
                <?= e(substr((string) $invoice['screening_time'], 0, 5)) ?>
                · <?= e($invoice['hall_name']) ?>
            </p>
            <p>Seats: <?= e($seats) ?></p>
            <p>Status: <?= e($invoice['booking_status']) ?></p>
            <p class="font-bold">Total: <?= e($invoice['total']) ?> kr</p>
        </div>
    <?php else: ?>
        <div class="mt-8 overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-current">
                        <th class="py-2">Description</th>
                        <th class="py-2">Quantity</th>
                        <th class="py-2">Unit price</th>
                        <th class="py-2">Line total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr class="border-b border-current/20">
                            <td class="py-2"><?= e($line['description']) ?></td>
                            <td class="py-2"><?= (int) $line['quantity'] ?></td>
                            <td class="py-2"><?= e($line['unit_price']) ?> kr</td>
                            <td class="py-2"><?= e($line['line_total']) ?> kr</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-6 text-right space-y-1">
            <p>Subtotal: <?= e($invoice['subtotal']) ?> kr</p>
            <p>VAT (25%): <?= e($invoice['vat_amount']) ?> kr</p>
            <p class="text-xl font-bold">
                Total: <?= e($invoice['total']) ?> kr
            </p>
        </div>
    <?php endif; ?>

    <p class="mt-8 text-sm">Demo project · No real payment was taken.</p>
</section>