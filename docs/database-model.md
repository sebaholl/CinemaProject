# Cinema database model

This describes the **current fresh-install schema** in `sql/cinema.sql`.
Older local databases must be upgraded separately; see [`sql/README.md`](../sql/README.md).
The [ER-Movie](../DB_Diagrams/ER-Movie.drawio.png) image is an earlier,
conceptual draft; it omits later features and should not be presented as a
complete diagram of the final schema. The updated
[RDMCinema](../DB_Diagrams/RDMCinema.png) image is a **logical 3NF target**
that includes the current entities. It intentionally omits redundant and
calculated physical columns. The tables below describe the actual SQL schema;
do not use the logical image as an exact inventory of its columns.

## Entity relationships

```mermaid
erDiagram
    Customer ||--o{ Booking : makes
    Movie ||--o{ Screening : scheduled
    MovieHall ||--o{ Screening : hosts
    MovieHall ||--o{ Seat : contains
    Screening ||--o{ Booking : booked
    Screening ||--o| front_page_showing : featured
    Booking ||--o{ BookingSeat : allocates
    Seat ||--o{ BookingSeat : reserved
    Booking ||--o| Invoice : billed
    Invoice ||--o{ InvoiceLine : items
    Booking ||--o{ booking_log : changes
    AdminUser |o--o{ News : authors
```

`CompanyInfo`, `OpeningHours`, `SpecialHours`, `ContactInfo`, `contact_message`,
and `form_rate_limit` are independent tables. `OpeningHours.weekday` is
the key (1 = Monday); `SpecialHours.special_date` is unique. A manual invoice
has `Invoice.booking_id = NULL` and stores its customer details and line items
directly. A booking invoice references exactly one booking, enforced by
`uq_invoice_booking` (MySQL permits multiple NULLs in a unique key).

## Relational model

| Relation | Primary key | Foreign keys and important constraints |
| --- | --- | --- |
| Customer | customer_id | Unique email; password hash, never plaintext |
| AdminUser | admin_id | Unique login; password hash |
| Movie | movie_id | Metadata, age rating, optional poster/backdrop, featured flag |
| News | news_id | admin_id → AdminUser, nullable on deletion |
| MovieHall | hall_id | Unique name |
| Seat | seat_id | hall_id → MovieHall; unique (hall_id, row_label, seat_number) |
| Screening | screening_id | movie_id → Movie; hall_id → MovieHall; unique (hall_id, screening_date, screening_time) |
| front_page_showing | screening_id | screening_id → Screening, cascade delete |
| Booking | booking_id | customer_id → Customer; screening_id → Screening; status confirmed/cancelled |
| BookingSeat | (booking_id, seat_id) | (booking_id, screening_id) → Booking; seat_id → Seat; unique (screening_id, seat_id) |
| booking_log | log_id | booking_id → Booking; stores status change and UTC timestamp |
| Invoice | invoice_id | booking_id → Booking, nullable and unique; totals as DECIMAL |
| InvoiceLine | invoice_line_id | invoice_id → Invoice; quantity and DECIMAL prices |
| CompanyInfo | company_info_id | Description; legacy address/contact fields |
| OpeningHours | weekday | Seven regular weekday rows; closed or valid open/close times |
| SpecialHours | special_hours_id | Unique special_date; closed or valid open/close times |
| ContactInfo | contact_info_id | kind address/phone/email, label and value |
| contact_message | contact_message_id | Valid delivery status; UTC submission time |
| form_rate_limit | (scope, client_hash, window_bucket) | Atomic count for one action and fixed time window; stores a hash, not the raw IP |

`BookingSeat.screening_id` repeats the booking's screening ID intentionally.
The composite foreign key ensures it matches its Booking; the unique pair
`(screening_id, seat_id)` then prevents two active allocations for one showing.
The cancellation trigger deletes those allocations, making the seats available
again, and writes `booking_log`. Invoice totals remain as historical records.
The logical RDM image omits this duplicate screening ID, the derived
`front_page_showing.showing_date`, calculated invoice amounts, and legacy
contact fields in `CompanyInfo`. Keep the actual SQL constraints in place;
changing the physical schema to the logical design requires coordinated
application and double-booking protection changes.

## Database objects used by the PHP application

| Object | Purpose and consuming code |
| --- | --- |
| `v_screenings_with_seats_left` | Available capacity in `ShowingRepository` |
| `v_booking_overview` | Booking/profile/admin/receipt reads in `BookingRepository`, `AdminBookingRepository`, `ProfileRepository`, `InvoiceRepository` |
| `trg_bookingseat_before_insert` | Rejects a past showing, a cancelled booking, or a seat in another hall; used on checkout insert |
| `trg_booking_after_update` | Releases seats and logs a cancellation; used by customer/admin cancel flows |
| `trg_bookingseat_before_update` | Prevents changing allocated seats in place |
| `trg_booking_before_update` | Prevents changing ownership/showing or reactivating a cancellation |
| `uq_screening_seat` | Atomically prevents duplicate seats at checkout |
| `idx_screening_date_time` | Time-based showtime browsing |
| `idx_booking_customer` | Customer booking lookup |
| `idx_news_publication` | Latest/public news ordering |

The two views are read models, not extra copies of data. Repositories handle
SQL and prepared statements; controllers prepare page data; templates escape
visitor and database text when outputting HTML.
