<?php
declare(strict_types=1);

/**
 * Centralized Object-Oriented MySQLi database connection (BIT21503 Ch. 5).
 * Connects to local XAMPP MySQL/MariaDB on 127.0.0.1 using utf8mb4.
 */

$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'explore_more_db';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);

    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    $acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
    if (str_contains($requestUri, '/api/') || str_contains($acceptHeader, 'application/json')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'error' => 'Database connection failed. Please ensure XAMPP MySQL is running and explore_more_db is imported.',
        ]);
        exit;
    }

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Database Unavailable — Explore More</title></head>';
    echo '<body style="font-family:system-ui,sans-serif;background:#F8FAFC;color:#0F172A;display:grid;place-items:center;min-height:100vh;margin:0;padding:1.5rem;">';
    echo '<div style="max-width:540px;background:#fff;border:1px solid #E2E8F0;border-left:4px solid #B91C1C;border-radius:12px;padding:1.75rem;">';
    echo '<h1 style="margin-top:0;color:#0F4C5C;font-size:1.5rem;">Database Connection Unavailable</h1>';
    echo '<p>Explore More could not connect to <code>explore_more_db</code> on <code>127.0.0.1</code>.</p>';
    echo '<p style="margin-bottom:0;color:#475569;">Please start MySQL in XAMPP and import <code>database/explore_more.sql</code> via phpMyAdmin or MySQL CLI.</p>';
    echo '</div></body></html>';
    exit;
}
