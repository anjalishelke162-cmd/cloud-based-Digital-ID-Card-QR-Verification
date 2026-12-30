<?php
declare(strict_types=1);
function envv(string $key, ?string $default=null): ?string { return $_ENV[$key] ?? $_SERVER[$key] ?? $default; }
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path=''): string { return rtrim((string)envv('APP_URL','http://localhost:8000'), '/') . '/' . ltrim($path,'/'); }
function redirect(string $path): never { header('Location: '.url($path)); exit; }
function csrf(): string { if (empty($_SESSION['_csrf'])) $_SESSION['_csrf']=bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function check_csrf(): void { if (!hash_equals(csrf(), (string)($_POST['_csrf']??''))) { http_response_code(419); exit('Session expired. Please go back and try again.'); } }
function flash(string $message, string $kind='success'): void { $_SESSION['_flash']=['message'=>$message,'kind'=>$kind]; }
function current_user(PDO $db): ?array { if (empty($_SESSION['uid'])) return null; $q=$db->prepare('SELECT id,email,role,email_verified_at FROM users WHERE id=?'); $q->execute([$_SESSION['uid']]); return $q->fetch() ?: null; }
function require_login(PDO $db, bool $admin=false): array { $u=current_user($db); if(!$u) redirect('login'); if($admin && $u['role']!=='admin'){http_response_code(403);exit('Forbidden');} return $u; }
function page(string $title, string $body, ?array $user=null): void {
 $flash=$_SESSION['_flash']??null; unset($_SESSION['_flash']);
 ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title><?=e($title)?> · <?=e(envv('APP_NAME','CardVerify'))?></title><link rel="stylesheet" href="<?=e(url('assets/app.css'))?>"></head><body><header class="top"><a class="brand" href="<?=e(url($user?'dashboard':'/'))?>">CARD<span>VERIFY</span></a><nav><?php if($user):?><a href="<?=e(url('dashboard'))?>">Dashboard</a><?php if($user['role']==='admin'):?><a href="<?=e(url('admin'))?>">Admin</a><a href="<?=e(url('student-cards'))?>">Student Cards</a><?php endif;?><form method="post" action="<?=e(url('logout'))?>"><input type="hidden" name="_csrf" value="<?=e(csrf())?>"><button class="link">Log out</button></form><?php else:?><a href="<?=e(url('login'))?>">Sign in</a><a class="nav-cta" href="<?=e(url('register'))?>">Create account</a><?php endif;?></nav></header><main class="wrap"><?php if($flash):?><div class="notice <?=e($flash['kind'])?>"><?=e($flash['message'])?></div><?php endif;?><?=$body?></main><footer>Secure identity, made simple · <?=date('Y')?></footer><script src="<?=e(url('assets/app.js'))?>" defer></script></body></html><?php
}
function token_hash(string $token): string { return hash('sha256',$token); }
function issue_token(PDO $db,int $uid,string $purpose,int $minutes=60): string { $raw=bin2hex(random_bytes(32)); $q=$db->prepare('INSERT INTO action_tokens(user_id,purpose,token_hash,expires_at) VALUES(?,?,?,DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? MINUTE))'); $q->execute([$uid,$purpose,token_hash($raw),$minutes]); return $raw; }
function rate_limit(string $key,int $max,int $window): bool { $now=time(); $_SESSION['_limits'][$key]=array_values(array_filter($_SESSION['_limits'][$key]??[],fn($t)=>$t>$now-$window)); if(count($_SESSION['_limits'][$key]) >= $max) return false; $_SESSION['_limits'][$key][]=$now; return true; }
function store_photo(array $file): ?string {
 if(($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
 if($file['error']!==UPLOAD_ERR_OK || $file['size']>3*1024*1024) throw new RuntimeException('Photo must be a valid image under 3 MB.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
 if(!$ext || !@getimagesize($file['tmp_name'])) throw new RuntimeException('Upload a JPEG, PNG, or WebP image.');
 $name=bin2hex(random_bytes(20)).'.'.$ext; $dir=dirname(__DIR__).'/storage/uploads'; if(!is_dir($dir)) mkdir($dir,0700,true);
 if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) throw new RuntimeException('Could not save uploaded photo.'); return $name;
}

// Student Card Functions
function store_student_photo(array $file): ?string {
 if(($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
 if($file['error']!==UPLOAD_ERR_OK || $file['size']>3*1024*1024) throw new RuntimeException('Photo must be a valid image under 3 MB.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
 if(!$ext || !@getimagesize($file['tmp_name'])) throw new RuntimeException('Upload a JPEG, PNG, or WebP image.');
 $name=bin2hex(random_bytes(20)).'.'.$ext; $dir=dirname(__DIR__).'/storage/uploads'; if(!is_dir($dir)) mkdir($dir,0700,true);
 if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) throw new RuntimeException('Could not save uploaded photo.'); return $name;
}

function generate_student_card_number(): string {
 return 'SID-'.strtoupper(bin2hex(random_bytes(6)));
}

function generate_student_verification_hash(PDO $pdo, string $cardNumber): string {
 $appKey = (string)envv('APP_KEY', '');
 return token_hash(hash_hmac('sha256', $cardNumber, $appKey));
}

function student_card_url(string $cardNumber): string {
 $appKey = (string)envv('APP_KEY', '');
 return url('student-card-verify/' . hash_hmac('sha256', $cardNumber, $appKey));
}

function student_qr_code(string $cardNumber): string {
 try {
  $url = student_card_url($cardNumber);
  return Endroid\QrCode\Builder\Builder::create()
   ->writer(new Endroid\QrCode\Writer\SvgWriter())
   ->data($url)
   ->size(120)
   ->margin(10)
   ->build()
   ->getDataUri();
 } catch (Throwable $e) {
  error_log('QR rendering failed: ' . $e->getMessage());
  return '';
 }
}