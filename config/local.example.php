<?php
// Copy to config/local.php and change only the values relevant to this machine.
// local.php is ignored by Git. Never commit real passwords, tokens or secrets.
// The array is merged over the shared development defaults in config/config.php.

return [
    // XAMPP example: '/DWP/CinemaProject'. Domain root on simply.com: ''.
    // 'base_url' => '/DWP/CinemaProject',
    // 'site_url' => 'https://lumen-cinema.dk',

    // Required on the live server; keep the credentials provided by the host
    // out of Git. The local XAMPP defaults need no override if they work.
    // 'db' => [
    //     'host' => 'your-db-host',
    //     'port' => 3306,
    //     'name' => 'your-db-name',
    //     'user' => 'your-db-user',
    //     'password' => 'your-private-db-password',
    // ],

    // Generate a different, random value for each live installation.
    // 'ticket_secret' => 'replace-with-a-long-random-secret',

    // Optional: send contact form messages to a specific owner address.
    // Otherwise the first email in Admin -> Contact info is used.
    // 'contact' => ['owner_email' => 'owner@example.com'],

    // Choose a real delivery method for the live site. For local tests, the
    // shared defaults can be overridden with your own Mailtrap inbox.
    // 'mail' => [
    //     'driver' => 'api',
    //     'from_email' => 'noreply@your-verified-domain.example',
    //     'api' => [
    //         'endpoint' => 'https://send.api.mailtrap.io/api/send',
    //         'token' => 'your-private-api-token',
    //     ],
    // ],
];
