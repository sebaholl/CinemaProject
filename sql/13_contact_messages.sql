USE cinema;

-- Keep a copy even if email delivery fails. Import once on each existing database.
CREATE TABLE IF NOT EXISTS contact_message (
    contact_message_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    delivery_status VARCHAR(10) NOT NULL DEFAULT 'pending',
    CONSTRAINT chk_contact_message_delivery
        CHECK (delivery_status IN ('pending', 'sent', 'failed')),
    INDEX idx_contact_message_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
