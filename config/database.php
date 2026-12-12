<?php

declare(strict_types=1);

$databaseHost = getenv('ROVELIA_DB_HOST');
$databaseName = getenv('ROVELIA_DB_NAME');
$databaseUser = getenv('ROVELIA_DB_USER');
$databasePassword = getenv('ROVELIA_DB_PASSWORD');

if (
    !$databaseHost ||
    !$databaseName ||
    !$databaseUser ||
    $databasePassword === false
) {
    http_response_code(500);
    exit('Database configuration is missing.');
}

try {
    $pdo = new PDO(
        "mysql:host={$databaseHost};dbname={$databaseName};charset=utf8mb4",
        $databaseUser,
        $databasePassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('ROVELIA database connection failed.');
    http_response_code(500);
    exit('Connexion à la base de données impossible.');
}
