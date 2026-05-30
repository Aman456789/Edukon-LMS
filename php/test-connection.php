<?php

/**
 * test-connection.php
 * Quick sanity check for the database connection.
 * Accessible in development only — returns 404 in production.
 */

require_once __DIR__ . '/config.php';

if (($_ENV['APP_ENV'] ?? 'production') !== 'development') {
    http_response_code(404);
    exit;
}

$db_name = mysqli_get_host_info($conn);
$server  = mysqli_get_server_info($conn);

echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
echo '<title>Edukon — Connection Test</title>';
echo '<style>body{font-family:monospace;padding:40px;background:#0f3460;color:#fff;}';
echo '.card{background:#16213e;border-radius:12px;padding:30px;max-width:500px;margin:auto;}';
echo 'h2{color:#f5a623;}p{margin:8px 0;}.ok{color:#4cff91;}.info{color:#a0c4ff;}</style>';
echo '</head><body><div class="card">';
echo '<h2>🔌 Edukon DB Connection Test</h2>';
echo '<p class="ok">✅ Database connection successful!</p>';
echo '<p class="info">Host info  : ' . htmlspecialchars($db_name) . '</p>';
echo '<p class="info">MySQL ver  : ' . htmlspecialchars($server) . '</p>';
echo '<p class="info">Database   : ' . htmlspecialchars($_ENV['DB_NAME'] ?? 'N/A') . '</p>';
echo '<p style="margin-top:20px;font-size:0.85em;color:#888;">⚠️ This endpoint is disabled in production (APP_ENV=production).</p>';
echo '</div></body></html>';
