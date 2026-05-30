<?php

/**
 * security.php
 * Central security module. Include before any output or session_start().
 *
 * Provides:
 *   security_headers()  — CORS, CSP, and defensive HTTP headers
 *   csrf_token()        — generate/retrieve the session-bound CSRF token
 *   csrf_validate()     — abort with 403 on token mismatch
 *   rate_limit()        — fixed-window counter (APCu → file fallback)
 */

// ── Session hardening ─────────────────────────────────────────
// Must be set before the first session_start() in any calling script.
ini_set('session.use_strict_mode',   '1');
ini_set('session.cookie_httponly',   '1');
ini_set('session.cookie_samesite',  'Lax');
ini_set('session.use_only_cookies',  '1');
ini_set('session.gc_maxlifetime',    '1800');

if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}

// ─────────────────────────────────────────────────────────────

function security_headers(): void
{
    // Skip in CLI mode (when REQUEST_METHOD is not set)
    if (php_sapi_name() === 'cli') {
        return;
    }

    $origin = $_ENV['ALLOWED_ORIGIN'] ?? '';

    // Respond to CORS preflight and exit immediately
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        if ($origin) {
            header("Access-Control-Allow-Origin: {$origin}");
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
            header('Access-Control-Max-Age: 86400');
        }
        http_response_code(204);
        exit;
    }

    if ($origin) {
        header("Access-Control-Allow-Origin: {$origin}");
        header('Access-Control-Allow-Credentials: true');
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

    // unsafe-inline is required for the existing inline scripts/styles in this codebase.
    // Migrate to nonce-based CSP before going to production.
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "script-src 'self' 'unsafe-inline'; " .
        "style-src 'self' 'unsafe-inline'; " .
        "font-src 'self' data:; " .
        "img-src 'self' data: https:; " .
        "connect-src 'self'"
    );

    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    }
}

// ─────────────────────────────────────────────────────────────

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_validate(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $submitted = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
    $stored    = $_SESSION['csrf_token'] ?? '';

    if ($stored === '' || !hash_equals($stored, $submitted)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Invalid security token. Please refresh the page and try again.',
        ]);
        exit;
    }
}

// ─────────────────────────────────────────────────────────────

/**
 * Fixed-window rate limiter.
 *
 * Returns false when $key has exceeded $max hits within $window seconds.
 * Uses APCu when available; falls back to an flock-protected temp file.
 * Fails open on lock contention to avoid inadvertently blocking users.
 */
function rate_limit(string $key, int $max, int $window): bool
{
    $hashed = 'rl_' . hash('sha256', $key);

    if (function_exists('apcu_fetch')) {
        $hits = apcu_fetch($hashed, $found);

        if (!$found) {
            apcu_store($hashed, 1, $window);
            return true;
        }

        if ((int) $hits >= $max) {
            return false;
        }

        apcu_inc($hashed);
        return true;
    }

    // File-based fallback
    $dir = sys_get_temp_dir() . '/lms_rl';

    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }

    $path = $dir . '/' . $hashed . '.json';
    $now  = time();
    $fp   = fopen($path, 'c+');

    if (!$fp || !flock($fp, LOCK_EX)) {
        return true;
    }

    $raw  = stream_get_contents($fp);
    $data = $raw ? json_decode($raw, true) : null;

    if (!$data || $data['expires'] <= $now) {
        $data = ['count' => 0, 'expires' => $now + $window];
    }

    $allow = $data['count'] < $max;

    if ($allow) {
        $data['count']++;
        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, json_encode($data));
    }

    flock($fp, LOCK_UN);
    fclose($fp);

    return $allow;
}
