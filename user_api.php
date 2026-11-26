<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$host = '127.0.0.1';
$db   = 'court_case_db';
$user = 'root';
$pass = ''; // Set MySQL password here if configured in XAMPP

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database connection failed: ' . $mysqli->connect_error]);
    exit;
}
$mysqli->set_charset('utf8mb4');

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

// 1) REGISTER PUBLIC USER (LITIGANT / ADVOCATE)
if ($action === 'register') {
    $d = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $full_name = trim($d['full_name'] ?? '');
    $email = strtolower(trim($d['email'] ?? ''));
    $cnic = preg_replace('/\D+/', '', (string)($d['cnic'] ?? ''));
    $phone = preg_replace('/\D+/', '', (string)($d['phone'] ?? ''));
    $role = trim($d['role'] ?? 'litigant');
    $bar_license_no = trim($d['bar_license_no'] ?? '');
    $password = (string)($d['password'] ?? '');

    if (!in_array($role, ['litigant', 'advocate'], true)) {
        $role = 'litigant';
    }

    if ($full_name === '' || $email === '' || $cnic === '' || $phone === '' || $password === '') {
        echo json_encode(['ok' => false, 'error' => 'Full Name, Email, CNIC, Phone, and Password are required.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['ok' => false, 'error' => 'Please enter a valid email address.']);
        exit;
    }

    if (strlen($cnic) !== 13) {
        echo json_encode(['ok' => false, 'error' => 'CNIC must be exactly 13 digits (without dashes).']);
        exit;
    }

    if (strlen($phone) !== 11) {
        echo json_encode(['ok' => false, 'error' => 'Mobile number must be 11 digits (e.g., 03001234567).']);
        exit;
    }

    if ($role === 'advocate' && $bar_license_no === '') {
        echo json_encode(['ok' => false, 'error' => 'Bar License Number is required for Advocates.']);
        exit;
    }

    if (strlen($password) < 6) {
        echo json_encode(['ok' => false, 'error' => 'Password must be at least 6 characters long.']);
        exit;
    }

    // Check duplicate email or CNIC
    $chk = $mysqli->prepare("SELECT id FROM users WHERE email = ? OR cnic = ? LIMIT 1");
    $chk->bind_param('ss', $email, $cnic);
    $chk->execute();
    $exists = $chk->get_result()->fetch_assoc();
    $chk->close();

    if ($exists) {
        echo json_encode(['ok' => false, 'error' => 'An account with this Email or CNIC already exists.']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $barVal = ($role === 'advocate' && $bar_license_no !== '') ? $bar_license_no : null;

    $stmt = $mysqli->prepare("INSERT INTO users (full_name, email, cnic, phone, role, bar_license_no, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('sssssss', $full_name, $email, $cnic, $phone, $role, $barVal, $hash);

    if (!$stmt->execute()) {
        echo json_encode(['ok' => false, 'error' => 'Registration failed: ' . $stmt->error]);
        $stmt->close();
        exit;
    }
    $newId = $stmt->insert_id;
    $stmt->close();

    $_SESSION['public_user_id'] = $newId;
    $_SESSION['public_user'] = [
        'id' => $newId,
        'full_name' => $full_name,
        'email' => $email,
        'cnic' => $cnic,
        'phone' => $phone,
        'role' => $role,
        'bar_license_no' => $barVal
    ];

    echo json_encode(['ok' => true, 'user' => $_SESSION['public_user']]);
    exit;
}

// 2) LOGIN PUBLIC USER (BY EMAIL OR 13-DIGIT CNIC)
if ($action === 'login') {
    $d = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $identifier = trim($d['identifier'] ?? '');
    $password = (string)($d['password'] ?? '');

    if ($identifier === '' || $password === '') {
        echo json_encode(['ok' => false, 'error' => 'Email/CNIC and Password are required.']);
        exit;
    }

    $digitsOnly = preg_replace('/\D+/', '', $identifier);
    $stmt = $mysqli->prepare("SELECT id, full_name, email, cnic, phone, role, bar_license_no, password_hash FROM users WHERE email = ? OR cnic = ? LIMIT 1");
    $lowerId = strtolower($identifier);
    $stmt->bind_param('ss', $lowerId, $digitsOnly);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$u || !password_verify($password, $u['password_hash'])) {
        echo json_encode(['ok' => false, 'error' => 'Invalid Email/CNIC or Password.']);
        exit;
    }

    unset($u['password_hash']);
    $_SESSION['public_user_id'] = (int)$u['id'];
    $_SESSION['public_user'] = $u;

    echo json_encode(['ok' => true, 'user' => $u]);
    exit;
}

// 3) LOGOUT
if ($action === 'logout') {
    unset($_SESSION['public_user_id'], $_SESSION['public_user']);
    echo json_encode(['ok' => true]);
    exit;
}

// 4) SESSION CHECK
if ($action === 'session') {
    if (!empty($_SESSION['public_user_id']) && !empty($_SESSION['public_user'])) {
        echo json_encode(['ok' => true, 'logged_in' => true, 'user' => $_SESSION['public_user']]);
    } else {
        echo json_encode(['ok' => true, 'logged_in' => false]);
    }
    exit;
}

// Require logged-in public user below
if (empty($_SESSION['public_user_id']) || empty($_SESSION['public_user'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please sign in to continue.']);
    exit;
}

// 5) MY CASES & SEARCH CASES
if ($action === 'my_cases') {
    $u = $_SESSION['public_user'];
    $q = trim($_GET['q'] ?? '');

    if ($q !== '') {
        $sql = "SELECT id, case_number, case_title, case_type, court_name, bench_registry,
                       petitioner_name, respondent_name, advocate_name, status, next_hearing_date
                FROM cases
                WHERE case_number LIKE ? OR case_title LIKE ? OR petitioner_name LIKE ? OR respondent_name LIKE ? OR advocate_name LIKE ?
                ORDER BY id DESC LIMIT 50";
        $like = '%' . $q . '%';
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param('sssss', $like, $like, $like, $like, $like);
    } else {
        // Match cases linked to user's full name (as petitioner, respondent, or advocate)
        $nameLike = '%' . $u['full_name'] . '%';
        $sql = "SELECT id, case_number, case_title, case_type, court_name, bench_registry,
                       petitioner_name, respondent_name, advocate_name, status, next_hearing_date
                FROM cases
                WHERE petitioner_name LIKE ? OR respondent_name LIKE ? OR advocate_name LIKE ?
                ORDER BY id DESC LIMIT 50";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param('sss', $nameLike, $nameLike, $nameLike);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $cases = [];
    while ($row = $res->fetch_assoc()) {
        $cases[] = $row;
    }
    $stmt->close();

    echo json_encode(['ok' => true, 'cases' => $cases]);
    exit;
}

// 6) HEARING RESULTS LOOKUP
if ($action === 'hearings') {
    $q = trim($_GET['q'] ?? '');
    $sql = "SELECT id, case_number, bench_court, hearing_date, order_summary, next_hearing_date, status FROM hearing_results";
    $params = [];
    $types = '';

    if ($q !== '') {
        $sql .= " WHERE case_number LIKE ? OR bench_court LIKE ? OR order_summary LIKE ?";
        $like = '%' . $q . '%';
        $types = 'sss';
        $params = [$like, $like, $like];
    }
    $sql .= " ORDER BY id DESC LIMIT 50";

    $stmt = $mysqli->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $hearings = [];
    while ($row = $res->fetch_assoc()) {
        $hearings[] = $row;
    }
    $stmt->close();

    echo json_encode(['ok' => true, 'hearings' => $hearings]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Unknown action']);