<?php
require_once __DIR__ . '/security.php';
applySecurityHeaders();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config.php';

function isValidYmdDate(?string $date): bool {
    if ($date === null || $date === '') {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt && $dt->format('Y-m-d') === $date;
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new Exception('Database connection ($pdo) not found in config.php.');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($method === 'GET') {
        $case_id = isset($_GET['case_id']) ? (int)$_GET['case_id'] : 0;
        $search  = trim($_GET['search'] ?? '');

        $sql = "SELECT h.*, c.case_number, c.case_title
                FROM hearing_history h
                JOIN cases c ON h.case_id = c.id
                WHERE 1=1";
        $params = [];

        if ($case_id > 0) {
            $sql .= " AND h.case_id = :case_id";
            $params[':case_id'] = $case_id;
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= " AND (
                c.case_number LIKE :q1
                OR c.case_title LIKE :q2
                OR h.bench_judges LIKE :q3
                OR h.outcome_status LIKE :q4
                OR h.order_summary LIKE :q5
            )";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        $sql .= " ORDER BY h.hearing_date DESC, h.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode([
            'success'  => true,
            'hearings' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
        exit;
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true);
        if (!is_array($input) || empty($input)) {
            $input = $_POST;
        }

        $case_id         = (int)($input['case_id'] ?? 0);
        $hearing_date    = trim($input['hearing_date'] ?? '');
        $bench_judges    = trim($input['bench_judges'] ?? '');
        $outcome_status  = trim($input['outcome_status'] ?? '');
        $order_summary   = trim($input['order_summary'] ?? '');
        $next_date_raw   = trim($input['next_date'] ?? '');
        $next_date       = $next_date_raw !== '' ? $next_date_raw : null;
        $new_case_status = trim($input['new_case_status'] ?? '');

        if ($case_id <= 0 || $hearing_date === '' || $bench_judges === '' || $outcome_status === '' || $order_summary === '') {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Case ID, hearing date, bench/judges, outcome status, and order summary are required.'
            ]);
            exit;
        }

        if (!isValidYmdDate($hearing_date)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Hearing date must be in YYYY-MM-DD format.'
            ]);
            exit;
        }

        if ($next_date !== null && !isValidYmdDate($next_date)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Next hearing date must be in YYYY-MM-DD format.'
            ]);
            exit;
        }

        $caseStmt = $pdo->prepare("SELECT id FROM cases WHERE id = :case_id LIMIT 1");
        $caseStmt->execute([':case_id' => $case_id]);
        if (!$caseStmt->fetch()) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Referenced case not found.'
            ]);
            exit;
        }

        $allowedStatuses = ['Pending', 'Disposed', 'Adjourned', 'Fixed'];
        if ($new_case_status !== '' && !in_array($new_case_status, $allowedStatuses, true)) {
            $new_case_status = '';
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO hearing_history (case_id, hearing_date, bench_judges, outcome_status, order_summary, next_date)
                               VALUES (:case_id, :hearing_date, :bench_judges, :outcome_status, :order_summary, :next_date)");
        $stmt->execute([
            ':case_id'        => $case_id,
            ':hearing_date'   => $hearing_date,
            ':bench_judges'   => $bench_judges,
            ':outcome_status' => $outcome_status,
            ':order_summary'  => $order_summary,
            ':next_date'      => $next_date
        ]);

        $hearingId = $pdo->lastInsertId();

        if ($new_case_status !== '' || $next_date !== null) {
            $fields = [];
            $params = [':id' => $case_id];

            if ($new_case_status !== '') {
                $fields[] = "status = :status";
                $params[':status'] = $new_case_status;
            }
            if ($next_date !== null) {
                $fields[] = "next_hearing_date = :next_hearing_date";
                $params[':next_hearing_date'] = $next_date;
            }

            if (!empty($fields)) {
                $updateSql = "UPDATE cases SET " . implode(', ', $fields) . " WHERE id = :id";
                $updStmt = $pdo->prepare($updateSql);
                $updStmt->execute($params);
            }
        }

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Hearing result saved successfully.',
            'id'      => $hearingId
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}