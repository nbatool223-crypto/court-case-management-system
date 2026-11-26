<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$host = '127.0.0.1';
$db   = 'court_case_db';
$user = 'root';
$pass = ''; // Agar XAMPP MySQL password set hai to yahan likhein

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database connection failed: ' . $mysqli->connect_error]);
    exit;
}
$mysqli->set_charset('utf8mb4');

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

function require_admin() {
    if (empty($_SESSION['admin_logged_in'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Unauthorized. Please login first.']);
        exit;
    }
}

// 1) LOGIN
if ($action === 'login') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $username = trim($input['username'] ?? '');
    $password = (string)($input['password'] ?? '');

    if ($username === '' || $password === '') {
        echo json_encode(['ok' => false, 'error' => 'Username aur password dono zaroori hain.']);
        exit;
    }

    $stmt = $mysqli->prepare("SELECT id, username, password_hash, full_name, role FROM admin_users WHERE username = ? LIMIT 1");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $res = $stmt->get_result();
    $admin = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        echo json_encode(['ok' => false, 'error' => 'Galat username ya password.']);
        exit;
    }

    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_name'] = $admin['full_name'];
    $_SESSION['admin_role'] =$admin['role'];

    echo json_encode([
        'ok' => true,
        'admin' => [
            'username' => $admin['username'],
            'full_name' => $admin['full_name'],
            'role' => $admin['role']
        ]
    ]);
    exit;
}

// 2) LOGOUT
if ($action === 'logout') {
    session_unset();
    session_destroy();
    echo json_encode(['ok' => true]);
    exit;
}

// 3) SESSION CHECK
if ($action === 'session') {
    if (!empty($_SESSION['admin_logged_in'])) {
        echo json_encode([
            'ok' => true,
            'logged_in' => true,
            'admin' => [
                'username' => $_SESSION['admin_username'] ?? 'admin',
                'full_name' => $_SESSION['admin_name'] ?? 'Admin',
                'role' => $_SESSION['admin_role'] ?? 'Registrar Admin'
            ]
        ]);
    } else {
        echo json_encode(['ok' => true, 'logged_in' => false]);
    }
    exit;
}

require_admin();

// 4) DASHBOARD STATS
if ($action === 'dashboard_stats') {$stats = [
        'total_cases' => 0,
        'pending_cases' => 0,
        'in_progress_cases' => 0,
        'adjourned_cases' => 0,
        'decided_cases' => 0,
        'today_hearings' => 0,
        'total_hearings' => 0
    ];

    $r1 =$mysqli->query("SELECT
        COUNT(*) AS total_c,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending_c,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) AS progress_c,
        SUM(CASE WHEN status = 'Adjourned' THEN 1 ELSE 0 END) AS adjourned_c,
        SUM(CASE WHEN status = 'Disposed / Decided' THEN 1 ELSE 0 END) AS decided_c,
        SUM(CASE WHEN next_hearing_date = CURDATE() THEN 1 ELSE 0 END) AS today_c
        FROM cases");
    if ($r1 && $row =$r1->fetch_assoc()) {
        $stats['total_cases'] = (int)($row['total_c'] ?? 0);
        $stats['pending_cases'] = (int)($row['pending_c'] ?? 0);
        $stats['in_progress_cases'] = (int)($row['progress_c'] ?? 0);
        $stats['adjourned_cases'] = (int)($row['adjourned_c'] ?? 0);
        $stats['decided_cases'] = (int)($row['decided_c'] ?? 0);
        $stats['today_hearings'] = (int)($row['today_c'] ?? 0);
    }

    $r2 =$mysqli->query("SELECT COUNT(*) AS total_h FROM hearing_results");
    if ($r2 && $row2 =$r2->fetch_assoc()) {
        $stats['total_hearings'] = (int)($row2['total_h'] ?? 0);
    }

    echo json_encode(['ok' => true, 'stats' => $stats]);
    exit;
}

// 5) LIST CASES
if ($action === 'list_cases') {
    $q = trim($_GET['q'] ?? '');
    $status = trim($_GET['status'] ?? '');

    $sql = "SELECT id, case_number, case_title, case_type, court_name, bench_registry,
                   petitioner_name, respondent_name, advocate_name, status, next_hearing_date, created_at
            FROM cases WHERE 1=1";
    $types = '';$params = [];

    if ($status !== '' && $status !== 'ALL') {$sql .= " AND status = ?";
        $types .= 's';
        $params[] =$status;
    }

    if ($q !== '') {$sql .= " AND (case_number LIKE ? OR case_title LIKE ? OR petitioner_name LIKE ? OR respondent_name LIKE ? OR advocate_name LIKE ? OR bench_registry LIKE ?)";
        $like = '%' . $q . '%';$types .= 'ssssss';
        array_push($params, $like,$like, $like,$like, $like,$like);
    }

    $sql .= " ORDER BY id DESC";
    $stmt = $mysqli->prepare($sql);
    if ($types !== '') {$stmt->bind_param($types, ...$params);
    }
    $stmt->execute();$res = $stmt->get_result();$rows = [];
    while ($row =$res->fetch_assoc()) {
        $rows[] =$row;
    }
    $stmt->close();

    echo json_encode(['ok' => true, 'cases' => $rows]);
    exit;
}

// 6) SAVE CASE (ADD / UPDATE)
if ($action === 'save_case') {
    $d = json_decode(file_get_contents('php://input'), true) ?:$_POST;

    $id = isset($d['id']) && $d['id'] !== '' ? (int)$d['id'] : 0;
    $case_number = trim($d['case_number'] ?? '');$case_title = trim($d['case_title'] ?? '');$case_type = trim($d['case_type'] ?? 'Civil');$court_name = trim($d['court_name'] ?? 'Lahore High Court');$bench_registry = trim($d['bench_registry'] ?? 'Principal Seat');$petitioner_name = trim($d['petitioner_name'] ?? '');$respondent_name = trim($d['respondent_name'] ?? '');$advocate_name = trim($d['advocate_name'] ?? '');$status = trim($d['status'] ?? 'Pending');$next_hearing_date = trim($d['next_hearing_date'] ?? '');$next_hearing_date = ($next_hearing_date === '') ? null : $next_hearing_date;

    $allowed_status = ['Pending', 'In Progress', 'Adjourned', 'Disposed / Decided'];
    if (!in_array($status, $allowed_status, true)) {$status = 'Pending';
    }

    if ($case_number === '' ||$case_title === '' || $petitioner_name === '' ||$respondent_name === '') {
        echo json_encode(['ok' => false, 'error' => 'Case Number, Title, Petitioner aur Respondent zaroori hain.']);
        exit;
    }

    if ($id > 0) {
        $stmt =$mysqli->prepare("UPDATE cases SET
            case_number = ?, case_title = ?, case_type = ?, court_name = ?, bench_registry = ?,
            petitioner_name = ?, respondent_name = ?, advocate_name = ?, status = ?, next_hearing_date = ?
            WHERE id = ?");
        $stmt->bind_param(
            'ssssssssssi',
            $case_number, $case_title,$case_type, $court_name,$bench_registry,
            $petitioner_name,$respondent_name, $advocate_name,$status, $next_hearing_date,$id
        );
    } else {
        $stmt =$mysqli->prepare("INSERT INTO cases
            (case_number, case_title, case_type, court_name, bench_registry, petitioner_name, respondent_name, advocate_name, status, next_hearing_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param(
            'ssssssssss',
            $case_number,$case_title, $case_type,$court_name, $bench_registry,$petitioner_name, $respondent_name,$advocate_name, $status,$next_hearing_date
        );
    }

    if (!$stmt->execute()) {
        echo json_encode(['ok' => false, 'error' => 'Save error: ' . $stmt->error]);$stmt->close();
        exit;
    }
    $savedId =$id > 0 ? $id :$stmt->insert_id;
    $stmt->close();

    echo json_encode(['ok' => true, 'id' => $savedId]);
    exit;
}

// 7) DELETE CASE
if ($action === 'delete_case') {
    $d = json_decode(file_get_contents('php://input'), true) ?:$_POST;
    $id = isset($d['id']) ? (int)$d['id'] : 0;
    if ($id <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Invalid case ID.']);
        exit;
    }
    $stmt =$mysqli->prepare("DELETE FROM cases WHERE id = ?");
    $stmt->bind_param('i',$id);
    if (!$stmt->execute()) {
        echo json_encode(['ok' => false, 'error' => 'Delete error: ' . $stmt->error]);$stmt->close();
        exit;
    }
    $stmt->close();
    echo json_encode(['ok' => true]);
    exit;
}

// 8) LIST HEARING RESULTS
if ($action === 'list_hearings') {$q = trim($_GET['q'] ?? '');$sql = "SELECT * FROM hearing_results WHERE 1=1";
    $params = [];$types = '';

    if ($q !== '') {$sql .= " AND (case_number LIKE ? OR bench_court LIKE ? OR order_summary LIKE ? OR status LIKE ?)";
        $like = '%' .$q . '%';
        $types = 'ssss';$params = [$like,$like, $like,$like];
    }
    $sql .= " ORDER BY id DESC";

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        echo json_encode(['ok' => false, 'error' => 'hearing_results query error: ' . $mysqli->error]);
        exit;
    }
    if ($types !== '') {$stmt->bind_param($types, ...$params);
    }
    $stmt->execute();$res = $stmt->get_result();$rows = [];
    while ($row =$res->fetch_assoc()) {
        $rows[] =$row;
    }
    $stmt->close();

    echo json_encode(['ok' => true, 'hearings' => $rows]);
    exit;
}

// 9) SAVE HEARING RESULT (ADD / UPDATE) + SYNC CASE NEXT HEARING
if ($action === 'save_hearing') {
    $d = json_decode(file_get_contents('php://input'), true) ?:$_POST;

    $id = isset($d['id']) && $d['id'] !== '' ? (int)$d['id'] : 0;
    $case_number = trim($d['case_number'] ?? '');
    $bench_court = trim($d['bench_court'] ?? '');
    $hearing_date = trim($d['hearing_date'] ?? date('Y-m-d'));
    $order_summary = trim($d['order_summary'] ?? '');$next_hearing_date = trim($d['next_hearing_date'] ?? '');$next_hearing_date = ($next_hearing_date === '') ? null : $next_hearing_date;
    $status = trim($d['status'] ?? 'Adjourned');

    if ($case_number === '' || $bench_court === '' ||$order_summary === '') {
        echo json_encode(['ok' => false, 'error' => 'Case Number, Bench/Court aur Order Summary zaroori hain.']);
        exit;
    }

    if ($id > 0) {
        $stmt =$mysqli->prepare("UPDATE hearing_results SET
            case_number = ?, bench_court = ?, hearing_date = ?, order_summary = ?, next_hearing_date = ?, status = ?
            WHERE id = ?");
        $stmt->bind_param('ssssssi',$case_number, $bench_court,$hearing_date, $order_summary,$next_hearing_date, $status,$id);
    } else {
        $stmt =$mysqli->prepare("INSERT INTO hearing_results
            (case_number, bench_court, hearing_date, order_summary, next_hearing_date, status)
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssss', $case_number,$bench_court, $hearing_date,$order_summary, $next_hearing_date,$status);
    }

    if (!$stmt->execute()) {
        echo json_encode(['ok' => false, 'error' => 'Hearing save error: ' . $stmt->error]);$stmt->close();
        exit;
    }
    $stmt->close();

    // Agar case_number cases table mein maujood hai to next_hearing_date / status bhi sync karein
    if ($next_hearing_date !== null) {
        $uStmt =$mysqli->prepare("UPDATE cases SET next_hearing_date = ?, status = ? WHERE case_number = ?");
        if ($uStmt) {
            $uStmt->bind_param('sss',$next_hearing_date, $status,$case_number);
            $uStmt->execute();$uStmt->close();
        }
    }

    echo json_encode(['ok' => true]);
    exit;
}

// 10) DELETE HEARING RESULT
if ($action === 'delete_hearing') {
    $d = json_decode(file_get_contents('php://input'), true) ?:$_POST;
    $id = isset($d['id']) ? (int)$d['id'] : 0;
    if ($id <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Invalid hearing ID.']);
        exit;
    }
    $stmt =$mysqli->prepare("DELETE FROM hearing_results WHERE id = ?");
    $stmt->bind_param('i',$id);
    if (!$stmt->execute()) {
        echo json_encode(['ok' => false, 'error' => 'Delete error: ' . $stmt->error]);$stmt->close();
        exit;
    }
    $stmt->close();
    echo json_encode(['ok' => true]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Unknown action']);