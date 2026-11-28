<?php

declare(strict_types=1);

$databaseHost = getenv('ROVELIA_DB_HOST') ?: '127.0.0.1';
$databaseName = getenv('ROVELIA_DB_NAME') ?: 'rovelia_db';
$databaseUser = getenv('ROVELIA_DB_USER') ?: 'root';
$configuredPassword = getenv('ROVELIA_DB_PASSWORD');
$databasePassword = $configuredPassword === false ? '0000' : $configuredPassword;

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
    error_log('ROVELIA database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Connexion à la base de données impossible. Vérifiez la configuration MySQL.');
}
