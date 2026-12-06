<?php
declare(strict_types=1);

final class AdminBookingRepository
{
    public function __construct(private PDO $db) {}

    /** @return array<int, array<string, mixed>> */
    public function movies(): array
    {
        return $this->db
            ->query('SELECT movie_id, title FROM Movie ORDER BY title, movie_id')
            ->fetchAll();
    }

    /**
     * @param array{date:string, movie_id:int, status:string, email:string} $filters
     * @return array{sql:string, params:array<string, int|string>}
     */
    private function conditions(array $filters): array
    {
        $parts = [];
        $params = [];

        if ($filters['date'] !== '') {
            $parts[] = 'v.screening_date = :screening_date';
            $params[':screening_date'] = $filters['date'];
        }

        if ($filters['movie_id'] > 0) {
            $parts[] = 'EXISTS (
                SELECT 1 FROM Screening sc
                WHERE sc.screening_id = v.screening_id
                  AND sc.movie_id = :movie_id
            )';
            $params[':movie_id'] = $filters['movie_id'];
        }

        if ($filters['status'] !== '') {
            $parts[] = 'v.status = :status';
            $params[':status'] = $filters['status'];
        }

        if ($filters['email'] !== '') {
            $parts[] = 'v.email = :email';
            $params[':email'] = $filters['email'];
        }

        return [
            'sql' => $parts === [] ? '' : ' WHERE ' . implode(' AND ', $parts),
            'params' => $params,
        ];
    }

    /** @param array<string, int|string> $params */
    private function bindFilters(PDOStatement $stmt, array $params): void
    {
        foreach ($params as $name => $value) {
            $stmt->bindValue(
                $name,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
    }

    /**
     * @param array{date:string, movie_id:int, status:string, email:string} $filters
     */
    public function count(array $filters): int
    {
        $condition = $this->conditions($filters);

        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM v_booking_overview v' . $condition['sql']
        );
        $this->bindFilters($stmt, $condition['params']);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array{date:string, movie_id:int, status:string, email:string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function search(array $filters, int $limit, int $offset): array
    {
        $condition = $this->conditions($filters);

        $stmt = $this->db->prepare(
            "SELECT v.booking_id, v.customer_name, v.email,
                    v.movie_title, v.screening_date, v.screening_time,
                    v.hall_name, v.booking_date, v.status,
                    v.price, v.invoice_id, v.invoice_total,
                    (
                        SELECT GROUP_CONCAT(
                            CONCAT(s.row_label, s.seat_number)
                            ORDER BY s.row_label, s.seat_number
                            SEPARATOR ', '
                        )
                        FROM BookingSeat bs
                        JOIN Seat s ON s.seat_id = bs.seat_id
                        WHERE bs.booking_id = v.booking_id
                    ) AS seat_labels
             FROM v_booking_overview v"
            . $condition['sql'] .
            ' ORDER BY v.booking_date DESC, v.booking_id DESC
              LIMIT :page_limit OFFSET :page_offset'
        );

        $this->bindFilters($stmt, $condition['params']);
        $stmt->bindValue(':page_limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':page_offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findById(int $bookingId): ?array
    {
        if ($bookingId < 1) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT booking_id, customer_id, customer_name, email,
                    movie_title, screening_date, screening_time,
                    hall_name, booking_date, status, price,
                    invoice_id, invoice_date, invoice_total
             FROM v_booking_overview
             WHERE booking_id = :booking_id'
        );
        $stmt->execute([':booking_id' => $bookingId]);

        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return string[] */
    public function seatLabels(int $bookingId): array
    {
        $stmt = $this->db->prepare(
            'SELECT CONCAT(s.row_label, s.seat_number) AS label
             FROM BookingSeat bs
             JOIN Seat s ON s.seat_id = bs.seat_id
             WHERE bs.booking_id = :booking_id
             ORDER BY s.row_label, s.seat_number'
        );
        $stmt->execute([':booking_id' => $bookingId]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return array<int, array<string, mixed>> */
    public function cancellationLog(int $bookingId): array
    {
        $stmt = $this->db->prepare(
            'SELECT old_status, new_status, changed_at
             FROM booking_log
             WHERE booking_id = :booking_id
             ORDER BY log_id DESC'
        );
        $stmt->execute([':booking_id' => $bookingId]);

        return $stmt->fetchAll();
    }

    /** Returns false if the booking does not exist or is already cancelled. */
    public function cancel(int $bookingId): bool
    {
        if ($bookingId < 1) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE Booking
             SET status = 'cancelled'
             WHERE booking_id = :booking_id
               AND status = 'confirmed'"
        );
        $stmt->execute([':booking_id' => $bookingId]);

        return $stmt->rowCount() === 1;
    }
}