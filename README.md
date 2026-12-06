# CinemaProject

## Database setup and design

For a fresh install and safe upgrades, read [sql/README.md](sql/README.md).
The current ER diagram, relational model, and view/trigger usage are in
[docs/database-model.md](docs/database-model.md). `sql/cinema.sql` is the
hand-written, full fresh-install schema; the optional fictional demo dataset is
split into ordered files under `sql/seed/`. For the exam hand-in,
`sql/cinema_full.sql` combines the schema and test data into one complete script.
The editable [Chen-style ER diagram](DB_Diagrams/Cinema_ER_Final.drawio) shows
the current model in two pages. Earlier image drafts remain in
[DB_Diagrams](DB_Diagrams); see [docs/database-model.md](docs/database-model.md)
for the differences from those drafts and the complete relational model.

The live site is not configured in this repository. A local `localhost` URL
does not provide an externally accessible link; hosting needs its own database,
private `config/local.php`, deployment, and a live email delivery test.
For deployment, copy `config/local.example.php` to the Git-ignored `config/local.php`
on the server and set the URL, database, mail and ticket-secret values there.
Never edit or commit production credentials in `config/config.php`.
