<?php
/**
 * env.php
 * Parses a .env file from the project root and populates $_ENV.
 * Call load_env() once (from config.php) before reading any env values.
 */

function load_env(string $path): void {
    if (!file_exists($path)) {
        die('❌ .env file not found at: ' . htmlspecialchars($path));
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        // Skip comments and blank lines
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        // Only process lines that contain an = sign
        if (!str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);

        // Strip surrounding quotes if present
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if ($key !== '') {
            $_ENV[$key] = $value;
            // Also make available via getenv()
            putenv("$key=$value");
        }
    }
}
