<?php
declare(strict_types=1);

// Writes bookings and allocated seats to the database.
// InvoiceRepository creates the invoice in the same transaction.
final class BookingRepository
{
    public function __construct(private PDO $db) {}

    /**
     * Create a confirmed booking, its seats, and an invoice in one transaction.
     *
     * @param Seat[] $allSeats
     * @param int[] $selectedSeatIds
     * @throws BookingException
     */
    public function create(
        int $screeningId,
        int $customerId,
        array $allSeats,
        array $selectedSeatIds
    ): Booking {
        $seatIds = array_values(
            array_unique(array_map('intval', $selectedSeatIds))
        );

        if ($screeningId < 1 || $customerId < 1 || $seatIds === []) {
            throw new BookingException('Please choose valid seats.');
        }

        try {
            $this->db->beginTransaction();

            // Lock the showing while reading its price and creating the booking.
            // An admin price update must wait until this transaction finishes.
            $priceStmt = $this->db->prepare(
                'SELECT price_kr
                 FROM Screening
                 WHERE screening_id = :id
                 FOR UPDATE'
            );
            $priceStmt->execute([':id' => $screeningId]);
            $standardPrice = $priceStmt->fetchColumn();

            if ($standardPrice === false) {
                throw new BookingException('Showing not found.');
            }

            // Seat types came from the database for this showing.
            // Never use a total submitted by the browser.
            $priceById = [];

            foreach ($allSeats as $seat) {
                $priceById[$seat->getId()] = Pricing::priceFor(
                    $seat->getSeatType(),
                    (int) $standardPrice
                );
            }

            $total = 0;

            foreach ($seatIds as $seatId) {
                if (!isset($priceById[$seatId])) {
                    throw new BookingException(
                        'Please choose seats from this auditorium.'
                    );
                }

                $total += $priceById[$seatId];
            }

            $now = gmdate('Y-m-d H:i:s');

            // The seat-allocation trigger requires a confirmed booking.
            $stmt = $this->db->prepare(
                'INSERT INTO Booking
                    (customer_id, screening_id, price, booking_date, status)
                 VALUES
                    (:customer_id, :screening_id, :price, :booking_date, :status)'
            );
            $stmt->execute([
                ':customer_id' => $customerId,
                ':screening_id' => $screeningId,
                ':price' => $total,
                ':booking_date' => $now,
                ':status' => 'confirmed',
            ]);

            $bookingId = (int) $this->db->lastInsertId();

            // UNIQUE(screening_id, seat_id) prevents two bookings from
            // allocating the same seat for this showing.
            $seatStmt = $this->db->prepare(
                'INSERT INTO BookingSeat
                    (booking_id, screening_id, seat_id)
                 VALUES
                    (:booking_id, :screening_id, :seat_id)'
            );

            foreach ($seatIds as $seatId) {
                $seatStmt->execute([
                    ':booking_id' => $bookingId,
                    ':screening_id' => $screeningId,
                    ':seat_id' => $seatId,
                ]);
            }

            // Reuse the same invoice creation method as the admin.
            // It joins this transaction, so a failed invoice rolls back
            // the booking and its seat allocations too.
            (new InvoiceRepository($this->db))->createForBooking($bookingId);

            $this->db->commit();

            return new Booking(
                $bookingId,
                $customerId,
                $screeningId,
                $seatIds,
                $total
            );
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $sqlState = (string) $exception->getCode();
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);

            if ($sqlState === '23000'
                || $driverCode === 1062
                || $sqlState === '45000') {
                throw new BookingException(
                    'Sorry — those seats could not be booked. Please choose again.'
                );
            }

            throw new BookingException(
                'The booking could not be completed. Please try again.'
            );
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * How many seats this customer already holds (in CONFIRMED bookings) for one screening.
     * Backs the "max 5 seats per customer per showing" rule: SeatRules adds this to the new
     * selection. Uses idx_booking_customer + uq_screening_seat on the join/filter.
     */
    public function countConfirmedSeatsForCustomer(int $screeningId, int $customerId): int
    {
        if ($screeningId < 1 || $customerId < 1) { return 0; }
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM BookingSeat bs
             JOIN Booking b ON b.booking_id = bs.booking_id
             WHERE b.screening_id = :screening_id
               AND b.customer_id = :customer_id
               AND b.status = :status'
        );
        $stmt->execute([
            ':screening_id' => $screeningId,
            ':customer_id'  => $customerId,
            ':status'       => 'confirmed',
        ]);
        return (int) $stmt->fetchColumn();
    }

    /** One booking summary from v_booking_overview, or null. */
    public function findOverview(int $bookingId): ?array
    {
        if ($bookingId < 1) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT booking_id, customer_name, movie_title,
                    screening_date, screening_time, hall_name,
                    status, price, invoice_id, invoice_date, invoice_total
             FROM v_booking_overview
             WHERE booking_id = :id'
        );
        $stmt->execute([':id' => $bookingId]);

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** Return the booking only if it belongs to this customer. */
    public function findOwnedOverview(
        int $bookingId,
        int $customerId
    ): ?array {
        if ($bookingId < 1 || $customerId < 1) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT booking_id, customer_name, movie_title,
                    screening_date, screening_time, hall_name,
                    status, price, invoice_id, invoice_date, invoice_total
             FROM v_booking_overview
             WHERE booking_id = :booking_id
               AND customer_id = :customer_id'
        );
        $stmt->execute([
            ':booking_id' => $bookingId,
            ':customer_id' => $customerId,
        ]);

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** Cancel an owned booking only if its showing is over two hours away. */
    public function cancelOwnedBooking(
        int $bookingId,
        int $customerId
    ): bool {
        if ($bookingId < 1 || $customerId < 1) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE Booking AS b
             JOIN Screening AS sc ON sc.screening_id = b.screening_id
             SET b.status = 'cancelled'
             WHERE b.booking_id = :booking_id
               AND b.customer_id = :customer_id
               AND b.status = 'confirmed'
               AND TIMESTAMP(sc.screening_date, sc.screening_time)
                   > UTC_TIMESTAMP() + INTERVAL 2 HOUR"
        );
        $stmt->execute([
            ':booking_id' => $bookingId,
            ':customer_id' => $customerId,
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Everything needed to print this customer's ticket/receipt, in two queries.
     *
     * Reads v_booking_overview (same ownership check as findOwnedOverview - a
     * customer can only ever pull up their own booking), then the seat rows, and
     * prices each seat with the same Pricing rules the checkout charged with.
     * The ticket code is derived from the booking id, not stored.
     */
    public function findTicket(int $bookingId, int $customerId, string $ticketSecret): ?Ticket
    {
        if ($bookingId < 1 || $customerId < 1) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT booking_id, customer_name, email, movie_title, cover_image,
                    screening_date, screening_time, format, hall_name,
                    status, price, booking_date, invoice_id, invoice_total
             FROM v_booking_overview
             WHERE booking_id = :booking_id
               AND customer_id = :customer_id'
        );
        $stmt->execute([
            ':booking_id'  => $bookingId,
            ':customer_id' => $customerId,
        ]);

        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        $seats = $this->findSeatDetails($bookingId);

        // The invoice total is what was actually charged; fall back to the
        // booking price if an invoice row is somehow missing.
        $total = (int) round((float) ($row['invoice_total'] ?? $row['price']));

        return new Ticket(
            (int) $row['booking_id'],
            $row['invoice_id'] !== null ? (int) $row['invoice_id'] : null,
            TicketCode::forBooking((int) $row['booking_id'], $ticketSecret),
            (string) $row['customer_name'],
            (string) $row['email'],
            (string) $row['movie_title'],
            $row['cover_image'] !== null ? (string) $row['cover_image'] : null,
            (string) $row['hall_name'],
            (string) $row['screening_date'],
            (string) $row['screening_time'],
            (string) $row['format'],
            $seats,
            $total,
            (string) $row['booking_date'],
            (string) $row['status'],
        );
    }

    /**
     * One row per booked seat, with the price that seat type costs.
     * Same query as findSeatLabels() plus the seat type, so the receipt can list
     * "F3 standard 150 kr" per line instead of just a total.
     *
     * @return array<int,array{label:string,type:string,price:int}>
     */
    public function findSeatDetails(int $bookingId): array
    {
        if ($bookingId < 1) { return []; }
        $stmt = $this->db->prepare(
            'SELECT s.row_label, s.seat_number, s.seat_type, sc.price_kr
             FROM BookingSeat bs JOIN Seat s ON s.seat_id = bs.seat_id
             JOIN Booking b ON b.booking_id = bs.booking_id
             JOIN Screening sc ON sc.screening_id = b.screening_id
             WHERE bs.booking_id = :id
             ORDER BY s.row_label, s.seat_number'
        );
        $stmt->execute([':id' => $bookingId]);

        return array_map(
            static fn(array $r): array => [
                'label' => $r['row_label'] . $r['seat_number'],
                'type'  => (string) $r['seat_type'],
                'price' => Pricing::priceFor((string) $r['seat_type'], (int) $r['price_kr']),
            ],
            $stmt->fetchAll()
        );
    }

    /** @return string[] Seat labels such as "F3". */
    public function findSeatLabels(int $bookingId): array
    {
        if ($bookingId < 1) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT s.row_label, s.seat_number
             FROM BookingSeat AS bs
             JOIN Seat AS s ON s.seat_id = bs.seat_id
             WHERE bs.booking_id = :id
             ORDER BY s.row_label, s.seat_number'
        );
        $stmt->execute([':id' => $bookingId]);

        return array_map(
            static fn (array $row): string =>
                $row['row_label'] . $row['seat_number'],
            $stmt->fetchAll()
        );
    }
}