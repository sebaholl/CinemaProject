<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/ContactMessage.php';
require_once __DIR__ . '/../src/Mailer.php';
require_once __DIR__ . '/../src/MailtrapApiClient.php';

$assert = static function (bool $ok, string $label): void {
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    echo 'PASS: ' . $label . PHP_EOL;
};
$input = [
    'name' => 'Alex Visitor',
    'email' => 'alex@example.test',
    'subject' => 'Seats',
    'message' => "Can we book?\nThanks.",
];
$message = ContactMessage::fromInput($input);
$assert(str_contains($message->textBody(), 'Can we book?'), 'Plain-text body');
$htmlInput = $input;
$htmlInput['message'] = '<script>alert(1)</script>';
$assert(!str_contains(
    ContactMessage::fromInput($htmlInput)->htmlBody(), '<script>'
), 'HTML message rendered safely');

$bad = $input;
$bad['subject'] = "Seats\r\nBcc: other@example.test";
try {
    ContactMessage::fromInput($bad);
    throw new RuntimeException('Injected header was accepted.');
} catch (DomainException $expected) {
    echo "PASS: Header injection rejected\n";
}
$bad['subject'] = 'Seats';
$bad['email'] = 'invalid';
try {
    ContactMessage::fromInput($bad);
    throw new RuntimeException('Invalid address was accepted.');
} catch (DomainException $expected) {
    echo "PASS: Invalid email rejected\n";
}

$dir = sys_get_temp_dir() . '/cinema-contact-test-' . bin2hex(random_bytes(5));
try {
    $mailer = new Mailer([
        'driver' => 'file',
        'from_email' => 'cinema@example.test',
        'from_name' => 'Cinema',
        'spool_dir' => $dir,
    ]);
    $assert($mailer->send(
        'owner@example.test', 'Owner', 'Contact: Seats',
        $message->htmlBody(), $message->textBody(),
        $message->email, $message->name
    ), 'Message written to test mailbox');
    $contents = file_get_contents((string) $mailer->getLastFile());
    $assert(str_contains((string) $contents, 'Reply-To: "Alex Visitor" <alex@example.test>'),
        'Visitor is Reply-To');
    $assert(str_contains((string) $contents, 'To: "Owner" <owner@example.test>'),
        'Owner is recipient');

    $payload = null;
    $api = new MailtrapApiClient([
        'endpoint' => 'https://sandbox.api.mailtrap.io/api/send/123',
        'token' => 'test-only',
    ], static function (string $url, string $json, array $headers) use (&$payload): array {
        $payload = json_decode($json, true);
        return ['status' => 200, 'body' => '{"success":true}', 'error' => ''];
    });
    $assert($api->send(
        'cinema@example.test', 'Cinema', 'owner@example.test', 'Owner',
        'Contact: Seats', $message->htmlBody(), $message->textBody(),
        $message->email, $message->name
    ), 'API transport accepts contact mail');
    $assert(($payload['reply_to']['email'] ?? null) === 'alex@example.test',
        'API payload includes visitor Reply-To');
} finally {
    if (isset($mailer) && $mailer->getLastFile() !== null) {
        unlink($mailer->getLastFile());
    }
    if (is_dir($dir)) {
        rmdir($dir);
    }
}
