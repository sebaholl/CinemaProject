# Cinema database scripts

## Fresh installation

1. Create a **new, empty** MySQL 8.0.16+ database named `cinema` with `utf8mb4`
   (MariaDB 10.4 with enforced `CHECK` constraints also tested).
   For the exam hand-in, `cinema_full.sql` is the **single complete SQL script**:
   it contains this hand-authored schema and all fictional test data, views and
   triggers. Import it once into the empty database, and **skip steps 2 and 3**.
   It combines the smaller authored files for the required single-file delivery;
   it is not a phpMyAdmin export.
2. Import `cinema.sql` once. It creates the **current full schema**, indexes,
   two views, and booking triggers. All later feature tables are included; do
   **not** run the numbered upgrade scripts on this fresh DB.
3. For a local demo, import the following files **one at a time, in order**:

   | Order | File | Contents |
   | --- | --- | --- |
   | 1 | `seed/01_content.sql` | Demo users, movies, halls, news and contact details |
   | 2 | `seed/02_seats.sql` | 80 seats per hall, with seat categories |
   | 3 | `seed/03_programme.sql` | Three weeks of daily showings |
   | 4 | `seed/04_bookings.sql` | Sample bookings, seats and invoices |

   The seed files contain fictional data, including accounts with a known
   password. **Do not import them into a public database.** For a production
   installation, import only the schema and create real accounts and content.
4. Configure `config/local.php` for your machine. The example film schedule is
   relative to the import day. Change demo admin/customer passwords before any
   public deployment; preferably seed a live database with new accounts instead.

Every SQL file deliberately begins with `USE cinema;`: selecting another database
in phpMyAdmin alone does not override this. When installing to a differently
named database, make copies of the files you intend to import and replace that
line with the actual database name in **each copy**. Keep the committed source
unchanged.

**Never import `cinema_full.sql`, `cinema.sql` or the seed files into an existing installation.**
They are fresh-install scripts with `CREATE TABLE` and fixed demo IDs, not upgrades.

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
