USE cinema;

-- Upgrade an existing database to support the front-page hero fields.
-- The base schema already has these columns, so each statement becomes a no-op
-- when importing into a database created from the current cinema.sql.
SET @migration_sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE Movie ADD COLUMN backdrop_image VARCHAR(500) NULL',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'Movie'
      AND COLUMN_NAME = 'backdrop_image'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE Movie ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'Movie'
      AND COLUMN_NAME = 'is_featured'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;
