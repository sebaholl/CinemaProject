USE cinema;

-- Booking invoices keep their booking_id. Manual invoices have NULL here.
ALTER TABLE Invoice
    MODIFY booking_id INT UNSIGNED NULL,
    ADD customer_name VARCHAR(200) NULL,
    ADD customer_address VARCHAR(500) NULL,
    ADD subtotal DECIMAL(10,2) NULL,
    ADD vat_amount DECIMAL(10,2) NULL;

CREATE TABLE InvoiceLine (
    invoice_line_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT UNSIGNED NOT NULL,
    description VARCHAR(255) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_invoice_line_invoice
        FOREIGN KEY (invoice_id) REFERENCES Invoice(invoice_id)
        ON DELETE RESTRICT,
    CONSTRAINT chk_invoice_line_quantity CHECK (quantity > 0),
    CONSTRAINT chk_invoice_line_unit_price CHECK (unit_price >= 0),
    CONSTRAINT chk_invoice_line_total CHECK (line_total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;