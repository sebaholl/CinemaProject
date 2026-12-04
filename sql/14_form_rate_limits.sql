USE cinema;

-- Import once into an existing installation. No raw IP addresses are stored.
CREATE TABLE IF NOT EXISTS form_rate_limit (
    scope VARCHAR(24) NOT NULL,
    client_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    window_bucket INT UNSIGNED NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (scope, client_hash, window_bucket)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
