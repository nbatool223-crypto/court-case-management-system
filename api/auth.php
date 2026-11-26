<?php
require_once __DIR__ . '/security.php';
applySecurityHeaders();
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input) || empty($input)) {
    $input = $_POST;
}

$action = strtolower(trim($input['action'] ?? 'login'));

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new Exception('Database connection ($pdo) not found in config.php.');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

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
        @session_destroy();
        echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
        exit;
    }

    if ($action === 'register') {
        $full_name      = trim($input['full_name'] ?? '');
        $email          = trim($input['email'] ?? '');
        $cnic           = preg_replace('/\D/', '', $input['cnic'] ?? '');
        $phone          = preg_replace('/\D/', '', $input['phone'] ?? '');
        $role           = strtolower(trim($input['role'] ?? 'litigant'));
        $bar_license_no = trim($input['bar_license_no'] ?? '');
        $password       = $input['password'] ?? '';

        if (
            $full_name === '' ||
            $email === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($cnic) !== 13 ||
            strlen($phone) !== 11 ||
            strlen($password) < 6
        ) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Please provide valid details (valid email, 13-digit CNIC, 11-digit phone, and at least 6-character password).'
            ]);
            exit;
        }

        $allowedRoles = ['litigant', 'advocate', 'registrar'];
        $validRole = in_array($role, $allowedRoles, true) ? $role : 'litigant';

        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email OR cnic = :cnic LIMIT 1");
        $checkStmt->execute([
            ':email' => $email,
            ':cnic'  => $cnic
        ]);
        if ($checkStmt->fetch()) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'An account with this email or CNIC already exists.'
            ]);
            exit;
        }

        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        $insStmt = $pdo->prepare("INSERT INTO users (full_name, email, cnic, phone, role, bar_license_no, password_hash)
                                VALUES (:full_name, :email, :cnic, :phone, :role, :bar_license_no, :password_hash)");
        $insStmt->execute([
            ':full_name'      => $full_name,
            ':email'          => $email,
            ':cnic'           => $cnic,
            ':phone'          => $phone,
            ':role'           => $validRole,
            ':bar_license_no' => $bar_license_no !== '' ? $bar_license_no : null,
            ':password_hash'  => $password_hash
        ]);

        $newUserId = (int)$pdo->lastInsertId();
        $userData = [
            'id'             => $newUserId,
            'full_name'      => $full_name,
            'email'          => $email,
            'cnic'           => $cnic,
            'phone'          => $phone,
            'role'           => $validRole,
            'bar_license_no' => $bar_license_no !== '' ? $bar_license_no : null
        ];

        $_SESSION['user'] = $userData;

        echo json_encode([
            'success' => true,
            'message' => 'Account registered successfully.',
            'user'    => $userData
        ]);
        exit;
    }

    $identifier = trim($input['identifier'] ?? ($input['email'] ?? ''));
    $password   = $input['password'] ?? '';

    if ($identifier === '' || $password === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email/CNIC and password are required.']);
        exit;
    }

    $digitsOnlyId = preg_replace('/\D/', '', $identifier);
    $lookupId = (strlen($digitsOnlyId) === 13) ? $digitsOnlyId : $identifier;

    $stmt = $pdo->prepare("SELECT id, full_name, email, cnic, phone, role, bar_license_no, password_hash
                           FROM users
                           WHERE email = :id_email OR cnic = :id_cnic
                           LIMIT 1");
    $stmt->execute([
        ':id_email' => $identifier,
        ':id_cnic'  => $lookupId
    ]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid credentials.']);
        exit;
    }

    unset($user['password_hash']);
    $_SESSION['user'] = $user;

    echo json_encode([
        'success' => true,
        'message' => 'Login successful.',
        'user'    => $user
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}