<?php
declare(strict_types=1);

if (!function_exists('clearOutputBuffersSafely')) {
    function clearOutputBuffersSafely(): void
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
    }
}

if (!function_exists('applySecurityHeaders')) {
    function applySecurityHeaders(): void
    {
        if (!headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            header("Content-Security-Policy: default-src 'self' https: data: 'unsafe-inline' 'unsafe-eval';");
        }

        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? '') === '443');

            if (!headers_sent()) {
                session_set_cookie_params([
                    'lifetime' => 3600,
                    'path' => '/',
                    'domain' => '',
                    'secure' => $isHttps,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            @session_start();
        }

        if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
}

if (!function_exists('getCsrfToken')) {
    function getCsrfToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        return (string)($_SESSION['csrf_token'] ?? '');
    }
}

if (!function_exists('verifyCsrfToken')) {
    function verifyCsrfToken(?string $token): bool
    {
        $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
        return is_string($token) && $token !== '' && $sessionToken !== '' && hash_equals($sessionToken, $token);
    }
}

if (!function_exists('isValidUsername')) {
    function isValidUsername(string $username): bool
    {
        return (bool)preg_match('/^[A-Za-z]{4,22}$/', $username);
    }
}

if (!function_exists('isValidGmail')) {
    function isValidGmail(string $email): bool
    {
        return (bool)filter_var($email, FILTER_VALIDATE_EMAIL)
            && str_contains($email, '@')
            && (bool)preg_match('/@gmail\.com$/i', $email);
    }
}

if (!function_exists('isStrongPassword')) {
    function isStrongPassword(string $password): bool
    {
        return (bool)preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[!@#$%^&]).{8,}$/', $password);
    }
}

if (!function_exists('sendJsonError')) {
    function sendJsonError(int $status, string $publicMessage, ?Throwable $e = null): void
    {
        clearOutputBuffersSafely();

        if ($e !== null) {
            error_log('[CourtPortal Error] ' . $e->getMessage());
        }

        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }

        echo json_encode([
            'success' => false,
            'message' => $publicMessage,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('sendJsonSuccess')) {
    function sendJsonSuccess(array $payload = [], int $status = 200): void
    {
        clearOutputBuffersSafely();

        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }

        echo json_encode(array_merge(['success' => true], $payload), JSON_UNESCAPED_UNICODE);
        exit;
    }
}