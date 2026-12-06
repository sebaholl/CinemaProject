<?php
// Shared development defaults. Do not put credentials or live-domain settings here.
// Each machine/server uses an ignored config/local.php for its own URLs, database,
// mail transport and ticket secret; see config/local.example.php.
//
// Single source of truth: the $config array returned at the bottom.
//   - The Database class (src/Database.php) reads $config['db'] to open the PDO
//     connection. It does `require config/config.php`, so this file MUST return
//     the array.
//   - The templates/helpers use the BASE_URL and SITE_NAME constants, so we also
//     expose those as define()s built from the same array.

$config = [
    // Development fallback; override in config/local.php on each machine.
    // Use '' when the site is at the domain root.
    'base_url' => '/CinemaProject',
    'site_name' => 'Lumen Cinema',

    // Scheme + host only, no trailing slash. Emails are read outside the browser,
    // so links and images in them need the full address, not just the path.
    // base_url is the path part; together they make an absolute URL.
    'site_url' => 'http://localhost',

    // Public contact form destination. If empty, use the first email entry
    // managed under Admin -> Contact info.
    'contact' => ['owner_email' => ''],

    // Local default: save mail in storage/mail/ (see mailbox.php).
    // Configure a real sender and driver in local.php for live delivery.
    'mail' => [
        'driver'     => 'file',
        'from_email' => 'noreply@example.test',
        'from_name'  => 'Lumen Cinema',
        'spool_dir'  => __DIR__ . '/../storage/mail',
        'api' => [
            'endpoint' => '',
            'token'    => '',
            'timeout'  => 20,
        ],
        'smtp' => [
            'host'        => '',
            'port'        => 2525,
            'username'    => '',
            'password'    => '',
            'encryption'  => 'tls',
            'timeout'     => 20,
            'client_name' => 'localhost',
            'verify_peer' => true,
        ],
    ],

    // Development placeholder only. Set a random private value in local.php
    // before putting the site online.
    'ticket_secret' => 'change-me-on-the-live-server',

    // Local XAMPP defaults. The live host/name/user/password belong in local.php.
    'db' => [
        'host' => '127.0.0.1', // 127.0.0.1 forces TCP; avoids XAMPP socket issues
        'port' => 3306,
        'name' => 'cinema',
        'user' => 'root',
        'password' => '',
    ],
];

// --- Local overrides -------------------------------------------------------
// config/local.php holds anything that must NOT be committed (API tokens, the
// database password on a real server) or that differs per machine (base_url,
// site_url). It is listed in .gitignore, so each of us keeps our own copy and
// nothing secret ends up on GitHub.
//
// It returns an array with the same shape as $config, and only the keys it
// actually sets are replaced - array_replace_recursive merges nested arrays, so
// local.php can set just mail.api.token without repeating the rest of the block.
//
// The merge happens here, before the constants below, so local.php can override
// base_url and site_url as well.
$localConfig = __DIR__ . '/local.php';
if (is_file($localConfig)) {
    $local = require $localConfig;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

// Expose site settings to the templates as constants. Guarded with defined() so
// this file can be required more than once (bootstrap + Database) without the
// "constant already defined" warning.
if (!defined('BASE_URL')) {
    define('BASE_URL', $config['base_url']);
}
if (!defined('SITE_NAME')) {
    define('SITE_NAME', $config['site_name']);
}
if (!defined('SITE_URL')) {
    define('SITE_URL', $config['site_url']);
}

return $config;
