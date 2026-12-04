<?php
declare(strict_types=1);

final class ContactMessage
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $subject,
        public readonly string $message
    ) {}

    public static function fromInput(array $input): self
    {
        $fields = [];
        foreach (['name', 'email', 'subject', 'message'] as $key) {
            if (!isset($input[$key]) || !is_string($input[$key])) {
                throw new DomainException('Complete every field.');
            }
            $fields[$key] = trim($input[$key]);
        }

        foreach (['name', 'email', 'subject'] as $key) {
            if (preg_match('/[\r\n\0]/', $fields[$key]) === 1) {
                throw new DomainException('Name, email and subject must be on one line.');
            }
        }

        if ($fields['name'] === '' || mb_strlen($fields['name']) > 100
            || $fields['email'] === '' || strlen($fields['email']) > 254
            || filter_var($fields['email'], FILTER_VALIDATE_EMAIL) === false
            || $fields['subject'] === '' || mb_strlen($fields['subject']) > 200
            || $fields['message'] === '' || mb_strlen($fields['message']) > 5000) {
            throw new DomainException('Check your name, email, subject and message lengths.');
        }

        return new self(
            $fields['name'], $fields['email'],
            $fields['subject'], $fields['message']
        );
    }

    public function textBody(): string
    {
        return "New cinema contact message\n\n"
            . "From: {$this->name} <{$this->email}>\n"
            . "Subject: {$this->subject}\n\n{$this->message}\n";
    }

    public function htmlBody(): string
    {
        return '<h1>New cinema contact message</h1>'
            . '<p><strong>From:</strong> ' . self::escape($this->name)
            . ' &lt;' . self::escape($this->email) . '&gt;</p>'
            . '<p><strong>Subject:</strong> ' . self::escape($this->subject) . '</p>'
            . '<p style="white-space:pre-wrap">' . self::escape($this->message) . '</p>';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
