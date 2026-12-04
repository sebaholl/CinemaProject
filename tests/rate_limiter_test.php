<?php
declare(strict_types=1);

// Test harness for RateLimiter. Unlike seat_rules_test.php this one NEEDS the
// database (MySQL running, sql/13_rate_limit.sql imported), because the limiter
// is SQL. It only touches rows in buckets named 'test_*' and deletes them again.
//
// Run from the project root:   php tests/rate_limiter_test.php
// Exit code is 0 when every case passes, 1 if any case fails.

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/RateLimiter.php';

$pdo     = Database::getInstance()->getConnection();
$limiter = new RateLimiter($pdo);

// Small policy so the test stays short: 3 attempts per 60 seconds.
$policy = ['max' => 3, 'window' => 60];

$cleanup = static function () use ($pdo): void {
    $pdo->exec("DELETE FROM RateLimitHit WHERE bucket LIKE 'test\\_%'");
};
$cleanup();

$passed = 0;
$failed = 0;

function check(string $name, bool $ok): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "  PASS  {$name}\n";
    } else {
        $failed++;
        echo "  FAIL  {$name}\n";
    }
}

// --- Under the limit -------------------------------------------------------
check('fresh subject is allowed', $limiter->secondsUntilAllowed('test_a', 'bob', $policy) === 0);

$limiter->hit('test_a', 'bob');
$limiter->hit('test_a', 'bob');
check('2 of 3 hits is still allowed', $limiter->secondsUntilAllowed('test_a', 'bob', $policy) === 0);

// --- At the limit ----------------------------------------------------------
$limiter->hit('test_a', 'bob');
$wait = $limiter->secondsUntilAllowed('test_a', 'bob', $policy);
check('3 of 3 hits is blocked', $wait > 0);
check('wait time is within the window', $wait >= 1 && $wait <= 60);

// --- Isolation -------------------------------------------------------------
check('other subject is not affected', $limiter->secondsUntilAllowed('test_a', 'alice', $policy) === 0);
check('other bucket is not affected', $limiter->secondsUntilAllowed('test_b', 'bob', $policy) === 0);
check('subject match ignores case and spaces', $limiter->secondsUntilAllowed('test_a', '  BOB ', $policy) > 0);

// --- Window slides ---------------------------------------------------------
// Make the 3 hits look 61 seconds old: they should fall out of the window.
$pdo->exec("UPDATE RateLimitHit SET hit_at = DATE_SUB(NOW(), INTERVAL 61 SECOND) WHERE bucket = 'test_a'");
check('hits older than the window are ignored', $limiter->secondsUntilAllowed('test_a', 'bob', $policy) === 0);

// Two old hits + two fresh hits: only the 2 fresh ones count, so still allowed.
$limiter->hit('test_a', 'bob');
$limiter->hit('test_a', 'bob');
check('only hits inside the window count', $limiter->secondsUntilAllowed('test_a', 'bob', $policy) === 0);

// One hit 50s old + 2 fresh = 3 in window. Block lifts when the 50s-old one
// leaves the window, i.e. in about 10 seconds.
$pdo->exec("UPDATE RateLimitHit SET hit_at = DATE_SUB(NOW(), INTERVAL 50 SECOND)
            WHERE bucket = 'test_a' AND hit_id = (SELECT m FROM (SELECT MAX(hit_id) - 1 AS m FROM RateLimitHit WHERE bucket = 'test_a') t)");
$limiter->hit('test_a', 'bob'); // now 3 inside the window, oldest is ~50s old
$wait = $limiter->secondsUntilAllowed('test_a', 'bob', $policy);
check('wait time follows the oldest blocking hit (~10s)', $wait >= 9 && $wait <= 11);

// --- Clear -----------------------------------------------------------------
$limiter->clear('test_a', 'bob');
check('clear() unblocks the subject', $limiter->secondsUntilAllowed('test_a', 'bob', $policy) === 0);

// --- Privacy ---------------------------------------------------------------
$limiter->hit('test_c', 'secret@example.com');
$stored = (string) $pdo->query("SELECT subject_hash FROM RateLimitHit WHERE bucket = 'test_c'")->fetchColumn();
check('raw email is not stored (64-char hash only)', $stored !== 'secret@example.com' && strlen($stored) === 64);

// --- Purge -----------------------------------------------------------------
$pdo->exec("INSERT INTO RateLimitHit (bucket, subject_hash, hit_at)
            VALUES ('test_old', 'x', DATE_SUB(NOW(), INTERVAL 2 DAY))");
$limiter->purgeOld();
$left = (int) $pdo->query("SELECT COUNT(*) FROM RateLimitHit WHERE bucket = 'test_old'")->fetchColumn();
check('purgeOld() removes rows older than a day', $left === 0);

// --- Wait text -------------------------------------------------------------
check('describeWait: seconds', RateLimiter::describeWait(30) === 'a minute');
check('describeWait: minutes', RateLimiter::describeWait(185) === 'about 4 minutes');

$cleanup();

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
