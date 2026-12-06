# CinemaProject

## Database setup and design

For a fresh install and safe upgrades, read [sql/README.md](sql/README.md).
The current ER diagram, relational model, and view/trigger usage are in
[docs/database-model.md](docs/database-model.md). `sql/cinema.sql` is the
hand-written, full fresh-install schema; the optional fictional demo dataset is
split into ordered files under `sql/seed/`. For the exam hand-in,
`sql/cinema_full.sql` combines the schema and test data into one complete script.
The original ER and relational diagrams are in [DB_Diagrams](DB_Diagrams);
see [docs/database-model.md](docs/database-model.md) for the current model and
the differences from those earlier drafts.

The live site is not configured in this repository. A local `localhost` URL
does not provide an externally accessible link; hosting needs its own database,
private `config/local.php`, deployment, and a live email delivery test.
For deployment, copy `config/local.example.php` to the Git-ignored `config/local.php`
on the server and set the URL, database, mail and ticket-secret values there.
Never edit or commit production credentials in `config/config.php`.
