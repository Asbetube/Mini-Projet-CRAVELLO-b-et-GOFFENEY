<?php
declare(strict_types=1);

/*
 * Sélectionnez "local" ou "alwaysdata" dans QUOTE_DB_TARGET.
 * Remplacez les valeurs Alwaysdata par les paramètres de votre compte.
 */
return [
    'target' => getenv('QUOTE_DB_TARGET') ?: 'local',
    'databases' => [
        'local' => [
            'dsn' => getenv('QUOTE_LOCAL_DSN')
                ?: 'mysql:host=127.0.0.1;dbname=dictionnaire_citations;charset=utf8mb4',
            'user' => getenv('QUOTE_LOCAL_USER') ?: 'root',
            'password' => getenv('QUOTE_LOCAL_PASSWORD') ?: '',
        ],
        'alwaysdata' => [
            'dsn' => getenv('QUOTE_AD_DSN')
                ?: 'mysql:host=mysql-youraccount.alwaysdata.net;dbname=youraccount_citations;charset=utf8mb4',
            'user' => getenv('QUOTE_AD_USER') ?: 'youraccount',
            'password' => getenv('QUOTE_AD_PASSWORD') ?: 'change-me',
        ],
    ],
];