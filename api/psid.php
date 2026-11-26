<?php
require_once __DIR__ . '/security.php';
applySecurityHeaders();
require_once __DIR__ . '/../config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new Exception('Database connection ($pdo) not found in config.php.');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($method === 'GET') {
        $psid = isset($_GET['psid_number']) ? preg_replace('/\D/', '', trim($_GET['psid_number'])) : '';
        $cnic = isset($_GET['cnic']) ? preg_replace('/\D/', '', $_GET['cnic']) : '';

        if ($psid !== '') {
            $stmt = $pdo->prepare("SELECT * FROM psid_challans WHERE psid_number = :psid ORDER BY id DESC");
            $stmt->execute([':psid' => $psid]);
        } elseif ($cnic !== '') {
            $stmt = $pdo->prepare("SELECT * FROM psid_challans WHERE cnic = :cnic ORDER BY id DESC");
            $stmt->execute([':cnic' => $cnic]);
        } else {
            $stmt = $pdo->query("SELECT * FROM psid_challans ORDER BY id DESC");
        }

        echo json_encode([
            'success'  => true,
            'challans' => $stmt->fetchAll()
        ]);
        exit;
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true);
        if (!is_array($input) || empty($input)) {
            $input = $_POST;
        }

        $action = strtolower(trim($input['action'] ?? 'create'));

        if ($action === 'mark_paid') {
            $psid_number = preg_replace('/\D/', '', trim($input['psid_number'] ?? ''));
            if ($psid_number === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'PSID number is required.']);
                exit;
            }

            $chkStmt = $pdo->prepare("SELECT id, payment_status FROM psid_challans WHERE psid_number = :psid LIMIT 1");
            $chkStmt->execute([':psid' => $psid_number]);
            $existing = $chkStmt->fetch();

            if (!$existing) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'PSID challan not found.']);
                exit;
            }

            if (strcasecmp((string)($existing['payment_status'] ?? ''), 'Paid') !== 0) {
                $stmt = $pdo->prepare("UPDATE psid_challans SET payment_status = 'Paid' WHERE psid_number = :psid");
                $stmt->execute([':psid' => $psid_number]);
            }

            echo json_encode([
                'success' => true,
                'message' => 'PSID challan marked as Paid.'
            ]);
            exit;
        }

        $applicant_name = trim($input['applicant_name'] ?? '');
        $cnic           = preg_replace('/\D/', '', $input['cnic'] ?? '');
        $case_number    = trim($input['case_number'] ?? '');
        $fee_category   = trim($input['fee_category'] ?? 'Court Fee');
        $amountRaw      = $input['amount'] ?? 0;
        $amount         = is_numeric($amountRaw) ? (float)$amountRaw : 0.0;

        if ($applicant_name === '' || strlen($cnic) !== 13 || $fee_category === '' || $amount <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Applicant name, 13-digit CNIC, fee category, and valid positive amount are required.'
            ]);
            exit;
        }

        do {
            $psid_number = '900' . str_pad((string)random_int(0, 99999999999999), 14, '0', STR_PAD_LEFT);
            $chk = $pdo->prepare("SELECT id FROM psid_challans WHERE psid_number = :psid LIMIT 1");
            $chk->execute([':psid' => $psid_number]);
        } while ($chk->fetch());

        $stmt = $pdo->prepare("INSERT INTO psid_challans (psid_number, applicant_name, cnic, case_number, fee_category, amount, payment_status)
                               VALUES (:psid_number, :applicant_name, :cnic, :case_number, :fee_category, :amount, 'Unpaid')");
        $stmt->execute([
            ':psid_number'    => $psid_number,
            ':applicant_name' => $applicant_name,
            ':cnic'           => $cnic,
            ':case_number'    => $case_number !== '' ? $case_number : null,
            ':fee_category'   => $fee_category,
            ':amount'         => $amount
        ]);

        $newId = (int)$pdo->lastInsertId();

        echo json_encode([
            'success' => true,
            'message' => 'PSID challan generated successfully.',
            'challan' => [
                'id'             => $newId,
                'psid_number'    => $psid_number,
                'applicant_name' => $applicant_name,
                'cnic'           => $cnic,
                'case_number'    => $case_number,
                'fee_category'   => $fee_category,
                'amount'         => number_format($amount, 2, '.', ''),
                'payment_status' => 'Unpaid'
            ]
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}