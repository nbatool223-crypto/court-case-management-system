CREATE DATABASE IF NOT EXISTS court_case_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE court_case_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    cnic VARCHAR(13) NOT NULL UNIQUE,
    phone VARCHAR(11) NOT NULL,
    role ENUM('litigant', 'advocate', 'registrar') DEFAULT 'litigant',
    bar_license_no VARCHAR(50) NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE cases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_number VARCHAR(60) NOT NULL UNIQUE,
    case_title VARCHAR(255) NOT NULL,
    case_type VARCHAR(80) NOT NULL,
    court_name VARCHAR(120) NOT NULL,
    bench_registry VARCHAR(100) NOT NULL,
    petitioner_name VARCHAR(150) NOT NULL,
    respondent_name VARCHAR(150) NOT NULL,
    advocate_name VARCHAR(150) NOT NULL,
    status ENUM('Pending', 'In Progress', 'Adjourned', 'Disposed / Decided') DEFAULT 'Pending',
    next_hearing_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE hearing_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL,
    hearing_date DATE NOT NULL,
    bench_judges VARCHAR(255) NOT NULL,
    outcome_status VARCHAR(100) NOT NULL,
    order_summary TEXT NOT NULL,
    next_date DATE NULL,
    recorded_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE psid_challans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    psid_number VARCHAR(17) NOT NULL UNIQUE,
    applicant_name VARCHAR(150) NOT NULL,
    cnic VARCHAR(13) NOT NULL,
    case_number VARCHAR(60) NULL,
    fee_category VARCHAR(100) NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_status ENUM('Unpaid', 'Paid') DEFAULT 'Unpaid',
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (full_name, email, cnic, phone, role, password_hash) VALUES
('Court Registrar Admin', 'admin@supremecourt.gov.pk', '3520212345671', '03001234567', 'registrar', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO cases (case_number, case_title, case_type, court_name, bench_registry, petitioner_name, respondent_name, advocate_name, status, next_hearing_date) VALUES
('C.P. 142-L/2026', 'Muhammad Tariq vs. Federation of Pakistan', 'Constitutional Petition', 'Supreme Court of Pakistan', 'Principal Seat Islamabad', 'Muhammad Tariq', 'Federation of Pakistan', 'Adv. Kamran Siddiqui', 'In Progress', '2026-11-28'),
('Crl.A. 89/2026', 'State vs. Ahmed Raza Khan', 'Criminal Appeal', 'Supreme Court of Pakistan', 'Lahore Registry', 'The State', 'Ahmed Raza Khan', 'Adv. Ayesha Malik', 'Adjourned', '2026-12-04');

INSERT INTO hearing_history (case_id, hearing_date, bench_judges, outcome_status, order_summary, next_date) VALUES
(1, '2026-11-10', 'Hon. Chief Justice & 2-Member Bench', 'Notice Issued', 'Notices issued to respondents. Record summoned from High Court.', '2026-11-28'),
(2, '2026-11-15', '2-Member Division Bench (Lahore)', 'Adjourned on Request', 'Adjourned on request of defense counsel for submission of paper book.', '2026-12-04');

-- Added for Quick Action cards backend support
CREATE TABLE IF NOT EXISTS portal_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_key VARCHAR(60) NOT NULL,
    title VARCHAR(200) NOT NULL,
    subtitle VARCHAR(200) DEFAULT '',
    details TEXT,
    ref_date VARCHAR(40) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO portal_records (section_key, title, subtitle, details, ref_date) VALUES
('pfc', 'Public Facilitation Centre (PFC)', 'Islamabad Registry', 'Case filing guidance, attestation, and citizen facilitation desk.', '2026-11-24'),
('videos', 'E-Filing & Portal Guide', 'Training Video', 'Step-by-step walkthrough for online case tracking and cause lists.', '2026-11-24'),
('case_search', 'C.P. 142-L/2026 - Muhammad Tariq vs. Federation of Pakistan', 'Principal Seat Islamabad | In Progress', 'Next hearing scheduled on 2026-11-28.', '2026-11-24'),
('judgement_search', 'PLD 2026 SC 45 - Constitutional Interpretation', 'Reported Judgment', 'Full bench opinion on statutory jurisdiction and remedies.', '2026-11-24'),
('cause_list', 'Daily Cause List - Court Room 1', 'Weekly & Daily List', 'Cases fixed for hearing before Hon’ble Bench.', '2026-11-24'),
('latest_judgements', 'CMA 889/2026 - Interim Order', 'Recent Supreme Court Order', 'Order issued regarding urgent relief and notice.', '2026-11-24'),
('roster', 'Roster of Sittings - November 2026', 'Principal Seat & Branch Registries', 'Sitting schedule of benches across registries.', '2026-11-24'),
('museum', 'Supreme Court Museum Gallery', 'Judicial Heritage', 'Historic records, judicial robes, and constitutional milestones.', '2026-11-24'),
('press_release', 'Press Release - Judicial Reforms & Digital Access', 'Official Press Note', 'Announcement on online case updates and facilitation.', '2026-11-24'),
('video_link', 'Live / Recorded Court Proceedings Link', 'Official Stream & Links', 'Access official court proceedings and media links.', '2026-11-24'),
('sops', 'SOPs of Fixation of Cases', 'Standard Operating Procedures', 'Guidelines for urgent fixation, listing, and adjournment requests.', '2026-11-24');