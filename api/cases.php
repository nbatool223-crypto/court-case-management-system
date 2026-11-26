<?php
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/security.php';
applySecurityHeaders();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config.php';

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new Exception('Database connection ($pdo) not found in config.php.');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? 'All');

        $sql = "SELECT * FROM cases WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= " AND (
                case_number LIKE :q1
                OR case_title LIKE :q2
                OR case_type LIKE :q3
                OR bench_registry LIKE :q4
                OR advocate_name LIKE :q5
            )";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        if ($status !== '' && strcasecmp($status, 'All') !== 0) {
            $sql .= " AND status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $cases = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (ob_get_length()) { ob_clean(); }
        echo json_encode([
            'success' => true,
            'cases' => $cases
        ]);
        exit;
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true);
        if (!is_array($input) || empty($input)) {
            $input = $_POST;
        }

        $case_number       = trim($input['case_number'] ?? '');
        $case_title        = trim($input['case_title'] ?? '');
        $case_type         = trim($input['case_type'] ?? 'Constitutional Petition');
        $court_name        = trim($input['court_name'] ?? 'Supreme Court of Pakistan');
        $bench_registry    = trim($input['bench_registry'] ?? 'Principal Seat Islamabad');
        $petitioner_name   = trim($input['petitioner_name'] ?? 'Petitioner');
        $respondent_name   = trim($input['respondent_name'] ?? 'Respondent');
        $advocate_name     = trim($input['advocate_name'] ?? '');
        $status            = trim($input['status'] ?? 'Pending');
        $next_hearing_date = trim($input['next_hearing_date'] ?? '');

        if ($case_number === '' || $case_title === '') {
            if (ob_get_length()) { ob_clean(); }
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Case number and case title are required.'
            ]);
            exit;
        }

        $allowedStatuses = ['Pending', 'Disposed', 'Adjourned', 'Fixed', 'In Progress', 'Disposed / Decided'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'Pending';
        }

        if ($next_hearing_date !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $next_hearing_date);
            if (!$dt || $dt->format('Y-m-d') !== $next_hearing_date) {
                if (ob_get_length()) { ob_clean(); }
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Next hearing date must be in YYYY-MM-DD format.'
                ]);
                exit;
            }
        }

        $checkStmt = $pdo->prepare("SELECT id FROM cases WHERE case_number = :case_number LIMIT 1");
        $checkStmt->execute([':case_number' => $case_number]);
        if ($checkStmt->fetch()) {
            if (ob_get_length()) { ob_clean(); }
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'A case with this case number already exists.'
            ]);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO cases (
                case_number, case_title, case_type, court_name, bench_registry, petitioner_name, respondent_name, advocate_name, status, next_hearing_date
            ) VALUES (
                :case_number, :case_title, :case_type, :court_name, :bench_registry, :petitioner_name, :respondent_name, :advocate_name, :status, :next_hearing_date
            )
        ");

        $stmt->execute([
            ':case_number'       => $case_number,
            ':case_title'        => $case_title,
            ':case_type'         => $case_type !== '' ? $case_type : 'Constitutional Petition',
            ':court_name'        => $court_name !== '' ? $court_name : 'Supreme Court of Pakistan',
            ':bench_registry'    => $bench_registry !== '' ? $bench_registry : 'Principal Seat Islamabad',
            ':petitioner_name'   => $petitioner_name !== '' ? $petitioner_name : 'Petitioner',
            ':respondent_name'   => $respondent_name !== '' ? $respondent_name : 'Respondent',
            ':advocate_name'     => $advocate_name,
            ':status'            => $status,
            ':next_hearing_date' => $next_hearing_date !== '' ? $next_hearing_date : null
        ]);

        if (ob_get_length()) { ob_clean(); }
        echo json_encode([
            'success' => true,
            'id'      => $pdo->lastInsertId(),
            'message' => 'Case added successfully.'
        ]);
        exit;
    }

    // Added safely: DELETE support by ?id=123 without altering existing GET/POST behavior
    if ($method === 'DELETE') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            if (ob_get_length()) { ob_clean(); }
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Valid case id is required.'
            ]);
            exit;
        }

        $delStmt = $pdo->prepare("DELETE FROM cases WHERE id = :id");
        $delStmt->execute([':id' => $id]);

        if (ob_get_length()) { ob_clean(); }
        echo json_encode([
            'success' => true,
            'deleted' => $delStmt->rowCount(),
            'message' => 'Case deleted successfully.'
        ]);
        exit;
    }

    if (ob_get_length()) { ob_clean(); }
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
} catch (PDOException $e) {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Throwable $e) {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

if (ob_get_level() > 0) {
    ob_end_flush();
}