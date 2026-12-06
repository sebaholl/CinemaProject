-- Fresh install schema: tables, indexes, views and triggers.
-- Import into an EMPTY cinema database; optional demo data is in sql/seed/.
-- For an existing installation, use the numbered upgrade scripts instead;
-- see sql/README.md. Never reimport this file to upgrade.
USE cinema;

-- MySQL 8.0.16+ or MariaDB with enforced CHECK constraints (tested on 10.4).
SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- 1. Tables and foreign keys ------------------------------------------------
CREATE TABLE Customer (
 customer_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 first_name VARCHAR(100) NOT NULL,
 last_name VARCHAR(100) NOT NULL,
 email VARCHAR(254) NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_customer_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE AdminUser (
 admin_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 login VARCHAR(100) NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 UNIQUE KEY uq_admin_login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE Movie (
 movie_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(200) NOT NULL,
 genre VARCHAR(100) NOT NULL DEFAULT '',
 description TEXT NOT NULL,
 duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 age_rating VARCHAR(20) NOT NULL DEFAULT 'Not rated',
 release_date DATE NULL,
 cover_image VARCHAR(500) NULL,
 backdrop_image VARCHAR(500) NULL,
 is_featured TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE News (
 news_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(200) NOT NULL,
 category VARCHAR(80) NOT NULL DEFAULT 'News',
 description TEXT NOT NULL,
 publication_date DATE NOT NULL,
 image VARCHAR(500) NULL,
 admin_id INT UNSIGNED NULL,
 INDEX idx_news_admin (admin_id),
 CONSTRAINT fk_news_author FOREIGN KEY (admin_id) REFERENCES AdminUser(admin_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE CompanyInfo (
 company_info_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 opening_hours VARCHAR(255) NOT NULL,
 phone VARCHAR(40) NOT NULL,
 address VARCHAR(255) NOT NULL,
 email VARCHAR(254) NOT NULL,
 description TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per weekday; special dates override the regular week on the site.
CREATE TABLE OpeningHours (
 weekday TINYINT UNSIGNED NOT NULL PRIMARY KEY,
 opens_at TIME NULL,
 closes_at TIME NULL,
 is_closed BOOLEAN NOT NULL DEFAULT TRUE,
 CONSTRAINT chk_hours_weekday CHECK (weekday BETWEEN 1 AND 7),
 CONSTRAINT chk_hours_times CHECK (
  (is_closed = TRUE AND opens_at IS NULL AND closes_at IS NULL) OR
  (is_closed = FALSE AND opens_at IS NOT NULL AND closes_at IS NOT NULL AND opens_at < closes_at)
 )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE SpecialHours (
 special_hours_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 special_date DATE NOT NULL,
 label VARCHAR(100) NOT NULL,
 opens_at TIME NULL,
 closes_at TIME NULL,
 is_closed BOOLEAN NOT NULL DEFAULT TRUE,
 UNIQUE KEY uq_special_date (special_date),
 CONSTRAINT chk_special_times CHECK (
  (is_closed = TRUE AND opens_at IS NULL AND closes_at IS NULL) OR
  (is_closed = FALSE AND opens_at IS NOT NULL AND closes_at IS NOT NULL AND opens_at < closes_at)
 )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE ContactInfo (
 contact_info_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 kind VARCHAR(20) NOT NULL,
 label VARCHAR(80) NOT NULL,
 value VARCHAR(255) NOT NULL,
 CONSTRAINT chk_contact_kind CHECK (kind IN ('address','phone','email'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Retain visitor messages even if the configured email transport fails.
CREATE TABLE contact_message (
 contact_message_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(254) NOT NULL,
 subject VARCHAR(200) NOT NULL,
 message TEXT NOT NULL,
 created_at DATETIME NOT NULL,
 delivery_status VARCHAR(10) NOT NULL DEFAULT 'pending',
 CONSTRAINT chk_contact_message_delivery CHECK (delivery_status IN ('pending','sent','failed')),
 INDEX idx_contact_message_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Shared attempt counters survive new cookies and browser sessions.
CREATE TABLE form_rate_limit (
 scope VARCHAR(24) NOT NULL,
 client_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 window_bucket INT UNSIGNED NOT NULL,
 attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(scope,client_hash,window_bucket)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE MovieHall (
 hall_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 description TEXT NOT NULL,
 UNIQUE KEY uq_hall_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE Seat (
 seat_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 hall_id INT UNSIGNED NOT NULL,
 row_label VARCHAR(5) NOT NULL,
 seat_number SMALLINT UNSIGNED NOT NULL,
 seat_type VARCHAR(12) NOT NULL DEFAULT 'standard',
 UNIQUE KEY uq_hall_seat (hall_id,row_label,seat_number),
 CONSTRAINT chk_seat_number CHECK(seat_number > 0),
 CONSTRAINT chk_seat_type CHECK(seat_type IN ('standard','luxury','accessible')),
 CONSTRAINT fk_seat_hall FOREIGN KEY(hall_id) REFERENCES MovieHall(hall_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE Screening (
 screening_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 movie_id INT UNSIGNED NOT NULL,
 hall_id INT UNSIGNED NOT NULL,
 screening_date DATE NOT NULL,
 screening_time TIME NOT NULL,
 format VARCHAR(60) NOT NULL DEFAULT '2D, Eng subs',
 price_kr SMALLINT UNSIGNED NOT NULL DEFAULT 150,
 UNIQUE KEY uq_hall_screening_start (hall_id,screening_date,screening_time),
 CONSTRAINT fk_screening_movie FOREIGN KEY(movie_id) REFERENCES Movie(movie_id) ON DELETE RESTRICT,
 CONSTRAINT fk_screening_hall FOREIGN KEY(hall_id) REFERENCES MovieHall(hall_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Optional curated daily showings; removing a showing removes its feature flag.
CREATE TABLE front_page_showing (
 screening_id INT UNSIGNED NOT NULL PRIMARY KEY,
 showing_date DATE NOT NULL,
 CONSTRAINT fk_front_page_screening FOREIGN KEY (screening_id)
  REFERENCES Screening(screening_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE Booking (
 booking_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 customer_id INT UNSIGNED NOT NULL,
 screening_id INT UNSIGNED NOT NULL,
 price DECIMAL(10,2) NOT NULL,
 booking_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 status VARCHAR(20) NOT NULL DEFAULT 'confirmed',
 UNIQUE KEY uq_booking_screening (booking_id,screening_id),
 CONSTRAINT chk_booking_price CHECK(price >= 0),
 CONSTRAINT chk_booking_status CHECK(status IN ('confirmed','cancelled')),
 CONSTRAINT fk_booking_customer FOREIGN KEY(customer_id) REFERENCES Customer(customer_id) ON DELETE RESTRICT,
 CONSTRAINT fk_booking_screening FOREIGN KEY(screening_id) REFERENCES Screening(screening_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE booking_log (
 log_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id INT UNSIGNED NOT NULL,
 old_status VARCHAR(20) NOT NULL,
 new_status VARCHAR(20) NOT NULL,
 changed_at DATETIME NOT NULL,
 CONSTRAINT fk_booking_log_booking FOREIGN KEY (booking_id) REFERENCES Booking(booking_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- screening_id is a constrained copy of Booking.screening_id, required to enforce
-- UNIQUE(screening_id,seat_id) atomically across different bookings.
CREATE TABLE BookingSeat (
 booking_id INT UNSIGNED NOT NULL,
 screening_id INT UNSIGNED NOT NULL,
 seat_id INT UNSIGNED NOT NULL,
 PRIMARY KEY(booking_id,seat_id),
 UNIQUE KEY uq_screening_seat(screening_id,seat_id),
 CONSTRAINT fk_bookingseat_booking FOREIGN KEY(booking_id,screening_id)
  REFERENCES Booking(booking_id,screening_id) ON DELETE RESTRICT,
 CONSTRAINT fk_bookingseat_seat FOREIGN KEY(seat_id) REFERENCES Seat(seat_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE Invoice (
 invoice_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id INT UNSIGNED NULL,
 booking_date DATETIME NOT NULL,
 invoice_date DATE NOT NULL,
 total DECIMAL(10,2) NOT NULL,
 customer_name VARCHAR(200) NULL,
 customer_address VARCHAR(500) NULL,
 subtotal DECIMAL(10,2) NULL,
 vat_amount DECIMAL(10,2) NULL,
 UNIQUE KEY uq_invoice_booking(booking_id),
 CONSTRAINT chk_invoice_total CHECK(total >= 0),
 CONSTRAINT fk_invoice_booking FOREIGN KEY(booking_id) REFERENCES Booking(booking_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- A manual invoice has line items; a booking invoice keeps its booking reference.
CREATE TABLE InvoiceLine (
 invoice_line_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 invoice_id INT UNSIGNED NOT NULL,
 description VARCHAR(255) NOT NULL,
 quantity INT UNSIGNED NOT NULL,
 unit_price DECIMAL(10,2) NOT NULL,
 line_total DECIMAL(10,2) NOT NULL,
 CONSTRAINT fk_invoice_line_invoice FOREIGN KEY (invoice_id) REFERENCES Invoice(invoice_id) ON DELETE RESTRICT,
 CONSTRAINT chk_invoice_line_quantity CHECK (quantity > 0),
 CONSTRAINT chk_invoice_line_unit_price CHECK (unit_price >= 0),
 CONSTRAINT chk_invoice_line_total CHECK (line_total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Search and join indexes -----------------------------------------------
CREATE INDEX idx_screening_date_time ON Screening(screening_date,screening_time);
CREATE INDEX idx_booking_customer ON Booking(customer_id);
CREATE INDEX idx_news_publication ON News(publication_date,news_id);
-- uq_screening_seat and uq_hall_seat above also serve as unique indexes.

-- 3. Read models used by repositories --------------------------------------
CREATE VIEW v_screenings_with_seats_left AS
SELECT sc.screening_id,sc.movie_id,m.title AS movie_title,sc.hall_id,h.name AS hall_name,
 sc.screening_date,sc.screening_time,sc.format,
 COALESCE(cap.total_seats,0) AS total_seats,
 COALESCE(taken.booked_seats,0) AS booked_seats,
 CAST(COALESCE(cap.total_seats,0) AS SIGNED)-CAST(COALESCE(taken.booked_seats,0) AS SIGNED) AS seats_left
FROM Screening sc JOIN Movie m ON m.movie_id=sc.movie_id
JOIN MovieHall h ON h.hall_id=sc.hall_id
LEFT JOIN (SELECT hall_id,COUNT(*) AS total_seats FROM Seat GROUP BY hall_id) cap ON cap.hall_id=sc.hall_id
LEFT JOIN (SELECT screening_id,COUNT(*) AS booked_seats FROM BookingSeat GROUP BY screening_id) taken ON taken.screening_id=sc.screening_id;
-- Used by: profile.php (my bookings), invoice.php, confirmation.php and the
-- ticket confirmation email (BookingRepository::findTicket / findOwnedOverview).
-- movie_id, cover_image and format are here for the ticket/receipt layout.
CREATE VIEW v_booking_overview AS
SELECT b.booking_id,b.customer_id,CONCAT(c.first_name,' ',c.last_name) AS customer_name,
 c.email,b.screening_id,m.movie_id,m.title AS movie_title,m.cover_image,
 sc.screening_date,sc.screening_time,sc.format,
 h.name AS hall_name,b.status,b.booking_date,b.price,
 COALESCE(active.active_seats,0) AS active_seats,
 i.invoice_id,i.invoice_date,i.total AS invoice_total
FROM Booking b JOIN Customer c ON c.customer_id=b.customer_id
JOIN Screening sc ON sc.screening_id=b.screening_id JOIN Movie m ON m.movie_id=sc.movie_id
JOIN MovieHall h ON h.hall_id=sc.hall_id
LEFT JOIN Invoice i ON i.booking_id=b.booking_id
LEFT JOIN (SELECT booking_id,COUNT(*) AS active_seats FROM BookingSeat GROUP BY booking_id) active
 ON active.booking_id=b.booking_id;

-- 4. Booking integrity and cancellation triggers ---------------------------
DELIMITER $$
CREATE TRIGGER trg_bookingseat_before_insert BEFORE INSERT ON BookingSeat FOR EACH ROW
BEGIN
 DECLARE v_status VARCHAR(20) DEFAULT NULL;
 DECLARE v_hall INT UNSIGNED DEFAULT NULL;
 DECLARE v_seat_hall INT UNSIGNED DEFAULT NULL;
 DECLARE v_date DATE DEFAULT NULL;
 DECLARE v_time TIME DEFAULT NULL;
 SELECT status INTO v_status FROM Booking WHERE booking_id=NEW.booking_id FOR UPDATE;
 IF v_status IS NULL OR v_status <> 'confirmed' THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Booking must be confirmed';
 END IF;
 SELECT hall_id,screening_date,screening_time INTO v_hall,v_date,v_time
 FROM Screening WHERE screening_id=NEW.screening_id;
 SELECT hall_id INTO v_seat_hall FROM Seat WHERE seat_id=NEW.seat_id;
 IF v_date IS NULL OR v_seat_hall IS NULL THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Screening or seat missing';
 END IF;
 IF TIMESTAMP(v_date,v_time) <= UTC_TIMESTAMP() THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Screening has already started';
 END IF;
 IF v_hall <> v_seat_hall THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Seat is in another hall';
 END IF;
END$$
CREATE TRIGGER trg_booking_after_update AFTER UPDATE ON Booking FOR EACH ROW
BEGIN
 IF OLD.status <> 'cancelled' AND NEW.status='cancelled' THEN
  DELETE FROM BookingSeat WHERE booking_id=NEW.booking_id;
  INSERT INTO booking_log (booking_id,old_status,new_status,changed_at)
   VALUES (NEW.booking_id,OLD.status,NEW.status,UTC_TIMESTAMP());
 END IF;
END$$
CREATE TRIGGER trg_bookingseat_before_update BEFORE UPDATE ON BookingSeat FOR EACH ROW
BEGIN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Seat allocation cannot be changed; cancel and rebook';
END$$
CREATE TRIGGER trg_booking_before_update BEFORE UPDATE ON Booking FOR EACH ROW
BEGIN
 IF NEW.customer_id <> OLD.customer_id OR NEW.screening_id <> OLD.screening_id THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Booking customer and screening cannot change';
 END IF;
 IF OLD.status='cancelled' AND NEW.status <> 'cancelled' THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cancelled bookings cannot be reactivated';
 END IF;
END$$
DELIMITER ;
