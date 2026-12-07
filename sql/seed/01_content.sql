-- Fresh local demo only. Import after sql/cinema.sql into an EMPTY database.
-- See sql/README.md for the required file order. Do not use demo data in production.
USE cinema;
SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- 1. Fictional demo content ----------------------------------------------------
-- Film titles are real and source-checked; schedules, halls, users and bookings
-- are fictional. The demo bcrypt hash is for "password"; do not deploy these
-- demo accounts or this password to a public server.
INSERT INTO Customer(customer_id,first_name,last_name,email,password_hash) VALUES
(1,'Alice','Demo','alice@example.test','$2y$10$wXtHIGzmhLYMwbfkdxABnev1fQT8tPQgC2kxJ/nzoYSQCXJby54rK'),
(2,'Bob','Demo','bob@example.test','$2y$10$wXtHIGzmhLYMwbfkdxABnev1fQT8tPQgC2kxJ/nzoYSQCXJby54rK'),
(3,'Charlie','Demo','charlie@example.test','$2y$10$wXtHIGzmhLYMwbfkdxABnev1fQT8tPQgC2kxJ/nzoYSQCXJby54rK');
INSERT INTO AdminUser(admin_id,name,login,password_hash) VALUES(1,'Demo Admin','demo-admin','$2y$10$wXtHIGzmhLYMwbfkdxABnev1fQT8tPQgC2kxJ/nzoYSQCXJby54rK');
-- Demo film titles (English). Based on the Esbjerg Broen programme of 4 November 2026,
-- shown here with English titles. Descriptions are original project metadata, not copied
-- synopses. Artwork is intentionally absent.
INSERT INTO Movie(movie_id,title,genre,description,duration_minutes,cover_image,backdrop_image,is_featured) VALUES
(1,'Avengers: Doomsday','Action','Demo project listing; screening times below are not official.',150,'assets/img/avengers-doomsday.png',NULL,0),
(2,'Spider-Man: Brand New Day','Action','Demo project listing; screening times below are not official.',120,'assets/img/spiderman-brand-new-day.png','assets/img/spiderman-brand-new-day-hero.png',1),
(4,'Dune: Part Three','Sci-Fi','Demo project listing; screening times below are not official.',155,'assets/img/dune-part-3.png',NULL,0),
(5,'Clayface','Horror','Listed in Esbjerg Broen cinema programme on 4 November 2026. Demo project listing; screening times below are not official.',98,'assets/img/clayface.png',NULL,0),
(6,'Pirates of the Caribbean: Dead Man''s Chest','Adventure','Demo project listing; screening times below are not official.',151,'assets/img/pirates-dead-mans-chest.png',NULL,0),
(7,'The Forgotten Island','Drama','Listed in Esbjerg Broen cinema programme on 4 November 2026. Demo project listing; screening times below are not official.',101,'https://placehold.co/400x600/101014/e94560/png?text=The+Forgotten+Island',NULL,0),
(8,'The Influencer Project','Satire','Listed in Esbjerg Broen cinema programme on 4 November 2026. Demo project listing; screening times below are not official.',95,'https://placehold.co/400x600/101014/e94560/png?text=The+Influencer',NULL,0),
(9,'Street Fighter','Action','Listed in Esbjerg Broen cinema programme on 4 November 2026. Demo project listing; screening times below are not official.',130,'assets/img/street-fighter.png',NULL,0),
(10,'The Odyssey','Epic','Listed in Esbjerg Broen cinema programme on 4 November 2026. Demo project listing; screening times below are not official.',166,'https://placehold.co/400x600/101014/e94560/png?text=The+Odyssey',NULL,0);

-- 6 auditoriums -----------------------------------------------------------
INSERT INTO MovieHall(hall_id,name,description) VALUES
(1,'Hall One','80 seats'),
(2,'Hall Two','80 seats'),
(3,'Hall Three','80 seats'),
(4,'Hall Four','80 seats'),
(5,'Hall Five','80 seats'),
(6,'Hall Six','80 seats');

INSERT INTO News(title,category,description,publication_date,image) VALUES
('Opening week','Q&A • Exclusive','Fictional announcement',UTC_DATE(),NULL),
('New films','Festival','Fictional update',UTC_DATE(),NULL),
('Seats','Seating','Fictional update',UTC_DATE(),NULL),
('Welcome','Announcement','Fictional update',UTC_DATE(),NULL);
INSERT INTO CompanyInfo(opening_hours,phone,address,email,description) VALUES('Daily 10:00–23:00','+45 00000000','Example Street 1, 6700 Esbjerg','cinema@example.test','Fictional academic cinema');
-- The public contact page reads ContactInfo; CompanyInfo retains its legacy fields.
INSERT INTO ContactInfo(kind,label,value) VALUES
('address','Cinema address','Example Street 1, 6700 Esbjerg'),
('phone','Phone','+45 00000000'),
('email','Email','cinema@example.test');
