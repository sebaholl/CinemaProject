<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = Database::getInstance()->getConnection();
$contacts = (new ContactInfoRepository($pdo))->findAll();
$hours = new OpeningHoursRepository($pdo);
$weekdays = $hours->weekdays();
$specialDates = $hours->specialDates();

$dayNames = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday',
             'Friday', 'Saturday', 'Sunday'];

$values = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
$error = null;
$notice = $_SESSION['contact_notice'] ?? null;
unset($_SESSION['contact_notice']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach ($values as $field => $_) {
        $value = $_POST[$field] ?? '';
        $values[$field] = is_string($value) ? $value : '';
    }

    if (!csrf_check()) {
        http_response_code(400);
        $error = 'Form expired. Refresh the page and try again.';
    } elseif (!isset($_POST['website']) || !is_string($_POST['website'])
        || $_POST['website'] !== '') {
        http_response_code(400);
        $error = 'Could not submit the form.';
    } elseif (time() - (int) ($_SESSION['contact_last_submission_at'] ?? 0) < 60) {
        http_response_code(429);
        $error = 'Please wait one minute before sending another message.';
    } else {
        try {
            $message = ContactMessage::fromInput($_POST);
            $repository = new ContactMessageRepository($pdo);
            $messageId = $repository->create($message);
            $_SESSION['contact_last_submission_at'] = time();

            $recipient = config('contact')['owner_email'] ?? '';
            if (!is_string($recipient) || $recipient === '') {
                foreach ($contacts as $contact) {
                    if ($contact['kind'] === 'email') {
                        $recipient = (string) $contact['value'];
                        break;
                    }
                }
            }

            $delivered = false;
            try {
                if (!is_string($recipient)
                    || preg_match('/[\r\n\0]/', $recipient) === 1
                    || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
                    throw new RuntimeException('Cinema contact recipient is not configured.');
                }
                $delivered = (new Mailer(config('mail')))->send(
                    $recipient,
                    SITE_NAME,
                    'Cinema contact: ' . $message->subject,
                    $message->htmlBody(),
                    $message->textBody(),
                    $message->email,
                    $message->name
                );
            } catch (Throwable $exception) {
                error_log('Contact email delivery failed: ' . $exception->getMessage());
            }

            try {
                $repository->setDeliveryStatus($messageId, $delivered ? 'sent' : 'failed');
            } catch (PDOException $exception) {
                error_log('Contact delivery status could not be updated: ' . $exception->getMessage());
            }
            $_SESSION['contact_notice'] = $delivered
                ? 'Thanks! Your message has been sent.'
                : 'Your message was saved, but email delivery failed. We will review it in the admin inbox.';
            header('Location: ' . url('contact.php'), true, 303);
            exit;
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Contact message could not be saved: ' . $exception->getMessage());
            http_response_code(503);
            $error = 'Your message could not be saved. Please try again later.';
        }
    }
}

$pageTitle = 'Contact';
$currentPage = 'contact';

require __DIR__ . '/templates/layout/header.php';
?>
<section class="w-full max-w-[1000px] mx-auto px-margin-mobile md:px-margin pt-36 pb-space-xl">
    <h1 class="text-4xl font-bold mb-8">Contact & opening hours</h1>

    <div class="grid gap-8 md:grid-cols-2">
        <section>
            <h2 class="text-2xl font-bold mb-4">Contact us</h2>
            <?php if ($contacts === []): ?>
                <p>Contact details coming soon.</p>
            <?php endif; ?>

            <?php foreach ($contacts as $contact): ?>
                <div class="mb-4 rounded-xl bg-surface-container-low p-4">
                    <h3 class="font-bold"><?= e($contact['label']) ?></h3>
                    <p class="whitespace-pre-line"><?= e($contact['value']) ?></p>
                </div>
            <?php endforeach; ?>
        </section>

        <section>
            <h2 class="text-2xl font-bold mb-4">Regular hours</h2>
            <?php foreach ($dayNames as $number => $name): ?>
                <?php $day = $weekdays[$number]; ?>
                <p class="py-2 border-b border-white/10 flex justify-between gap-4">
                    <span><?= e($name) ?></span>
                    <span>
                        <?php if ((int) $day['is_closed'] === 1): ?>
                            Closed
                        <?php else: ?>
                            <?= e(substr((string) $day['opens_at'], 0, 5)) ?>
                            –
                            <?= e(substr((string) $day['closes_at'], 0, 5)) ?>
                        <?php endif; ?>
                    </span>
                </p>
            <?php endforeach; ?>
        </section>
    </div>

    <section class="mt-10 max-w-2xl rounded-xl bg-surface-container-low p-6">
        <h2 class="text-2xl font-bold mb-4">Send us a message</h2>

        <?php if ($notice !== null): ?>
            <p role="status" class="mb-4 text-on-surface"><?= e($notice) ?></p>
        <?php endif; ?>
        <?php if ($error !== null): ?>
            <p role="alert" class="mb-4 text-red-400"><?= e($error) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= e(url('contact.php')) ?>" class="space-y-4">
            <?= csrf_field() ?>
            <div class="absolute -left-[10000px]" aria-hidden="true">
                <label for="contact-website">Leave this empty</label>
                <input id="contact-website" name="website" tabindex="-1"
                       autocomplete="off" value="">
            </div>
            <label class="block">Name
                <input name="name" required maxlength="100"
                       value="<?= e($values['name']) ?>"
                       class="block w-full mt-1 rounded-lg bg-surface-container-high p-3">
            </label>
            <label class="block">Email
                <input type="email" name="email" required maxlength="254"
                       value="<?= e($values['email']) ?>"
                       class="block w-full mt-1 rounded-lg bg-surface-container-high p-3">
            </label>
            <label class="block">Subject
                <input name="subject" required maxlength="200"
                       value="<?= e($values['subject']) ?>"
                       class="block w-full mt-1 rounded-lg bg-surface-container-high p-3">
            </label>
            <label class="block">Message
                <textarea name="message" required maxlength="5000" rows="6"
                          class="block w-full mt-1 rounded-lg bg-surface-container-high p-3"><?= e($values['message']) ?></textarea>
            </label>
            <button type="submit"
                    class="rounded-xl bg-primary-container px-5 py-3 text-on-primary">
                Send message
            </button>
        </form>
    </section>

    <?php if ($specialDates !== []): ?>
        <section class="mt-10">
            <h2 class="text-2xl font-bold mb-4">Special dates</h2>
            <?php foreach ($specialDates as $special): ?>
                <p class="py-2 border-b border-white/10">
                    <?= e($special['special_date']) ?> —
                    <?= e($special['label']) ?>:
                    <?php if ((int) $special['is_closed'] === 1): ?>
                        Closed
                    <?php else: ?>
                        <?= e(substr((string) $special['opens_at'], 0, 5)) ?>
                        –
                        <?= e(substr((string) $special['closes_at'], 0, 5)) ?>
                    <?php endif; ?>
                </p>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/templates/layout/footer.php'; ?>
