USE cinema;

CREATE TABLE booking_log (
    log_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    old_status VARCHAR(20) NOT NULL,
    new_status VARCHAR(20) NOT NULL,
    changed_at DATETIME NOT NULL,
    CONSTRAINT fk_booking_log_booking
        FOREIGN KEY (booking_id) REFERENCES Booking(booking_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TRIGGER IF EXISTS trg_booking_after_update;

DELIMITER $$

CREATE TRIGGER trg_booking_after_update
AFTER UPDATE ON Booking
FOR EACH ROW
BEGIN
    IF OLD.status <> 'cancelled' AND NEW.status = 'cancelled' THEN
        DELETE FROM BookingSeat WHERE booking_id = NEW.booking_id;

        INSERT INTO booking_log
            (booking_id, old_status, new_status, changed_at)
        VALUES
            (NEW.booking_id, OLD.status, NEW.status, UTC_TIMESTAMP());
    END IF;
END$$

DELIMITER ;