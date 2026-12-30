<?php
declare(strict_types=1);
// Setup script for student ID card functionality
// Visit: http://localhost/Id/public/setup-student.php
require dirname(__DIR__) . '/app/bootstrap.php';

$messages = [];

try {
    // Create student_card_types first
    $pdo->exec("CREATE TABLE IF NOT EXISTS student_card_types (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        institution_name VARCHAR(200) NOT NULL,
        institution_address TEXT NOT NULL,
        logo_path VARCHAR(255) NULL,
        active TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = '✓ student_card_types table ready';

    // Seed default card type if empty
    $count = (int)$pdo->query("SELECT COUNT(*) FROM student_card_types")->fetchColumn();
    if ($count === 0) {
        $pdo->exec("INSERT INTO student_card_types(name, institution_name, institution_address, active)
            VALUES ('SADHU VASWANI MISSION\'S', 'SADHU VASWANI INSTITUTE OF MANAGEMENT STUDIES FOR GIRLS', '6, KOREGAON ROAD, PUNE-411001', 1)");
        $messages[] = '✓ Default card type seeded';
    } else {
        $messages[] = '✓ Card type already exists (' . $count . ' found)';
    }

    // Create students table
    $pdo->exec("CREATE TABLE IF NOT EXISTS students (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        roll_no VARCHAR(50) NOT NULL UNIQUE,
        full_name VARCHAR(200) NOT NULL,
        course VARCHAR(100) NOT NULL,
        year VARCHAR(9) NOT NULL,
        photo_path VARCHAR(255) NULL,
        card_number VARCHAR(32) NOT NULL UNIQUE,
        verification_hash CHAR(64) NOT NULL UNIQUE,
        card_type_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
        status ENUM('pending','active','suspended','revoked') NOT NULL DEFAULT 'pending',
        issued_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_roll_no(roll_no),
        INDEX idx_status(status),
        INDEX idx_card_type(card_type_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = '✓ students table ready';

    // Add card_type_id column if the table was created without it
    $cols = $pdo->query("SHOW COLUMNS FROM students LIKE 'card_type_id'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE students ADD COLUMN card_type_id BIGINT UNSIGNED NOT NULL DEFAULT 1 AFTER verification_hash");
        $messages[] = '✓ Added card_type_id column to existing students table';
    }

    $messages[] = '<strong>Setup complete.</strong> <a href="' . htmlspecialchars(($_ENV['APP_URL'] ?? 'http://localhost/Id/public') . '/student-cards') . '">Go to Student Cards →</a>';

} catch (Throwable $e) {
    $messages[] = '✗ Error: ' . htmlspecialchars($e->getMessage());
}
?>
<!doctype html>
<meta charset="utf-8">
<title>Student Setup</title>
<style>
  body { font: 16px system-ui; max-width: 600px; margin: 60px auto; padding: 24px; }
  li { margin: 8px 0; }
  .ok { color: #1a7a3c; }
  .err { color: #9f2b2b; }
</style>
<h1>Student ID Card Setup</h1>
<ul>
<?php foreach ($messages as $m): ?>
  <li><?= $m ?></li>
<?php endforeach; ?>
</ul>
