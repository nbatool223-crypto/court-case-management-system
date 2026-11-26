<?php
require_once __DIR__ . '/security.php';
applySecurityHeaders();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config.php';

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new Exception('Database connection ($pdo) not found in config.php.');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS portal_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            section_key VARCHAR(60) NOT NULL,
            title VARCHAR(200) NOT NULL,
            subtitle VARCHAR(200) DEFAULT '',
            details TEXT,
            ref_date VARCHAR(40) DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Added safely: Seed initial records for Quick Action cards ONLY if table is completely empty
    $countStmt = $pdo->query("SELECT COUNT(*) AS total FROM portal_records");
    $totalRows = (int)($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
    if ($totalRows === 0) {
        $seedStmt = $pdo->prepare("
            INSERT INTO portal_records (section_key, title, subtitle, details, ref_date)
            VALUES (:section_key, :title, :subtitle, :details, :ref_date)
        ");
        $defaultItems = [
            ['pfc', 'Public Facilitation Centre (PFC)', 'Islamabad Registry', 'Case filing guidance, attestation, and citizen facilitation desk.', date('Y-m-d')],
            ['videos', 'E-Filing & Portal Guide', 'Training Video', 'Step-by-step walkthrough for online case tracking and cause lists.', date('Y-m-d')],
            ['case_search', 'Const.P. 142/2026 - Citizen Rights vs Federation', 'Bench-I | Pending', 'Next hearing scheduled at Principal Seat, Islamabad.', date('Y-m-d')],
            ['judgement_search', 'PLD 2026 SC 45 - Constitutional Interpretation', 'Reported Judgment', 'Full bench opinion on statutory jurisdiction and remedies.', date('Y-m-d')],
            ['cause_list', 'Daily Cause List - Court Room 1', 'Weekly & Daily List', 'Cases fixed for hearing before Hon’ble Bench.', date('Y-m-d')],
            ['latest_judgements', 'CMA 889/2026 - Interim Order', 'Recent Supreme Court Order', 'Order issued regarding urgent relief and notice.', date('Y-m-d')],
            ['roster', 'Roster of Sittings - November 2026', 'Principal Seat & Branch Registries', 'Sitting schedule of benches across registries.', date('Y-m-d')],
            ['museum', 'Supreme Court Museum Gallery', 'Judicial Heritage', 'Historic records, judicial robes, and constitutional milestones.', date('Y-m-d')],
            ['press_release', 'Press Release - Judicial Reforms & Digital Access', 'Official Press Note', 'Announcement on online case updates and facilitation.', date('Y-m-d')],
            ['video_link', 'Live / Recorded Court Proceedings Link', 'Official Stream & Links', 'Access official court proceedings and media links.', date('Y-m-d')],
            ['sops', 'SOPs of Fixation of Cases', 'Standard Operating Procedures', 'Guidelines for urgent fixation, listing, and adjournment requests.', date('Y-m-d')],
        ];
        foreach ($defaultItems as $row) {
            $seedStmt->execute([
                ':section_key' => $row[0],
                ':title'       => $row[1],
                ':subtitle'    => $row[2],
                ':details'     => $row[3],
                ':ref_date'    => $row[4],
            ]);
        }
    }

    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $section = strtolower(trim($_GET['section'] ?? 'all'));
        $search  = trim($_GET['search'] ?? '');

        $sql = "SELECT * FROM portal_records WHERE 1=1";
        $params = [];

        if ($section !== '' && $section !== 'all') {
            $sql .= " AND LOWER(section_key) = :section";
            $params[':section'] = $section;
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= " AND (
                COALESCE(title, '') LIKE :q1
                OR COALESCE(subtitle, '') LIKE :q2
                OR COALESCE(details, '') LIKE :q3
                OR COALESCE(ref_date, '') LIKE :q4
            )";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $sql .= " ORDER BY id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'records' => $records
        ]);
        exit;
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true);
        if (!is_array($input) || empty($input)) {
            $input = $_POST;
        }

        $section_key = strtolower(trim($input['section_key'] ?? ''));
        $title       = trim($input['title'] ?? '');
        $subtitle    = trim($input['subtitle'] ?? '');
        $details     = trim($input['details'] ?? '');
        $ref_date_in = trim($input['ref_date'] ?? '');
        $ref_date    = $ref_date_in !== '' ? $ref_date_in : date('Y-m-d');

        if ($section_key === '' || $title === '') {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Section and title are required.'
            ]);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO portal_records (section_key, title, subtitle, details, ref_date)
            VALUES (:section_key, :title, :subtitle, :details, :ref_date)
        ");

        $stmt->execute([
            ':section_key' => $section_key,
            ':title'       => $title,
            ':subtitle'    => $subtitle,
            ':details'     => $details,
            ':ref_date'    => $ref_date
        ]);

        echo json_encode([
            'success' => true,
            'id'      => $pdo->lastInsertId(),
            'message' => 'Record saved to database.'
        ]);
        exit;
    }

    // Added safely: DELETE support by ?id=123 without altering existing GET/POST behavior
    if ($method === 'DELETE') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Valid record id is required.'
            ]);
            exit;
        }

        $delStmt = $pdo->prepare("DELETE FROM portal_records WHERE id = :id");
        $delStmt->execute([':id' => $id]);

        echo json_encode([
            'success' => true,
            'deleted' => $delStmt->rowCount(),
            'message' => 'Record deleted from database.'
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}