-- Extend demo screenings to 3 weeks (+ a few spare days).
--
-- Why: the front page now shows 21 days of showtimes (7 at a time, with an arrow
-- on every movie row to page forward). A database imported from the old
-- cinema.sql only holds 7 days, so everything after day 7 was empty.
--
-- What it does: copies the first 7 days of the programme forward by 7, 14 and 21
-- days (same movie, hall, time and format). Nothing existing is changed or deleted.
-- INSERT IGNORE + the uq_hall_screening_start key make it safe to run twice
-- (a slot that already exists is skipped, so no duplicates).
--
-- Run in phpMyAdmin (SQL tab on the cinema DB) or:
--   mysql -u root cinema < sql/patches/extend-demo-screenings.sql

SET @first_day := (SELECT MIN(screening_date) FROM Screening);

INSERT IGNORE INTO Screening (movie_id, hall_id, screening_date, screening_time, format)
SELECT s.movie_id, s.hall_id, DATE_ADD(s.screening_date, INTERVAL w.weeks * 7 DAY), s.screening_time, s.format
FROM Screening s
JOIN (SELECT 1 AS weeks UNION SELECT 2 UNION SELECT 3) w
WHERE s.screening_date BETWEEN @first_day AND DATE_ADD(@first_day, INTERVAL 6 DAY);
