<?php
declare(strict_types=1);
// One-time migration: fix card_types fields and migrate existing card rows
// Visit: http://localhost/Id/fix-card-fields.php
require __DIR__ . '/app/bootstrap.php';

$newFields = json_encode([
    ['key'=>'full_name', 'label'=>'Full Name',    'type'=>'text', 'required'=>true,  'card'=>true,  'public'=>true],
    ['key'=>'roll_no',   'label'=>'Roll No.',     'type'=>'text', 'required'=>true,  'card'=>true,  'public'=>true],
    ['key'=>'course',    'label'=>'Course',       'type'=>'text', 'required'=>true,  'card'=>true,  'public'=>true],
    ['key'=>'year',      'label'=>'Academic Year','type'=>'text', 'required'=>true,  'card'=>true,  'public'=>false],
    ['key'=>'phone',     'label'=>'Phone',        'type'=>'tel',  'required'=>false, 'card'=>false, 'public'=>false],
], JSON_THROW_ON_ERROR);

$messages = [];

try {
    // 1. Update the card type row using a prepared statement (no string concat)
    $stmt = $pdo->prepare("UPDATE card_types SET name='Student ID', fields_json=? WHERE id=1");
    $stmt->execute([$newFields]);
    $affected = $stmt->rowCount();

    if ($affected === 0) {
        // Check if row exists but was unchanged, or truly missing
        $exists = (int)$pdo->query("SELECT COUNT(*) FROM card_types WHERE id=1")->fetchColumn();
        if ($exists === 0) {
            $pdo->prepare("INSERT INTO card_types(id,name,fields_json) VALUES(1,'Student ID',?)")
                ->execute([$newFields]);
            $messages[] = '✓ Inserted new Student ID card type (id=1).';
        } else {
            // Row exists — force update regardless of change detection
            $pdo->prepare("UPDATE card_types SET name='Student ID', fields_json=? WHERE id=1")
                ->execute([$newFields]);
            $messages[] = '✓ Card type id=1 already up to date.';
        }
    } else {
        $messages[] = '✓ Updated card_types id=1 → Student ID with correct fields.';
    }

    // 2. Migrate existing card rows: rename old keys to new keys
    $oldCards = $pdo->query("SELECT id, fields_json FROM cards")->fetchAll(PDO::FETCH_ASSOC);
    $migrated = 0;
    foreach ($oldCards as $row) {
        $d = json_decode($row['fields_json'], true);
        if (!is_array($d)) continue;
        $changed = false;
        // organization → roll_no
        if (!isset($d['roll_no']) && isset($d['organization'])) {
            $d['roll_no'] = $d['organization'];
            unset($d['organization']);
            $changed = true;
        }
        // role → course
        if (!isset($d['course']) && isset($d['role'])) {
            $d['course'] = $d['role'];
            unset($d['role']);
            $changed = true;
        }
        // drop address (not on student card)
        if (isset($d['address'])) { unset($d['address']); $changed = true; }

        if ($changed) {
            $pdo->prepare("UPDATE cards SET fields_json=? WHERE id=?")
                ->execute([json_encode($d, JSON_THROW_ON_ERROR), $row['id']]);
            $migrated++;
        }
    }
    $messages[] = "✓ Migrated $migrated existing card row(s) to new field keys.";

    // 3. Show current state
    $types = $pdo->query("SELECT id, name, fields_json FROM card_types ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $messages[] = '<br><strong>Current card_types:</strong>';
    foreach ($types as $t) {
        $fields = json_decode($t['fields_json'], true) ?? [];
        $keys = implode(', ', array_column($fields, 'key'));
        $messages[] = "&nbsp;&nbsp;[{$t['id']}] <b>{$t['name']}</b> — fields: <code>$keys</code>";
    }

    $detailsUrl = htmlspecialchars(rtrim($_ENV['APP_URL'] ?? 'http://localhost/Id/public', '/') . '/details');
    $messages[] = '<br>✓ <strong>All done.</strong> <a href="' . $detailsUrl . '">Re-submit your details →</a>';

} catch (Throwable $e) {
    $messages[] = '✗ Error: ' . htmlspecialchars($e->getMessage());
}
?>
<!doctype html>
<meta charset="utf-8">
<title>Fix Card Fields</title>
<style>
  body { font: 16px system-ui; max-width: 680px; margin: 60px auto; padding: 24px; }
  li { margin: 10px 0; line-height: 1.6; }
  code { background: #f3f3f3; padding: 2px 6px; border-radius: 4px; font-size: 13px; }
  a { color: #A00048; font-weight: 700; }
</style>
<h1>Fix Card Fields — Migration</h1>
<ul>
  <?php foreach ($messages as $m): ?>
    <li><?= $m ?></li>
  <?php endforeach; ?>
</ul>
