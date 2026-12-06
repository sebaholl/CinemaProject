-- Refresh demo screening dates.
--
-- Why: cinema.sql seeds screenings relative to the day it is imported
-- (DATE_ADD(UTC_DATE(), ...)). A week later they are all in the past, so the
-- front page shows no showtimes and no "now showing" movies.
--
-- What it does: moves every screening forward by the same number of days so the
-- earliest screening lands on today (UTC, same as the PHP code uses).
-- Bookings point at screenings by id, so they move along with them - nothing is
-- deleted. Run it again whenever the demo data goes stale (e.g. before the exam).
--
-- Run in phpMyAdmin (SQL tab on the cinema DB) or:
--   mysql -u root cinema < sql/patches/refresh-demo-screening-dates.sql

SET @shift_days := (SELECT DATEDIFF(UTC_DATE(), MIN(screening_date)) FROM Screening);

-- Latest dates first, so a row never moves onto a slot (hall+date+time) that
-- another row still holds -> no clash with the uq_hall_screening_start key.
UPDATE Screening
SET screening_date = DATE_ADD(screening_date, INTERVAL @shift_days DAY)
WHERE @shift_days > 0
ORDER BY screening_date DESC;
