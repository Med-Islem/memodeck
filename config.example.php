<?php
// Copy this file to config.php and fill in your real values.
return [
    'db_host' => '127.0.0.1',
    'db_name' => 'memodeck',
    'db_user' => 'root',
    'db_pass' => '',
    'new_cards_per_day' => 10,
    'app_url' => 'http://localhost:8000',   // address of your site: used inside reset emails, no trailing slash

    'mail' => [
        'driver'      => 'log',             // 'log' = write emails to storage/mails/ (development, nothing is sent)
                                            // 'smtp' = really send them
        'from'        => 'no-reply@memodeck.test',
        'from_name'   => 'MemoDeck',

        // Only used when 'driver' is 'smtp':
        'host'        => 'smtp.gmail.com',
        'port'        => 587,
        'encryption'  => 'tls',             // 'tls' = STARTTLS (port 587), 'ssl' = port 465, 'none' = no encryption
        'username'    => '',
        'password'    => '',                // Gmail: an "app password", never your real password
        'verify_peer' => true,
    ],

];