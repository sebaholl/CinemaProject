<?php
declare(strict_types=1);

/** Small fixed-window limiter shared by all sessions through MySQL. */
final class RateLimiter
{
    public function __construct(private PDO $db) {}

    /**
     * Count one request. The unique key and atomic UPSERT prevent concurrent
     * requests from slipping past the same limit. Do not trust proxy headers:
     * REMOTE_ADDR is the IP supplied by the web server.
     */
    public function allow(string $scope, string $identity, int $max, int $seconds): bool
    {
        if (!preg_match('/^[a-z_]{1,24}$/D', $scope)
            || $identity === '' || $max < 1 || $seconds < 1) {
            throw new InvalidArgumentException('Invalid rate limit settings.');
        }

        $bucket = intdiv(time(), $seconds);
        $key = hash('sha256', $identity);
        $stmt = $this->db->prepare(
            'INSERT INTO form_rate_limit (scope, client_hash, window_bucket, attempts)
             VALUES (:scope, :hash, :bucket, 1)
             ON DUPLICATE KEY UPDATE attempts = LEAST(attempts + 1, 65535)'
        );
        $stmt->execute([':scope' => $scope, ':hash' => $key, ':bucket' => $bucket]);

        $stmt = $this->db->prepare(
            'SELECT attempts FROM form_rate_limit
             WHERE scope = :scope AND client_hash = :hash AND window_bucket = :bucket'
        );
        $stmt->execute([':scope' => $scope, ':hash' => $key, ':bucket' => $bucket]);
        $allowed = (int) $stmt->fetchColumn() <= $max;

        // Occasionally remove counters older than a day, scoped to this form.
        if (random_int(1, 100) === 1) {
            $cleanup = $this->db->prepare(
                'DELETE FROM form_rate_limit
                 WHERE scope = :scope AND window_bucket < :oldest'
            );
            $cleanup->execute([
                ':scope' => $scope,
                ':oldest' => intdiv(time() - 86400, $seconds),
            ]);
        }

        return $allowed;
    }

    public static function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    }
}
