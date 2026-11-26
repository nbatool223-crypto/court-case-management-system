<?php
declare(strict_types=1);

ob_start();
ini_set('display_errors', '1');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

function strLenSafe(string $str): int
{
    return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
}

function strLowerSafe(string $str): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($str, 'UTF-8') : strtolower($str);
}

if (!function_exists('sendJsonError')) {
    function sendJsonError(int $statusCode, string $message): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function sendJsonSuccess(array $payload, int $statusCode = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['success' => true], $payload), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $securityFile = __DIR__ . '/security.php';
    if (is_file($securityFile)) {
        require_once $securityFile;
        if (function_exists('applySecurityHeaders')) {
            @applySecurityHeaders();
        }
    }

    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }

    $configLoaded = false;
    foreach ([__DIR__ . '/../config.php', __DIR__ . '/../../config.php'] as $configPath) {
        if (is_file($configPath)) {
            require_once $configPath;
            $configLoaded = true;
            break;
        }
    }

    if (!$configLoaded) {
        sendJsonError(500, 'config.php not found.');
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        sendJsonError(405, 'Method not allowed. Use POST.');
    }

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput ?: '', true);
    if (!is_array($data)) {
        sendJsonError(400, 'Invalid JSON request.');
    }

    $message = trim((string)($data['message'] ?? ''));
    if ($message === '') {
        sendJsonError(400, 'Please enter a question.');
    }
    if (strLenSafe($message) > 500) {
        sendJsonError(400, 'Question is too long (maximum 500 characters).');
    }

    $maxTokens = 1000;
    $sessionKey = session_id();
    if ($sessionKey === '') {
        $sessionKey = 'sess_' . hash(
            'sha256',
            ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? 'browser')
        );
    }
    $sessionKey = substr($sessionKey, 0, 128);
    $userId = isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $tokensUsed = 0;

    $db = null;
    if (isset($pdo) && $pdo instanceof PDO) {
        $db = $pdo;
    } elseif (isset($conn) && $conn instanceof mysqli) {
        $db = $conn;
    }

    if ($db === null) {
        sendJsonError(500, 'Database connection ($pdo or $conn) not found in config.php.');
    }

    if ($db instanceof PDO) {
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $db->prepare('SELECT tokens_used, max_tokens FROM ChatbotTokens WHERE session_key = :sk LIMIT 1');
        $stmt->execute([':sk' => $sessionKey]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $ins = $db->prepare(
                'INSERT INTO ChatbotTokens (session_key, user_id, tokens_used, max_tokens) VALUES (:sk, :uid, 0, :mx)'
            );
            $ins->execute([
                ':sk' => $sessionKey,
                ':uid' => $userId,
                ':mx' => $maxTokens,
            ]);
            $tokensUsed = 0;
        } else {
            $tokensUsed = max(0, (int)$row['tokens_used']);
            $maxTokens = isset($row['max_tokens']) && (int)$row['max_tokens'] > 0 ? (int)$row['max_tokens'] : 1000;
        }
    } elseif ($db instanceof mysqli) {
        if ($db->connect_errno) {
            sendJsonError(500, 'MySQL connection error: ' . $db->connect_error);
        }

        $stmt = $db->prepare('SELECT tokens_used, max_tokens FROM ChatbotTokens WHERE session_key = ? LIMIT 1');
        if (!$stmt) {
            sendJsonError(500, 'Failed to prepare token lookup query: ' . $db->error);
        }
        $stmt->bind_param('s', $sessionKey);
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            sendJsonError(500, 'Token lookup failed: ' . $err);
        }
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            $ins = $db->prepare(
                'INSERT INTO ChatbotTokens (session_key, user_id, tokens_used, max_tokens) VALUES (?, ?, 0, ?)'
            );
            if (!$ins) {
                sendJsonError(500, 'Failed to prepare token insert query: ' . $db->error);
            }
            $ins->bind_param('sii', $sessionKey, $userId, $maxTokens);
            if (!$ins->execute()) {
                $err = $ins->error;
                $ins->close();
                sendJsonError(500, 'Token insert failed: ' . $err);
            }
            $ins->close();
            $tokensUsed = 0;
        } else {
            $tokensUsed = max(0, (int)$row['tokens_used']);
            $maxTokens = isset($row['max_tokens']) && (int)$row['max_tokens'] > 0 ? (int)$row['max_tokens'] : 1000;
        }
    }

    if ($tokensUsed >= $maxTokens) {
        sendJsonSuccess([
            'blocked' => true,
            'reply' => 'Your tokens have run short. Please recharge or contact admin / try again later.',
            'tokens_used' => $tokensUsed,
            'max_tokens' => $maxTokens,
        ]);
    }

    $q = strLowerSafe($message);

    $websiteKeywords = [
        'case', 'cases', 'cause list', 'hearing', 'hearings', 'psid', 'challan',
        'fee', 'voucher', 'judge', 'judges', 'drawer', 'portal', 'court',
        'about', 'library', 'museum', 'research', 'press', 'media', 'contact',
        'helpline', '1818', 'app', 'mobile', 'qr', 'login', 'register', 'auth',
        'accessibility', 'service', 'services', 'timing', 'status', 'registry',
        'registries', 'bench', 'islamabad', 'lahore', 'karachi', 'peshawar',
        'quetta', 'pfc', 'advocate', 'section', 'sections', 'notice', 'notices',
        'judgment', 'judgement', 'urdu'
    ];

    $isWebsiteTopic = false;
    foreach ($websiteKeywords as $keyword) {
        if (str_contains($q, $keyword)) {
            $isWebsiteTopic = true;
            break;
        }
    }

    if (!$isWebsiteTopic) {
        $reply = 'I can only help with information about this website.';
    } elseif (str_contains($q, 'psid') || str_contains($q, 'challan') || str_contains($q, 'fee') || str_contains($q, 'voucher')) {
        $reply = 'You can generate a 17-digit PSID fee voucher on this portal, review or print the challan summary, and pay via 1Link, Mobile/Internet Banking, or an NBP Supreme Court Branch.';
    } elseif (str_contains($q, 'case') || str_contains($q, 'cause list') || str_contains($q, 'hearing') || str_contains($q, 'judgment') || str_contains($q, 'judgement') || str_contains($q, 'notice')) {
        $reply = 'You can search cases by case number, title, advocate, bench, or status, and check cause lists, hearing schedules, judgments, and notices directly through the portal sections.';
    } elseif (str_contains($q, 'registry') || str_contains($q, 'registries') || str_contains($q, 'bench') || str_contains($q, 'islamabad') || str_contains($q, 'lahore') || str_contains($q, 'karachi') || str_contains($q, 'peshawar') || str_contains($q, 'quetta')) {
        $reply = 'The portal covers the Principal Seat in Islamabad along with branch registries in Lahore, Karachi, Peshawar, and Quetta, allowing you to switch bench/registry context and explore portal sections.';
    } elseif (str_contains($q, '1818') || str_contains($q, 'helpline') || str_contains($q, 'contact') || str_contains($q, 'drawer') || str_contains($q, 'section') || str_contains($q, 'judge') || str_contains($q, 'about') || str_contains($q, 'library')) {
        $reply = 'The Public Helpline is 1818 (alongside top-bar support/hotline links). You can open the portal navigation drawer or sections to view About, Judges, Case Management, Library, and Contact information.';
    } elseif (str_contains($q, 'app') || str_contains($q, 'mobile') || str_contains($q, 'qr') || str_contains($q, 'pfc') || str_contains($q, 'advocate')) {
        $reply = 'You can access PFC and Advocate Portal links from the header, check mobile app / QR options, and use accessibility controls in the bottom corner.';
    } else {
        $reply = 'This Court Portal provides case and cause list search, hearing updates, 17-digit PSID fee vouchers, bench/registry selection, portal sections, and accessibility controls.';
    }

    $usedNow = max(12, (int)ceil((strLenSafe($message) + strLenSafe($reply)) / 4));
    $newTotal = min($maxTokens, $tokensUsed + $usedNow);

    if ($db instanceof PDO) {
        $upd = $db->prepare(
            'UPDATE ChatbotTokens SET tokens_used = :used, user_id = COALESCE(:uid, user_id) WHERE session_key = :sk'
        );
        $upd->execute([
            ':used' => $newTotal,
            ':uid' => $userId,
            ':sk' => $sessionKey,
        ]);
    } elseif ($db instanceof mysqli) {
        $upd = $db->prepare(
            'UPDATE ChatbotTokens SET tokens_used = ?, user_id = COALESCE(?, user_id) WHERE session_key = ?'
        );
        if (!$upd) {
            sendJsonError(500, 'Failed to prepare token update query: ' . $db->error);
        }
        $upd->bind_param('iis', $newTotal, $userId, $sessionKey);
        if (!$upd->execute()) {
            $err = $upd->error;
            $upd->close();
            sendJsonError(500, 'Token update failed: ' . $err);
        }
        $upd->close();
    }

    $limitMessage = $newTotal >= $maxTokens
        ? "\n\nYour tokens have run short. Please recharge or contact admin / try again later."
        : '';

    sendJsonSuccess([
        'blocked' => $newTotal >= $maxTokens,
        'reply' => $reply . $limitMessage,
        'tokens_used' => $newTotal,
        'max_tokens' => $maxTokens,
    ]);
} catch (Throwable $e) {
    sendJsonError(500, 'Chatbot server error: ' . $e->getMessage());
}