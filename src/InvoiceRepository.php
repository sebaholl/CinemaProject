<?php
declare(strict_types=1);

final class InvoiceRepository
{
    public function __construct(private PDO $db) {}

    /** Turn integer øre into an exact DECIMAL-compatible string. */
    public static function money(int $ore): string
    {
        return intdiv($ore, 100) . '.' . str_pad(
            (string) ($ore % 100),
            2,
            '0',
            STR_PAD_LEFT
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        return $this->db->query(
            "SELECT i.invoice_id, i.booking_id, i.invoice_date, i.total,
                    COALESCE(
                        i.customer_name,
                        CONCAT(c.first_name, ' ', c.last_name)
                    ) AS customer_name
             FROM Invoice i
             LEFT JOIN Booking b ON b.booking_id = i.booking_id
             LEFT JOIN Customer c ON c.customer_id = b.customer_id
             ORDER BY i.invoice_id DESC"
        )->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function bookingsWithoutInvoice(): array
    {
        return $this->db->query(
            "SELECT v.booking_id, v.customer_name, v.movie_title,
                    v.screening_date, v.price
             FROM v_booking_overview v
             WHERE v.invoice_id IS NULL
             ORDER BY v.booking_id DESC"
        )->fetchAll();
    }

    /**
     * Used by checkout and the admin. If checkout already started a
     * transaction, this method participates in that transaction.
     */
    public function createForBooking(int $bookingId): int
    {
        if ($bookingId < 1) {
            throw new DomainException('Invalid booking.');
        }

        $ownsTransaction = !$this->db->inTransaction();

        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT booking_id, booking_date, price
                 FROM Booking
                 WHERE booking_id = :booking_id
                 FOR UPDATE'
            );
            $stmt->execute([':booking_id' => $bookingId]);
            $booking = $stmt->fetch();

            if ($booking === false) {
                throw new DomainException('Booking not found.');
            }

            $check = $this->db->prepare(
                'SELECT invoice_id FROM Invoice WHERE booking_id = :booking_id'
            );
            $check->execute([':booking_id' => $bookingId]);

            if ($check->fetchColumn() !== false) {
                throw new DomainException('This booking already has an invoice.');
            }

            $insert = $this->db->prepare(
                'INSERT INTO Invoice
                    (booking_id, booking_date, invoice_date, total)
                 VALUES
                    (:booking_id, :booking_date, UTC_DATE(), :total)'
            );
            $insert->execute([
                ':booking_id' => $bookingId,
                ':booking_date' => $booking['booking_date'],
                ':total' => $booking['price'],
            ]);

            $invoiceId = (int) $this->db->lastInsertId();

            if ($ownsTransaction) {
                $this->db->commit();
            }

            return $invoiceId;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * $lines contain validated descriptions, quantities and integer øre prices.
     *
     * @param array<int, array{description:string, quantity:int, unit_ore:int}> $lines
     */
    public function createManual(
        string $customerName,
        string $customerAddress,
        array $lines
    ): int {
        if ($lines === [] || count($lines) > 20) {
            throw new DomainException('Enter between 1 and 20 invoice lines.');
        }

        $subtotalOre = 0;

        foreach ($lines as $line) {
            if ($line['description'] === ''
                || $line['quantity'] < 1
                || $line['quantity'] > 1000
                || $line['unit_ore'] < 0
                || $line['unit_ore'] > 10000000) {
                throw new DomainException('Invalid invoice line.');
            }

            $subtotalOre += $line['quantity'] * $line['unit_ore'];
        }

        // Danish 25% VAT. Round the total VAT once, half up, in integer øre.
        $vatOre = intdiv($subtotalOre + 2, 4);
        $totalOre = $subtotalOre + $vatOre;

        // DECIMAL(10,2) holds at most 99,999,999.99.
        if ($totalOre > 9999999999) {
            throw new DomainException('Invoice total is too large.');
        }

        $this->db->beginTransaction();

        try {
            $insert = $this->db->prepare(
                'INSERT INTO Invoice
                    (booking_id, booking_date, invoice_date, total,
                     customer_name, customer_address, subtotal, vat_amount)
                 VALUES
                    (NULL, UTC_TIMESTAMP(), UTC_DATE(), :total,
                     :customer_name, :customer_address, :subtotal, :vat)'
            );
            $insert->execute([
                ':total' => self::money($totalOre),
                ':customer_name' => $customerName,
                ':customer_address' => $customerAddress,
                ':subtotal' => self::money($subtotalOre),
                ':vat' => self::money($vatOre),
            ]);

            $invoiceId = (int) $this->db->lastInsertId();

            $insertLine = $this->db->prepare(
                'INSERT INTO InvoiceLine
                    (invoice_id, description, quantity, unit_price, line_total)
                 VALUES
                    (:invoice_id, :description, :quantity, :unit_price, :line_total)'
            );

            foreach ($lines as $line) {
                $insertLine->execute([
                    ':invoice_id' => $invoiceId,
                    ':description' => $line['description'],
                    ':quantity' => $line['quantity'],
                    ':unit_price' => self::money($line['unit_ore']),
                    ':line_total' => self::money(
                        $line['quantity'] * $line['unit_ore']
                    ),
                ]);
            }

            $this->db->commit();
            return $invoiceId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function findById(int $invoiceId): ?array
    {
        if ($invoiceId < 1) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT i.invoice_id, i.booking_id, i.invoice_date,
                    i.total, i.subtotal, i.vat_amount,
                    i.customer_address,
                    COALESCE(
                        i.customer_name,
                        CONCAT(c.first_name, ' ', c.last_name)
                    ) AS customer_name,
                    c.customer_id,
                    b.status AS booking_status,
                    m.title AS movie_title,
                    sc.screening_date, sc.screening_time,
                    h.name AS hall_name
             FROM Invoice i
             LEFT JOIN Booking b ON b.booking_id = i.booking_id
             LEFT JOIN Customer c ON c.customer_id = b.customer_id
             LEFT JOIN Screening sc ON sc.screening_id = b.screening_id
             LEFT JOIN Movie m ON m.movie_id = sc.movie_id
             LEFT JOIN MovieHall h ON h.hall_id = sc.hall_id
             WHERE i.invoice_id = :invoice_id"
        );
        $stmt->execute([':invoice_id' => $invoiceId]);

        $invoice = $stmt->fetch();
        return $invoice === false ? null : $invoice;
    }

    public function findByBookingId(int $bookingId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT invoice_id FROM Invoice WHERE booking_id = :booking_id'
        );
        $stmt->execute([':booking_id' => $bookingId]);

        $invoiceId = $stmt->fetchColumn();

        return $invoiceId === false
            ? null
            : $this->findById((int) $invoiceId);
    }

    /** @return array<int, array<string, mixed>> */
    public function lines(int $invoiceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT description, quantity, unit_price, line_total
             FROM InvoiceLine
             WHERE invoice_id = :invoice_id
             ORDER BY invoice_line_id'
        );
        $stmt->execute([':invoice_id' => $invoiceId]);

        return $stmt->fetchAll();
    }

    public function seatLabels(int $bookingId): string
    {
        $stmt = $this->db->prepare(
            "SELECT GROUP_CONCAT(
                CONCAT(s.row_label, s.seat_number)
                ORDER BY s.row_label, s.seat_number SEPARATOR ', '
             )
             FROM BookingSeat bs
             JOIN Seat s ON s.seat_id = bs.seat_id
             WHERE bs.booking_id = :booking_id"
        );
        $stmt->execute([':booking_id' => $bookingId]);

        return (string) ($stmt->fetchColumn() ?: '');
    }
}