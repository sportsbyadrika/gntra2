<?php
/*
 * Copy this file to config/config.php and fill in the values.
 * config.php is ignored by Git. Never commit it.
 */
return [
    'db' => [
        'host'     => 'localhost',
        'name'     => 'cpaneluser_evaluation',
        'user'     => 'cpaneluser_evaluser',
        'password' => 'CHANGE_ME',
    ],

    // A long random text (at least 20 characters). It is asked for once, on the
    // /setup page, to create the first admin. Empty it again afterwards.
    'setup_key' => '',

    // Keep true on the live site. Set false only on your own computer.
    'force_https' => true,

    // Leave empty to detect automatically. Example for a subfolder: '/evaluation'
    'base_path' => '',

    // Minutes without activity before a user is signed out.
    'idle_minutes' => 30,

    // Keep false on the live site. true shows error details on screen.
    'debug' => false,
];
