<?php
// Mock card form + order summary. Presentation only.
// Needs: $showing (array), $orderSeats (array of ['label','price']), $total (int),
//        $cardError (string|null). Rendered by checkout.php (step=select / failed pay).
$cardError = $cardError ?? null;
?>
<section class="w-full max-w-[880px] mx-auto px-margin-mobile md:px-margin pt-space-xl pb-space-xl">
    <a href="<?= e(url('booking.php?showing_id=' . (int) $showing['id'])) ?>" class="inline-flex items-center gap-space-xs text-on-surface-variant hover:text-on-surface transition-colors font-caption-label text-caption-label">
        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
        Back to seat selection
    </a>

    <h1 class="mt-space-sm font-headline-lg text-headline-lg text-on-surface tracking-tight">Checkout</h1>
    <p class="mt-space-xs font-caption-label text-caption-label text-on-surface-variant">
        <?= e($showing['title']) ?> · <?= e($showing['date_label']) ?> · <?= e($showing['time']) ?> · Screen <?= (int) $showing['screen'] ?>
    </p>

    <div class="mt-space-lg grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-start">

        <!-- Order summary -->
        <div class="lg:col-span-5 p-space-lg rounded-xl bg-surface-container-low border border-surface-container-highest/30">
            <h2 class="font-headline-lg text-subheading text-on-surface tracking-tight">Your order</h2>
            <ul class="mt-space-md flex flex-col gap-space-xs">
                <?php foreach ($orderSeats as $seat): ?>
                    <li class="flex items-center justify-between font-caption-label text-caption-label text-on-surface">
                        <span>Seat <?= e($seat['label']) ?></span>
                        <span><?= (int) $seat['price'] ?> kr</span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="mt-space-md flex items-center justify-between border-t border-surface-container-highest/30 pt-space-md">
                <span class="font-body-bold text-body-bold text-on-surface">Total</span>
                <span class="font-headline-lg text-subheading text-on-surface"><?= (int) $total ?> kr</span>
            </div>
            <p class="mt-space-sm font-caption-label text-caption-label text-on-surface-variant"><?= count($orderSeats) ?> seat<?= count($orderSeats) === 1 ? '' : 's' ?> · includes booking fee</p>
        </div>

        <!-- Fake card form (layout: wallet buttons, divider, card fields, full-width pay button) -->
        <div class="lg:col-span-7 p-space-lg rounded-2xl shadow-lg bg-surface-container-low border border-surface-container-highest/30">
            <h2 class="font-headline-lg text-subheading text-on-surface tracking-tight">Payment</h2>
            <p class="mt-space-xs font-caption-label text-caption-label text-on-surface-variant">
                This is a mock checkout — no real payment is taken and no card details are stored.
            </p>

            <?php if ($cardError !== null): ?>
                <div class="mt-space-md p-space-md rounded-xl bg-error-container/20 border border-error/40">
                    <p class="font-caption-label text-caption-label text-error flex items-center gap-space-xs">
                        <span class="material-symbols-outlined text-[18px]">error</span>
                        <?= e($cardError) ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Wallet options: look only, the mock checkout accepts cards only -->
            <div class="mt-space-lg grid grid-cols-3 gap-space-md">
                <!-- Brand marks are inline SVGs (simple-icons, CC0) so no extra requests or libraries -->
                <button type="button" disabled title="Not available in the mock checkout" aria-label="PayPal"
                        class="h-14 inline-flex items-center justify-center gap-space-sm rounded-md bg-surface-container-high border border-surface-container-highest/30 text-on-surface font-caption-label text-caption-label opacity-60 cursor-not-allowed">
                    <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M15.607 4.653H8.941L6.645 19.251H1.82L4.862 0h7.995c3.754 0 6.375 2.294 6.473 5.513-.648-.478-2.105-.86-3.722-.86m6.57 5.546c0 3.41-3.01 6.853-6.958 6.853h-2.493L11.595 24H6.74l1.845-11.538h3.592c4.208 0 7.346-3.634 7.153-6.949a5.24 5.24 0 0 1 2.848 4.686M9.653 5.546h6.408c.907 0 1.942.222 2.363.541-.195 2.741-2.655 5.483-6.441 5.483H8.714Z"/></svg>
                    PayPal
                </button>
                <button type="button" disabled title="Not available in the mock checkout" aria-label="Apple Pay"
                        class="h-14 inline-flex items-center justify-center gap-space-sm rounded-md bg-surface-container-high border border-surface-container-highest/30 text-on-surface font-caption-label text-caption-label opacity-60 cursor-not-allowed">
                    <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"/></svg>
                    Pay
                </button>
                <button type="button" disabled title="Not available in the mock checkout" aria-label="Google Pay"
                        class="h-14 inline-flex items-center justify-center gap-space-sm rounded-md bg-surface-container-high border border-surface-container-highest/30 text-on-surface font-caption-label text-caption-label opacity-60 cursor-not-allowed">
                    <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.48 10.92v3.28h7.84c-.24 1.84-.853 3.187-1.787 4.133-1.147 1.147-2.933 2.4-6.053 2.4-4.827 0-8.6-3.893-8.6-8.72s3.773-8.72 8.6-8.72c2.6 0 4.507 1.027 5.907 2.347l2.307-2.307C18.747 1.44 16.133 0 12.48 0 5.867 0 .307 5.387.307 12s5.56 12 12.173 12c3.573 0 6.267-1.173 8.373-3.36 2.16-2.16 2.84-5.213 2.84-7.667 0-.76-.053-1.467-.173-2.053H12.48z"/></svg>
                    Pay
                </button>
            </div>

            <!-- Divider -->
            <div class="mt-space-lg flex items-center gap-space-sm text-on-surface-variant">
                <hr class="flex-grow border-0 border-t border-surface-container-highest/60">
                <span class="font-caption-label text-[11px] uppercase tracking-wider">or pay using credit card</span>
                <hr class="flex-grow border-0 border-t border-surface-container-highest/60">
            </div>

            <form id="payment-form" method="post" action="<?= e(url('checkout.php')) ?>" class="mt-space-lg flex flex-col gap-space-md" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="pay">

                <div class="flex flex-col gap-space-xs">
                    <label for="card-name" class="font-caption-label text-caption-label text-on-surface-variant">Card holder full name</label>
                    <input type="text" id="card-name" name="card_name" required
                           class="w-full h-11 px-space-md rounded-md bg-surface-container-high border border-surface-container-highest/30 text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary"
                           placeholder="Alex Demo">
                </div>

                <div class="flex flex-col gap-space-xs">
                    <label for="card-number" class="font-caption-label text-caption-label text-on-surface-variant">Card number</label>
                    <input type="text" id="card-number" name="card_number" inputmode="numeric" required
                           class="w-full h-11 px-space-md rounded-md bg-surface-container-high border border-surface-container-highest/30 text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary"
                           placeholder="4111 1111 1111 1111">
                </div>

                <div class="flex flex-col gap-space-xs">
                    <label for="card-expiry" class="font-caption-label text-caption-label text-on-surface-variant">Expiry date / CVC</label>
                    <div class="checkout-card-fields flex gap-space-md">
                        <input type="text" id="card-expiry" name="card_expiry" required aria-label="Expiry date"
                               class="w-full h-11 px-space-md rounded-md bg-surface-container-high border border-surface-container-highest/30 text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary"
                               placeholder="12/29">
                        <input type="password" id="card-cvc" name="card_cvc" inputmode="numeric" required aria-label="CVC"
                               class="w-full h-11 px-space-md rounded-md bg-surface-container-high border border-surface-container-highest/30 text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary"
                               placeholder="CVC">
                    </div>
                </div>

                <p class="font-caption-label text-[11px] text-on-surface-variant/70">Demo tip: any card works except one ending in 0000, which simulates a decline.</p>

                <button type="submit"
                        class="w-full h-12 inline-flex items-center justify-center gap-space-xs px-space-lg rounded-md bg-primary-container text-on-primary font-body-bold text-caption-label uppercase tracking-wider hover:bg-primary transition-colors">
                    <span class="material-symbols-outlined text-[18px]">lock</span>
                    Pay <?= (int) $total ?> kr
                </button>
            </form>
        </div>
    </div>
</section>

<!-- "Processing payment" screen. Hidden until the card form is submitted. -->
<style>
    #payment-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 9999;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 1.25rem;
        background: rgba(0, 0, 0, 0.88);
    }
    #payment-overlay.is-active { display: flex; }
    #payment-overlay .spinner {
        width: 64px;
        height: 64px;
        border: 6px solid rgba(255, 255, 255, 0.18);
        border-top-color: #fff;
        border-radius: 50%;
        animation: payment-spin 0.9s linear infinite;
    }
    @keyframes payment-spin { to { transform: rotate(360deg); } }
</style>

<div id="payment-overlay" role="status" aria-live="polite">
    <div class="spinner"></div>
    <p class="font-body-bold text-body-bold text-on-surface">Processing payment...</p>
</div>

<script>
    // Show the spinner for a short moment, then send the form to PHP as normal.
    // The real payment check still happens on the server in checkout.php.
    (function () {
        var form = document.getElementById('payment-form');
        var overlay = document.getElementById('payment-overlay');
        var submitting = false;

        form.addEventListener('submit', function (event) {
            if (submitting) { return; }          // second pass: let it through
            event.preventDefault();
            if (!form.checkValidity()) {         // let the browser show field errors
                form.reportValidity();
                return;
            }
            submitting = true;
            overlay.classList.add('is-active');
            setTimeout(function () { form.submit(); }, 2500);
        });

        // If the user comes back with the Back button, don't leave the spinner up.
        window.addEventListener('pageshow', function () {
            submitting = false;
            overlay.classList.remove('is-active');
        });
    })();
</script>
