<?php
declare(strict_types=1);

final class ContactMessageRepository
{
    public function __construct(private PDO $db) {}

    public function create(ContactMessage $message): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO contact_message (name, email, subject, message, created_at, delivery_status)
             VALUES (:name, :email, :subject, :message, UTC_TIMESTAMP(), :status)'
        );
        $stmt->execute([
            ':name' => $message->name,
            ':email' => $message->email,
            ':subject' => $message->subject,
            ':message' => $message->message,
            ':status' => 'pending',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function setDeliveryStatus(int $id, string $status): void
    {
        if (!in_array($status, ['sent', 'failed'], true)) {
            throw new InvalidArgumentException('Invalid delivery status.');
        }
        $stmt = $this->db->prepare(
            'UPDATE contact_message SET delivery_status = :status WHERE contact_message_id = :id'
        );
        $stmt->execute([':status' => $status, ':id' => $id]);
    }

    public function findRecent(int $limit = 100): array
    {
        $stmt = $this->db->prepare(
            'SELECT contact_message_id, name, email, subject, message, created_at, delivery_status
             FROM contact_message ORDER BY contact_message_id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
