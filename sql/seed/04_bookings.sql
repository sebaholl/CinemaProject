-- Fresh local demo only. Import after sql/cinema.sql into an EMPTY database.
-- See sql/README.md for the required file order. Do not use demo data in production.
USE cinema;
SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Demo bookings (on upcoming screenings so seats can be allocated) ----------
INSERT INTO Booking(booking_id,customer_id,screening_id,price) VALUES(1,1,31,300);
INSERT INTO BookingSeat(booking_id,screening_id,seat_id) VALUES(1,31,1);
INSERT INTO BookingSeat(booking_id,screening_id,seat_id) VALUES(1,31,2);
INSERT INTO Invoice(booking_id,booking_date,invoice_date,total) SELECT booking_id,booking_date,UTC_DATE(),price FROM Booking WHERE booking_id=1;
INSERT INTO Booking(booking_id,customer_id,screening_id,price) VALUES(2,2,32,300);
INSERT INTO BookingSeat(booking_id,screening_id,seat_id) VALUES(2,32,81);
INSERT INTO BookingSeat(booking_id,screening_id,seat_id) VALUES(2,32,82);
INSERT INTO Invoice(booking_id,booking_date,invoice_date,total) SELECT booking_id,booking_date,UTC_DATE(),price FROM Booking WHERE booking_id=2;
INSERT INTO Booking(booking_id,customer_id,screening_id,price) VALUES(3,3,37,150);
INSERT INTO BookingSeat(booking_id,screening_id,seat_id) VALUES(3,37,3);
INSERT INTO Invoice(booking_id,booking_date,invoice_date,total) SELECT booking_id,booking_date,UTC_DATE(),price FROM Booking WHERE booking_id=3;
