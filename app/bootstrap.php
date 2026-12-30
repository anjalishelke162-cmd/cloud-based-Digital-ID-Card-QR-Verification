<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';
if (!is_file($autoload)) {
    throw new RuntimeException('Composer dependencies are missing. Run `composer install` from the project folder.');
}
if (PHP_VERSION_ID < 80000) {
    throw new RuntimeException('PHP 8.0 or newer is required; current version is ' . PHP_VERSION . '.');
}
foreach (['pdo_mysql', 'fileinfo'] as $extension) {
    if (!extension_loaded($extension)) {
        throw new RuntimeException('Required PHP extension is disabled: ' . $extension . '. Enable it in php.ini and restart Apache.');
    }
}
require $autoload;
use Dotenv\Dotenv;
Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
$appKey = (string)($_ENV['APP_KEY'] ?? '');
if (strlen($appKey) < 32 || str_contains($appKey, 'replace-with')) {
    http_response_code(500);
    exit('Set APP_KEY to a private random value of at least 32 characters in .env.');
}
date_default_timezone_set('UTC');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('cardverify_session');
    session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Lax','path'=>'/']);
    session_start();
}
require __DIR__ . '/helpers.php';
require __DIR__ . '/mailer.php';
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', envv('DB_HOST','127.0.0.1'), envv('DB_PORT','3306'), envv('DB_NAME','id_cards'));
try {
    if (envv('APP_ENV', 'local') === 'local' && envv('DB_AUTO_SETUP', 'false') === 'true') {
        $dbName = envv('DB_NAME', 'id_cards');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName)) {
            throw new RuntimeException('DB_NAME may contain only letters, numbers, and underscores.');
        }
        $serverDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', envv('DB_HOST','127.0.0.1'), envv('DB_PORT','3306'));
        $server = new PDO($serverDsn, envv('DB_USER',''), envv('DB_PASSWORD',''), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $server->exec('CREATE DATABASE IF NOT EXISTS `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $server = null;
    }
    $pdo = new PDO($dsn, envv('DB_USER',''), envv('DB_PASSWORD',''), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    if (envv('APP_ENV', 'local') === 'local' && envv('DB_AUTO_SETUP', 'false') === 'true') {
        $check = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'");
        if ((int)$check->fetchColumn() === 0) {
            $schema = file_get_contents($root . '/database/schema.sql');
            if ($schema === false) {
                throw new RuntimeException('Could not read database/schema.sql.');
            }
            $statements = explode(';', $schema);
            foreach (array_slice($statements, 2) as $statement) {
                if (trim($statement) !== '') {
                    $pdo->exec($statement);
                }
            }
        }

        // Optional local issuer account for an immediately usable XAMPP demo.
        $adminEmail = strtolower(trim((string)envv('LOCAL_ADMIN_EMAIL', '')));
        $adminPassword = (string)envv('LOCAL_ADMIN_PASSWORD', '');
        if ($adminEmail !== '' && $adminPassword !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) && strlen($adminPassword) >= 16) {
            $admin = $pdo->prepare("INSERT INTO users(email,password_hash,role,email_verified_at) VALUES(?,?,'admin',UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE role='admin',email_verified_at=COALESCE(email_verified_at,UTC_TIMESTAMP())");
            $admin->execute([$adminEmail, password_hash($adminPassword, PASSWORD_DEFAULT)]);
        }
    }
} catch (PDOException $e) {
    throw new RuntimeException('Cannot connect to MySQL. Start MySQL in XAMPP and check DB_HOST, DB_NAME, DB_USER, and DB_PASSWORD in .env.', 0, $e);
}
