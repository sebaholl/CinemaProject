<section class="w-full max-w-[720px] mx-auto px-margin-mobile md:px-margin pt-space-xl pb-space-xl">
    <h1 class="font-headline-lg text-headline-lg text-on-surface">
        My profile
    </h1>

    <?php if ($error !== null): ?>
        <p role="alert" class="mt-space-md text-error"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($notice !== null): ?>
        <p role="status" class="mt-space-md text-on-surface">
            <?= e($notice) ?>
        </p>
    <?php endif; ?>

    <dl class="mt-space-lg flex flex-col gap-space-md">
        <div>
            <dt class="text-on-surface-variant">Name</dt>
            <dd class="text-on-surface">
                <?= e($customer['first_name']) ?>
                <?= e($customer['last_name']) ?>
            </dd>
        </div>

        <div>
            <dt class="text-on-surface-variant">Email</dt>
            <dd class="text-on-surface"><?= e($customer['email']) ?></dd>
        </div>

        <div>
            <dt class="text-on-surface-variant">Member since</dt>
            <dd class="text-on-surface">
                <?= e(substr((string) $customer['created_at'], 0, 10)) ?>
            </dd>
        </div>
    </dl>

    <section class="mt-space-xl rounded-xl bg-surface-container-low p-6">
        <h2 class="font-headline-lg text-subheading text-on-surface">
            Edit account details
        </h2>

        <form method="post"
              action="<?= e(url('profile.php')) ?>"
              class="mt-space-md flex flex-col gap-space-md">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="details">

            <label class="flex flex-col gap-space-xs">
                First name
                <input name="first_name"
                       required
                       maxlength="100"
                       value="<?= e($customer['first_name']) ?>"
                       class="w-full rounded-lg bg-surface-container-high text-on-surface p-3">
            </label>

            <label class="flex flex-col gap-space-xs">
                Last name
                <input name="last_name"
                       required
                       maxlength="100"
                       value="<?= e($customer['last_name']) ?>"
                       class="w-full rounded-lg bg-surface-container-high text-on-surface p-3">
            </label>

            <label class="flex flex-col gap-space-xs">
                Email
                <input type="email"
                       name="email"
                       required
                       maxlength="254"
                       value="<?= e($customer['email']) ?>"
                       class="w-full rounded-lg bg-surface-container-high text-on-surface p-3">
            </label>

            <button type="submit"
                    class="self-start rounded-xl bg-primary-container px-5 py-3 text-on-primary">
                Save details
            </button>
        </form>
    </section>

    <section class="mt-space-xl rounded-xl bg-surface-container-low p-6">
        <h2 class="font-headline-lg text-subheading text-on-surface">
            Change password
        </h2>

        <form method="post"
              action="<?= e(url('profile.php')) ?>"
              class="mt-space-md flex flex-col gap-space-md">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">

            <label class="flex flex-col gap-space-xs">
                Current password
                <input type="password"
                       name="current_password"
                       required
                       autocomplete="current-password"
                       class="w-full rounded-lg bg-surface-container-high text-on-surface p-3">
            </label>

            <label class="flex flex-col gap-space-xs">
                New password
                <input type="password"
                       name="new_password"
                       required
                       minlength="12"
                       autocomplete="new-password"
                       class="w-full rounded-lg bg-surface-container-high text-on-surface p-3">
            </label>

            <label class="flex flex-col gap-space-xs">
                Confirm new password
                <input type="password"
                       name="confirm_password"
                       required
                       autocomplete="new-password"
                       class="w-full rounded-lg bg-surface-container-high text-on-surface p-3">
            </label>

            <button type="submit"
                    class="self-start rounded-xl bg-primary-container px-5 py-3 text-on-primary">
                Change password
            </button>
        </form>
    </section>

    <h2 class="mt-space-xl font-headline-lg text-subheading text-on-surface">
        My bookings
    </h2>

    <?php if ($bookings === []): ?>
        <p class="mt-space-md text-on-surface-variant">
            You have no bookings yet.
        </p>
    <?php endif; ?>

    <?php foreach ($bookings as $booking): ?>
        <article class="mt-space-md p-space-md rounded-xl bg-surface-container-low">
            <h3 class="font-body-bold text-on-surface">
                <?= e($booking['movie_title']) ?>
            </h3>

            <p>
                <?= e($booking['screening_date']) ?>
                at <?= e(substr((string) $booking['screening_time'], 0, 5)) ?>
                · <?= e($booking['hall_name']) ?>
            </p>

            <p>
                Seats:
                <?php if ($booking['status'] === 'cancelled'): ?>
                    Released
                <?php else: ?>
                    <?= e($booking['seat_labels'] ?: 'No seats recorded') ?>
                <?php endif; ?>
            </p>

            <p>
                Total:
                <?= e($booking['invoice_total'] ?? $booking['price']) ?> kr
                · Status: <?= e($booking['status']) ?>
            </p>

            <?php if ($booking['invoice_id'] !== null): ?>
    <p>
        <a href="<?= e(url('invoice.php?booking=' . (int) $booking['booking_id'])) ?>"
           class="text-primary hover:underline">
            Invoice #<?= (int) $booking['invoice_id'] ?>
        </a>
    </p>
<?php endif; ?>

            <?php
            $screeningStarts = new DateTimeImmutable(
                $booking['screening_date'] . ' ' . $booking['screening_time'],
                new DateTimeZone('UTC')
            );
            $cancelDeadline = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
                ->modify('+2 hours');

            $canCancel = $booking['status'] === 'confirmed'
                && $screeningStarts > $cancelDeadline;
            ?>

            <?php if ($canCancel): ?>
                <?php
                // "Friday 12 December 2026 at 18:30" - shown in the pop-up.
                $when = $screeningStarts->format('l j F Y \a\t H:i');
                ?>
                <form method="post"
                      action="<?= e(url('profile.php')) ?>"
                      class="mt-4"
                      data-cancel-form
                      data-when="<?= e($when) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel_booking">
                    <input type="hidden"
                           name="booking_id"
                           value="<?= (int) $booking['booking_id'] ?>">

                    <button type="submit" class="text-red-400 hover:underline">
                        Cancel booking #<?= (int) $booking['booking_id'] ?>
                    </button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>

    <form method="post"
          action="<?= e(url('logout.php')) ?>"
          class="mt-space-lg">
        <?= csrf_field() ?>

        <button type="submit"
                class="px-space-lg py-space-md rounded-xl bg-primary-container text-on-primary">
            Log out
        </button>
    </form>
</section>

<!-- Cancel booking pop-up. One dialog, its text is swapped by the script below. -->
<div id="cancel-modal"
     class="hidden fixed inset-0 z-50 items-center justify-center bg-black/70 p-space-md"
     role="dialog" aria-modal="true" aria-labelledby="cancel-modal-text">
    <div class="w-full max-w-[420px] p-space-lg rounded-xl bg-surface-container-low text-center shadow-2xl">
        <p id="cancel-modal-text" class="text-on-surface"></p>
        <p id="cancel-modal-error" role="alert" class="hidden mt-space-sm text-error"></p>

        <div id="cancel-modal-confirm" class="mt-space-lg">
          <div class="flex gap-space-sm justify-center">
            <button type="button" id="cancel-modal-yes"
                    class="px-space-lg py-space-sm rounded-xl bg-primary-container text-on-primary">
                Yes, cancel
            </button>
            <button type="button" id="cancel-modal-return"
                    class="px-space-lg py-space-sm rounded-xl bg-surface-container-highest text-on-surface">
                Return
            </button>
          </div>
        </div>

        <div id="cancel-modal-done" class="hidden mt-space-lg">
            <button type="button" id="cancel-modal-ok"
                    class="px-space-lg py-space-sm rounded-xl bg-primary-container text-on-primary">
                Ok
            </button>
        </div>
    </div>
</div>

<script>
// Cancel pop-up: ask first, cancel with fetch(), then show the result.
(function () {
    var modal = document.getElementById('cancel-modal');
    var text = document.getElementById('cancel-modal-text');
    var errorBox = document.getElementById('cancel-modal-error');
    var confirmRow = document.getElementById('cancel-modal-confirm');
    var doneRow = document.getElementById('cancel-modal-done');
    var yesBtn = document.getElementById('cancel-modal-yes');
    var currentForm = null;
    var currentWhen = '';

    // Write "before <bold when> after" without innerHTML, so the date is never read as HTML.
    function setMessage(before, when, after) {
        var bold = document.createElement('strong');
        bold.className = 'font-bold';
        bold.textContent = when;
        text.replaceChildren(before, bold, after);
    }

    function show(el, on) {
        el.classList.toggle('hidden', !on);
    }

    function openModal(form) {
        currentForm = form;
        currentWhen = form.dataset.when;
        setMessage('Are you sure you want to cancel this booking for ', currentWhen, '?');
        show(errorBox, false);
        show(confirmRow, true);
        show(doneRow, false);
        yesBtn.disabled = false;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        currentForm = null;
    }

    document.querySelectorAll('[data-cancel-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            openModal(form);
        });
    });

    document.getElementById('cancel-modal-return').addEventListener('click', closeModal);

    // Clicking the dark background also closes the question (not the "cancelled" message).
    modal.addEventListener('click', function (event) {
        if (event.target === modal && !confirmRow.classList.contains('hidden')) closeModal();
    });

    yesBtn.addEventListener('click', function () {
        if (!currentForm) return;
        yesBtn.disabled = true;

        fetch(currentForm.action, {
            method: 'POST',
            headers: { 'X-Requested-With': 'fetch' },
            body: new FormData(currentForm)
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.ok) throw new Error(data.error || 'Could not cancel the booking.');
                setMessage('Your booking for ', currentWhen, ' is cancelled.');
                show(confirmRow, false);
                show(doneRow, true);
            })
            .catch(function (err) {
                errorBox.textContent = err.message;
                show(errorBox, true);
                yesBtn.disabled = false;
            });
    });

    // Ok reloads the page so the booking shows as cancelled.
    document.getElementById('cancel-modal-ok').addEventListener('click', function () {
        window.location.reload();
    });
})();
</script>
