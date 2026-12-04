<?php
declare(strict_types=1);

// Simple database-backed rate limiter (sliding window).
//
// Idea: every counted attempt is one row in RateLimitHit. A subject (an IP, or a
// login name) is "blocked" when it already has `max` rows inside the last
// `window` seconds. The block lifts by itself as the old rows age out of the
// window, so there is no "unlock" job and nothing to reset by hand.
//
// A policy is just [max attempts, window in seconds], e.g. self::LOGIN_PER_IP.
final class RateLimiter
{
    // Failed logins from one IP address (covers someone trying many accounts).
    public const LOGIN_PER_IP = ['max' => 20, 'window' => 900];      // 20 / 15 min

    // Failed logins for one account name (covers someone trying many IPs).
    public const LOGIN_PER_ACCOUNT = ['max' => 5, 'window' => 900];  // 5 / 15 min

    // Sign-up attempts from one IP address (stops fake-account floods).
    public const REGISTER_PER_IP = ['max' => 10, 'window' => 3600];  // 10 / hour

    // Rows older than this are useless (longest window above is 1 hour).
    private const KEEP_SECONDS = 86400;

    public function __construct(private PDO $db) {}

    /**
     * How long must this subject wait before it may try again?
     * Returns 0 when it is allowed to go ahead.
     *
     * @param array{max:int, window:int} $policy
     */
    public function secondsUntilAllowed(string $bucket, string $subject, array $policy): int
    {
        // Look at the `max`-th newest hit inside the window. If it exists, the
        // subject has used up its attempts, and it is free again the moment
        // that hit slides out of the window. If it does not exist, they are
        // still under the limit.
        $stmt = $this->db->prepare(
            'SELECT TIMESTAMPDIFF(SECOND, hit_at, NOW()) AS age
             FROM RateLimitHit
             WHERE bucket = :bucket
               AND subject_hash = :subject
               AND hit_at > DATE_SUB(NOW(), INTERVAL :window SECOND)
             ORDER BY hit_at DESC
             LIMIT 1 OFFSET :skip'
        );
        $stmt->bindValue(':bucket', $bucket);
        $stmt->bindValue(':subject', $this->hashSubject($subject));
        $stmt->bindValue(':window', $policy['window'], PDO::PARAM_INT);
        $stmt->bindValue(':skip', $policy['max'] - 1, PDO::PARAM_INT);
        $stmt->execute();

        $age = $stmt->fetchColumn();

        if ($age === false) {
            return 0;
        }

        return max(1, $policy['window'] - (int) $age);
    }

    /** Count one attempt for this subject. */
    public function hit(string $bucket, string $subject): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO RateLimitHit (bucket, subject_hash)
             VALUES (:bucket, :subject)'
        );
        $stmt->execute([
            ':bucket' => $bucket,
            ':subject' => $this->hashSubject($subject),
        ]);

        // Housekeeping on roughly 1 in 50 writes, so the table cannot grow forever.
        if (random_int(1, 50) === 1) {
            $this->purgeOld();
        }
    }

    /** Forget this subject's attempts (used after a successful login). */
    public function clear(string $bucket, string $subject): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM RateLimitHit
             WHERE bucket = :bucket AND subject_hash = :subject'
        );
        $stmt->execute([
            ':bucket' => $bucket,
            ':subject' => $this->hashSubject($subject),
        ]);
    }

    /** Delete rows too old to matter for any policy. */
    public function purgeOld(): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM RateLimitHit
             WHERE hit_at < DATE_SUB(NOW(), INTERVAL :keep SECOND)'
        );
        $stmt->bindValue(':keep', self::KEEP_SECONDS, PDO::PARAM_INT);
        $stmt->execute();
    }

    /** Friendly text for the "please wait" message, e.g. "about 3 minutes". */
    public static function describeWait(int $seconds): string
    {
        if ($seconds < 60) {
            return 'a minute';
        }

        $minutes = (int) ceil($seconds / 60);

        return $minutes === 1 ? 'about a minute' : "about {$minutes} minutes";
    }

    // Store a hash, not the raw IP/email. Lower-casing makes "Bob@x.com" and
    // "bob@x.com" count as the same account (MySQL treats them as equal too).
    private function hashSubject(string $subject): string
    {
        return hash('sha256', mb_strtolower(trim($subject)));
    }
}
