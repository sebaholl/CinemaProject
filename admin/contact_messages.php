<?php
declare(strict_types=1);

require_once __DIR__ . '/_guard.php';

$messages = (new ContactMessageRepository($pdo))->findRecent();
$flash = admin_take_flash();
$pageTitle = 'Contact messages';
$adminPage = 'contact_messages';

require __DIR__ . '/../templates/admin/header.php';
?>

<h1 class="text-3xl font-bold mb-5">Contact messages</h1>
<p class="text-on-surface-variant mb-6">Latest 100 submissions, including those whose email delivery failed.</p>

<?php if ($messages === []): ?>
    <p>No messages yet.</p>
<?php endif; ?>

<?php foreach ($messages as $message): ?>
    <article class="rounded-xl bg-surface-container-low p-5 mb-4">
        <h2 class="text-xl font-bold"><?= e($message['subject']) ?></h2>
        <p class="text-on-surface-variant mt-2">
            <?= e($message['created_at']) ?> UTC ·
            <?= e($message['delivery_status']) ?>
        </p>
        <p class="mt-2">
            <?= e($message['name']) ?> ·
            <a class="underline" href="mailto:<?= e($message['email']) ?>">
                <?= e($message['email']) ?>
            </a>
        </p>
        <p class="whitespace-pre-wrap mt-4"><?= e($message['message']) ?></p>
    </article>
<?php endforeach; ?>

<?php require __DIR__ . '/../templates/admin/footer.php'; ?>
