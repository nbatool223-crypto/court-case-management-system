<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

// Database config (court_case_db)
$DB_HOST = '127.0.0.1';
$DB_NAME = 'court_case_db';
$DB_USER = 'root';
$DB_PASS = '';

// Default Admin Credentials
$ADMIN_USER = 'batool';
$ADMIN_PASS = '51214m';
$ADMIN_NAME = 'Batool Registrar';
$ADMIN_ROLE = 'Registrar Admin';

function json_out(array $payload, int $code = 200): void {
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_pdo(string $host, string $db, string $user, string $pass): PDO {
    $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

function is_logged_in(): bool {
    return !empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function require_auth(): void {
    if (!is_logged_in()) {
        json_out(['ok' => false, 'error' => 'Unauthorized. Please login first.'], 401);
    }
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

$action = (string)($_GET['action'] ?? '');

// Session check
if ($action === 'session') {
    if (is_logged_in()) {
        json_out([
            'ok' => true,
            'logged_in' => true,
            'admin' => $_SESSION['admin_user_data'] ?? [
                'username' => $ADMIN_USER,
                'full_name' => $ADMIN_NAME,
                'role' => $ADMIN_ROLE,
            ],
        ]);
    }
    json_out(['ok' => true, 'logged_in' => false]);
}

// Login
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = read_json_body();
    $username = trim((string)($body['username'] ?? ''));
    $password = (string)($body['password'] ?? '');

    if ($username === '' || $password === '') {
        json_out(['ok' => false, 'error' => 'Username and password are required.']);
    }

    // Check database admin_users table if present, otherwise fallback to configured credentials
    $authenticated = false;
    $adminInfo = [
        'username' => $ADMIN_USER,
        'full_name' => $ADMIN_NAME,
        'role' => $ADMIN_ROLE,
    ];

    try {
        $pdo = get_pdo($DB_HOST, $DB_NAME, $DB_USER, $DB_PASS);
        $stmt = $pdo->prepare('SELECT username, password_hash, full_name, role FROM admin_users WHERE username = :u LIMIT 1');
        $stmt->execute([':u' => $username]);
        $row = $stmt->fetch();
        if ($row) {
            $hash = (string)($row['password_hash'] ?? '');
            if ($hash !== '' && (password_verify($password, $hash) || hash_equals($hash, $password))) {
                $authenticated = true;
                $adminInfo = [
                    'username' => (string)$row['username'],
                    'full_name' => (string)($row['full_name'] ?: $ADMIN_NAME),
                    'role' => (string)($row['role'] ?: $ADMIN_ROLE),
                ];
            }
        }
    } catch (Throwable $e) {
        // Table may not exist yet; use configured credentials below
    }

    if (!$authenticated && hash_equals($ADMIN_USER, $username) && hash_equals($ADMIN_PASS, $password)) {
        $authenticated = true;
    }

    if (!$authenticated) {
        json_out(['ok' => false, 'error' => 'Invalid username or password.']);
    }

    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_user_data'] = $adminInfo;

    json_out(['ok' => true, 'admin' => $adminInfo]);
}

// Logout
if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    json_out(['ok' => true]);
}

// Protected Admin Endpoints
require_auth();

try {
    $pdo = get_pdo($DB_HOST, $DB_NAME, $DB_USER, $DB_PASS);

    if ($action === 'dashboard_stats') {
        $totalCases = (int)$pdo->query('SELECT COUNT(*) FROM cases')->fetchColumn();
        $pendingCases = (int)$pdo->query("SELECT COUNT(*) FROM cases WHERE status = 'Pending'")->fetchColumn();
        $inProgressCases = (int)$pdo->query("SELECT COUNT(*) FROM cases WHERE status = 'In Progress'")->fetchColumn();
        $adjournedCases = (int)$pdo->query("SELECT COUNT(*) FROM cases WHERE status = 'Adjourned'")->fetchColumn();
        $decidedCases = (int)$pdo->query("SELECT COUNT(*) FROM cases WHERE status LIKE '%Disposed%' OR status LIKE '%Decided%'")->fetchColumn();

        $stmtToday = $pdo->prepare('SELECT COUNT(*) FROM hearing_results WHERE hearing_date = :today');
        $stmtToday->execute([':today' => date('Y-m-d')]);
        $todayHearings = (int)$stmtToday->fetchColumn();

        $totalHearings = (int)$pdo->query('SELECT COUNT(*) FROM hearing_results')->fetchColumn();

        json_out([
            'ok' => true,
            'stats' => [
                'total_cases' => $totalCases,
                'pending_cases' => $pendingCases,
                'in_progress_cases' => $inProgressCases,
                'adjourned_cases' => $adjournedCases,
                'decided_cases' => $decidedCases,
                'today_hearings' => $todayHearings,
                'total_hearings' => $totalHearings,
            ],
        ]);
    }

    if ($action === 'list_cases') {
        $q = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? 'ALL'));

        $sql = 'SELECT id, case_number, case_title, case_type, court_name, bench_registry, petitioner_name, respondent_name, advocate_name, next_hearing_date, status FROM cases WHERE 1=1';
        $params = [];

        if ($status !== '' && strtoupper($status) !== 'ALL') {
            $sql .= ' AND status = :status';
            $params[':status'] = $status;
        }

        if ($q !== '') {
            $sql .= ' AND (case_number LIKE :q OR case_title LIKE :q OR court_name LIKE :q OR bench_registry LIKE :q OR petitioner_name LIKE :q OR respondent_name LIKE :q OR advocate_name LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }

        $sql .= ' ORDER BY id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        json_out(['ok' => true, 'cases' => $stmt->fetchAll()]);
    }

    if ($action === 'save_case' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $b = read_json_body();
        $id = (int)($b['id'] ?? 0);
        $caseNumber = trim((string)($b['case_number'] ?? ''));
        $caseTitle = trim((string)($b['case_title'] ?? ''));
        $caseType = trim((string)($b['case_type'] ?? 'Writ Petition'));
        $courtName = trim((string)($b['court_name'] ?? 'Lahore High Court'));
        $benchRegistry = trim((string)($b['bench_registry'] ?? ''));
        $petitionerName = trim((string)($b['petitioner_name'] ?? ''));
        $respondentName = trim((string)($b['respondent_name'] ?? ''));
        $advocateName = trim((string)($b['advocate_name'] ?? ''));
        $status = trim((string)($b['status'] ?? 'Pending'));
        $nextDateRaw = trim((string)($b['next_hearing_date'] ?? ''));
        $nextDate = $nextDateRaw !== '' ? $nextDateRaw : null;

        if ($caseNumber === '' || $caseTitle === '' || $courtName === '' || $benchRegistry === '' || $petitionerName === '' || $respondentName === '') {
            json_out(['ok' => false, 'error' => 'Please fill all required case fields.']);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE cases SET
                    case_number = :case_number,
                    case_title = :case_title,
                    case_type = :case_type,
                    court_name = :court_name,
                    bench_registry = :bench_registry,
                    petitioner_name = :petitioner_name,
                    respondent_name = :respondent_name,
                    advocate_name = :advocate_name,
                    next_hearing_date = :next_hearing_date,
                    status = :status
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $id,
                ':case_number' => $caseNumber,
                ':case_title' => $caseTitle,
                ':case_type' => $caseType,
                ':court_name' => $courtName,
                ':bench_registry' => $benchRegistry,
                ':petitioner_name' => $petitionerName,
                ':respondent_name' => $respondentName,
                ':advocate_name' => $advocateName !== '' ? $advocateName : null,
                ':next_hearing_date' => $nextDate,
                ':status' => $status,
            ]);
            json_out(['ok' => true, 'id' => $id]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO cases (
                    case_number, case_title, case_type, court_name, bench_registry,
                    petitioner_name, respondent_name, advocate_name, next_hearing_date, status
                ) VALUES (
                    :case_number, :case_title, :case_type, :court_name, :bench_registry,
                    :petitioner_name, :respondent_name, :advocate_name, :next_hearing_date, :status
                )'
            );
            $stmt->execute([
                ':case_number' => $caseNumber,
                ':case_title' => $caseTitle,
                ':case_type' => $caseType,
                ':court_name' => $courtName,
                ':bench_registry' => $benchRegistry,
                ':petitioner_name' => $petitionerName,
                ':respondent_name' => $respondentName,
                ':advocate_name' => $advocateName !== '' ? $advocateName : null,
                ':next_hearing_date' => $nextDate,
                ':status' => $status,
            ]);
            json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        }
    }

    if ($action === 'delete_case' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $b = read_json_body();
        $id = (int)($b['id'] ?? 0);
        if ($id <= 0) {
            json_out(['ok' => false, 'error' => 'Invalid case ID.']);
        }
        $stmt = $pdo->prepare('DELETE FROM cases WHERE id = :id');
        $stmt->execute([':id' => $id]);
        json_out(['ok' => true]);
    }

    if ($action === 'list_hearings') {
        $q = trim((string)($_GET['q'] ?? ''));
        $sql = 'SELECT id, case_number, bench_court, hearing_date, order_summary, next_hearing_date, status FROM hearing_results WHERE 1=1';
        $params = [];

        if ($q !== '') {
            $sql .= ' AND (case_number LIKE :q OR bench_court LIKE :q OR order_summary LIKE :q OR status LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }

        $sql .= ' ORDER BY hearing_date DESC, id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        json_out(['ok' => true, 'hearings' => $stmt->fetchAll()]);
    }

    if ($action === 'save_hearing' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $b = read_json_body();
        $id = (int)($b['id'] ?? 0);
        $caseNumber = trim((string)($b['case_number'] ?? ''));
        $benchCourt = trim((string)($b['bench_court'] ?? ''));
        $hearingDate = trim((string)($b['hearing_date'] ?? ''));
        $nextDateRaw = trim((string)($b['next_hearing_date'] ?? ''));
        $nextDate = $nextDateRaw !== '' ? $nextDateRaw : null;
        $status = trim((string)($b['status'] ?? 'Adjourned'));
        $orderSummary = trim((string)($b['order_summary'] ?? ''));

        if ($caseNumber === '' || $benchCourt === '' || $hearingDate === '' || $orderSummary === '') {
            json_out(['ok' => false, 'error' => 'Please fill all required hearing fields.']);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE hearing_results SET
                    case_number = :case_number,
                    bench_court = :bench_court,
                    hearing_date = :hearing_date,
                    order_summary = :order_summary,
                    next_hearing_date = :next_hearing_date,
                    status = :status
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $id,
                ':case_number' => $caseNumber,
                ':bench_court' => $benchCourt,
                ':hearing_date' => $hearingDate,
                ':order_summary' => $orderSummary,
                ':next_hearing_date' => $nextDate,
                ':status' => $status,
            ]);
            $savedId = $id;
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO hearing_results (
                    case_number, bench_court, hearing_date, order_summary, next_hearing_date, status
                ) VALUES (
                    :case_number, :bench_court, :hearing_date, :order_summary, :next_hearing_date, :status
                )'
            );
            $stmt->execute([
                ':case_number' => $caseNumber,
                ':bench_court' => $benchCourt,
                ':hearing_date' => $hearingDate,
                ':order_summary' => $orderSummary,
                ':next_hearing_date' => $nextDate,
                ':status' => $status,
            ]);
            $savedId = (int)$pdo->lastInsertId();
        }

        // Sync case status and next hearing date if matching case exists
        $sync = $pdo->prepare(
            'UPDATE cases SET
                status = :status,
                next_hearing_date = COALESCE(:next_hearing_date, next_hearing_date)
             WHERE case_number = :case_number'
        );
        $sync->execute([
            ':status' => $status,
            ':next_hearing_date' => $nextDate,
            ':case_number' => $caseNumber,
        ]);

        json_out(['ok' => true, 'id' => $savedId]);
    }

    if ($action === 'delete_hearing' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $b = read_json_body();
        $id = (int)($b['id'] ?? 0);
        if ($id <= 0) {
            json_out(['ok' => false, 'error' => 'Invalid hearing ID.']);
        }
        $stmt = $pdo->prepare('DELETE FROM hearing_results WHERE id = :id');
        $stmt->execute([':id' => $id]);
        json_out(['ok' => true]);
    }

    json_out(['ok' => false, 'error' => 'Unknown or unsupported action.'], 400);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => 'Database error: ' . $e->getMessage()], 500);
}