# Cinema database scripts

## Fresh installation

1. Create a **new, empty** MySQL 8.0.16+ database named `cinema` with `utf8mb4`
   (MariaDB 10.4 with enforced `CHECK` constraints also tested).
2. Import `cinema.sql` once. It contains the **current full schema**, indexes,
   two views, booking triggers, and fictional demo records in that order. All
   later feature tables are included; do **not** run `06`–`13` on this fresh DB.
3. Configure `config/local.php` for your machine. The example film schedule is
   relative to the import day. Change demo admin/customer passwords before any
   public deployment; preferably seed a live database with new accounts instead.

The file deliberately begins with `USE cinema;`: selecting another database in
phpMyAdmin alone does not override this. When installing to a differently named
hosting database, make a **copy** of the SQL file and replace that line with the
actual database name before importing. Keep the committed source unchanged.

**Never import `cinema.sql` into a database with existing bookings.** It is a
fresh-install script with `CREATE TABLE` and seeded IDs; it is not an upgrade.

## Existing installations

Back up the database first. Apply only the numbered scripts for features your
installation lacks, in order. These scripts document the evolution of the
project; some `ALTER TABLE` statements are one-time operations and will fail if
the column already exists. Inspect the schema before each import. In particular,
the latest `cinema.sql` already contains columns introduced by `07`, `08`, `09`
and `12`, while an older local database may not.

| Script | Existing database change | Check before importing |
| --- | --- | --- |
| `06_admin_company.sql` | OpeningHours, SpecialHours, ContactInfo; copies legacy contact details | Tables absent |
| `07_movie_admin.sql` | Movie age rating and release date | Columns absent |
| `08_showings_admin.sql` | Screening price and front page selections | Column/table absent; apply each missing statement separately if partly upgraded |
| `09_news_admin.sql` | News author and publication index | Column/index/FK absent |
| `10_admin_booking_log.sql` | Cancellation log and replacement cancel trigger | Table/trigger not already upgraded |
| `11_manual_invoices.sql` | Optional booking ID and manual invoice lines | Invoice columns/InvoiceLine absent |
| `12_movie_hero.sql` | Optional hero image and featured flag | Safe no-op if both columns exist |
| `13_contact_messages.sql` | Contact form message backup table | Safe no-op if table exists |
| `14_form_rate_limits.sql` | Shared counters for contact, login, registration and checkout | Safe no-op if table exists |

`patches/` contains dated, targeted changes for installations created earlier
in the course. Read each header before using it. The demo-date patches alter
showings; do not run them against genuine bookings without reviewing their dates.

For a quick schema check in phpMyAdmin:

```sql
SHOW TABLES;
SHOW COLUMNS FROM Movie;
SHOW COLUMNS FROM Screening;
SHOW COLUMNS FROM Invoice;
SHOW TRIGGERS;
```

The schema and the repository/view/trigger relationships are documented in
[`docs/database-model.md`](../docs/database-model.md).
