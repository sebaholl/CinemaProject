USE cinema;

-- Rate limiting: one row per counted attempt (a failed login, a sign-up try, ...).
-- To check a limit we count the rows of one bucket+subject inside a time window.
--
-- bucket        which rule the hit belongs to, e.g. 'login_ip', 'login_account',
--               'register_ip'. Lets one table serve every rule.
-- subject_hash  SHA-256 of the thing being limited (an IP address, or a login
--               name/email). We store a hash, not the raw value, so this table
--               holds no personal data. Fixed length = CHAR(64).
-- hit_at        when the attempt happened (UTC, same as the rest of the app).
--
-- 3NF: every column depends only on hit_id. It is a log table, so there is
-- nothing to split out. The old rows are deleted by RateLimiter::purgeOld().
CREATE TABLE RateLimitHit (
    hit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bucket VARCHAR(40) NOT NULL,
    subject_hash CHAR(64) NOT NULL,
    hit_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Used by RateLimiter::secondsUntilAllowed(), hit() and
-- clear() on every login and register POST. The composite index
-- (bucket, subject_hash, hit_at) lets MySQL find "the newest N hits of this
-- subject" straight from the index, without scanning the whole table.
CREATE INDEX idx_ratelimit_lookup ON RateLimitHit(bucket, subject_hash, hit_at);

-- Used by RateLimiter::purgeOld(): deletes everything older than a day without
-- a full table scan, so an attacker cannot make the cleanup itself slow.
CREATE INDEX idx_ratelimit_hit_at ON RateLimitHit(hit_at);
