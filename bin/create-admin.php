<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
$dsn=sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',$_ENV['DB_HOST']??'127.0.0.1',$_ENV['DB_PORT']??'3306',$_ENV['DB_NAME']??'id_cards');
$db=new PDO($dsn,$_ENV['DB_USER']??'',$_ENV['DB_PASSWORD']??'', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$email=strtolower(trim($argv[1]??''));
$password=$argv[2]??'';
if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<16){fwrite(STDERR,'Usage: php bin/create-admin.php admin@example.com <16+ character password>'.PHP_EOL);exit(1);}
$q=$db->prepare("INSERT INTO users(email,password_hash,role,email_verified_at) VALUES(?,?,'admin',UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE role='admin',email_verified_at=COALESCE(email_verified_at,UTC_TIMESTAMP())");
$q->execute([$email,password_hash($password,PASSWORD_DEFAULT)]);
echo 'Admin account ready for '.$email.PHP_EOL;
