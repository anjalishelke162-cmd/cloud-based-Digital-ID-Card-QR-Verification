<?php
declare(strict_types=1);
try { require dirname(__DIR__).'/app/bootstrap.php'; }
catch(Throwable $e){
    error_log('Application setup failed: '.$e->getMessage());
    http_response_code(500);
    $environment = (string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'local');
    $message = $environment === 'production'
        ? 'Application setup is incomplete. Check the server error log.'
        : $e->getMessage();
    exit('<!doctype html><meta charset="utf-8"><title>Setup required</title><main style="font:16px system-ui;max-width:760px;margin:10vh auto;padding:24px"><h1>Application setup required</h1><p>'.htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</p></main>');
}
$user=current_user($pdo); $path=trim(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)??'/','/'); $base=trim(dirname($_SERVER['SCRIPT_NAME']),'/'); if($base && str_starts_with($path,$base)) $path=trim(substr($path,strlen($base)),'/');
$method=$_SERVER['REQUEST_METHOD'];
$form=function(string $action,string $contents,string $attrs=''): string { return '<form method="post" action="'.e(url($action)).'" '.$attrs.'><input type="hidden" name="_csrf" value="'.e(csrf()).'">'.$contents.'</form>'; };
$input=function(string $name,string $label,string $type='text',bool $required=false,string $value=''): string { return '<label>'.e($label).'<input type="'.e($type).'" name="'.e($name).'" value="'.e($value).'" '.($required?'required':'').'></label>'; };
try {
 if($path==='' || $path==='home') { $body='<section class="hero"><div><div class="eyebrow">DIGITAL IDENTITY, VERIFIED</div><h1>One card.<br><em>Trusted everywhere.</em></h1><p>Create a secure digital identity card with a QR code anyone can verify in seconds.</p><div class="actions"><a class="button" href="'.e(url($user?'dashboard':'register')).'">'.($user?'Open dashboard':'Get started').'</a><a class="button secondary" href="'.e(url('verify-demo')).'">See how verification works</a></div></div><div class="hero-art"><div class="id-card"><div class="card-top">CV <span>IDENTITY PASS</span></div><div class="avatar">ID</div><div class="fake-name">YOUR NAME</div><div class="fake-org">MEMBER · ORGANIZATION</div><div class="fake-code">▦</div><small>SECURE · VERIFIED · YOURS</small></div><div class="orbit orbit-a"></div><div class="orbit orbit-b"></div></div></section><section class="stats"><div><b>PRIVATE BY DESIGN</b><span>Only approved details appear publicly</span></div><div><b>INSTANT CHECKS</b><span>Scan a QR code to confirm card status</span></div><div><b>MADE FOR PEOPLE</b><span>Manage your card from any device</span></div></section>'; page('Digital identity, verified',$body,$user); }
 elseif($path==='register' && $method==='GET') { $body='<div class="auth card-panel"><div class="eyebrow">START YOUR IDENTITY</div><h1>Create account</h1><p>Set up your secure CardVerify account.</p>'.$form('register',$input('email','Email address','email',true).$input('password','Password (12+ characters)','password',true).'<button class="button full">Create account</button>','class="stack"').'<p class="muted">Already registered? <a href="'.e(url('login')).'">Sign in</a></p></div>'; page('Create account',$body); }
 elseif($path==='register' && $method==='POST') { check_csrf(); if(!rate_limit('register',5,3600)) throw new RuntimeException('Too many attempts. Please try again later.'); $email=strtolower(trim($_POST['email']??'')); $pass=(string)($_POST['password']??''); if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pass)<12) throw new RuntimeException('Enter a valid email and password of at least 12 characters.'); $localMailOff=envv('APP_ENV','production')==='local'&&!envv('MAIL_HOST'); $sql=$localMailOff?'INSERT INTO users(email,password_hash,email_verified_at) VALUES(?,?,UTC_TIMESTAMP())':'INSERT INTO users(email,password_hash) VALUES(?,?)'; $q=$pdo->prepare($sql); try{$q->execute([$email,password_hash($pass,PASSWORD_DEFAULT)]);}catch(PDOException $e){throw new RuntimeException('That email address is already registered.');} if($localMailOff){flash('Account created. Email verification is automatically enabled for this local XAMPP demo. Sign in to continue.');}else{$uid=(int)$pdo->lastInsertId();$raw=issue_token($pdo,$uid,'verify_email',1440);$sent=send_mail($email,'Verify your email',email_template('Verify your email','Please confirm your email to continue.','Verify email',url('verify-email?token='.$raw)));flash($sent?'Account created. Check your email for the verification link.':'Account created. Mail is not configured yet; ask the site administrator to resend verification.',$sent?'success':'error');} redirect('login'); }
 elseif($path==='login' && $method==='GET') { $body='<div class="auth card-panel"><div class="eyebrow">WELCOME BACK</div><h1>Sign in</h1><p>Pick up where you left off.</p>'.$form('login',$input('email','Email address','email',true).$input('password','Password','password',true).'<button class="button full">Sign in</button>','class="stack"').'<div class="row-between"><a href="'.e(url('forgot-password')).'">Forgot password?</a><a href="'.e(url('register')).'">Create account</a></div></div>'; page('Sign in',$body); }
 elseif($path==='login' && $method==='POST') { check_csrf(); if(!rate_limit('login',8,900)) throw new RuntimeException('Too many login attempts. Wait 15 minutes and try again.'); $q=$pdo->prepare('SELECT id,password_hash FROM users WHERE email=?');$q->execute([strtolower(trim($_POST['email']??''))]);$u=$q->fetch(); if(!$u||!password_verify((string)($_POST['password']??''),$u['password_hash'])) throw new RuntimeException('Email or password is incorrect.'); session_regenerate_id(true);$_SESSION['uid']=$u['id'];redirect('dashboard'); }
 elseif($path==='logout' && $method==='POST') {check_csrf();$_SESSION=[];session_regenerate_id(true);flash('You have signed out.');redirect('login');}
 elseif($path==='verify-email' && $method==='GET') { $token=(string)($_GET['token']??''); if(strlen($token)!==64) throw new RuntimeException('This verification link is invalid or expired.');$pdo->beginTransaction();$q=$pdo->prepare("SELECT id,user_id FROM action_tokens WHERE token_hash=? AND purpose='verify_email' AND used_at IS NULL AND expires_at>UTC_TIMESTAMP() FOR UPDATE");$q->execute([token_hash($token)]);$t=$q->fetch();if(!$t){$pdo->rollBack();throw new RuntimeException('This verification link is invalid or expired.');}$pdo->prepare('UPDATE action_tokens SET used_at=UTC_TIMESTAMP() WHERE id=?')->execute([$t['id']]);$pdo->prepare('UPDATE users SET email_verified_at=UTC_TIMESTAMP() WHERE id=?')->execute([$t['user_id']]);$pdo->commit();$q=$pdo->prepare('SELECT id,email FROM users WHERE id=?');$q->execute([$t['user_id']]);$u=$q->fetch();send_mail($u['email'],'Welcome to CardVerify',email_template('Your email is verified','Your account is ready. Submit your card details to get started.','Open dashboard',url('dashboard')));flash('Email verified. You can now submit your ID details.');redirect('login'); }
 elseif($path==='forgot-password' && $method==='GET') { $body='<div class="auth card-panel"><div class="eyebrow">ACCOUNT RECOVERY</div><h1>Reset password</h1><p>If the account exists, we will send a reset link.</p>'.$form('forgot-password',$input('email','Email address','email',true).'<button class="button full">Send reset link</button>','class="stack"').'</div>';page('Reset password',$body); }
 elseif($path==='forgot-password' && $method==='POST') {check_csrf();if(!rate_limit('forgot',4,3600))throw new RuntimeException('Please wait before requesting another reset.');$q=$pdo->prepare('SELECT id,email FROM users WHERE email=?');$q->execute([strtolower(trim($_POST['email']??''))]);if($u=$q->fetch()){$raw=issue_token($pdo,(int)$u['id'],'reset_password',30);send_mail($u['email'],'Reset your password',email_template('Reset your password','Use this link within 30 minutes to choose a new password.','Reset password',url('reset-password?token='.$raw)));}flash('If that email is registered, a reset link is on its way.');redirect('login');}
 elseif($path==='reset-password' && $method==='GET') { $token=(string)($_GET['token']??'');$body='<div class="auth card-panel"><div class="eyebrow">ACCOUNT RECOVERY</div><h1>Choose a new password</h1>'.$form('reset-password','<input type="hidden" name="token" value="'.e($token).'">'.$input('password','New password (12+ characters)','password',true).'<button class="button full">Update password</button>','class="stack"').'</div>';page('Choose a new password',$body); }
 elseif($path==='reset-password' && $method==='POST') {check_csrf();$token=(string)($_POST['token']??'');$pass=(string)($_POST['password']??'');if(strlen($pass)<12)throw new RuntimeException('Password must contain at least 12 characters.');$pdo->beginTransaction();$q=$pdo->prepare("SELECT id,user_id FROM action_tokens WHERE token_hash=? AND purpose='reset_password' AND used_at IS NULL AND expires_at>UTC_TIMESTAMP() FOR UPDATE");$q->execute([token_hash($token)]);$t=$q->fetch();if(!$t){$pdo->rollBack();throw new RuntimeException('This reset link is invalid or expired.');}$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pass,PASSWORD_DEFAULT),$t['user_id']]);$pdo->prepare('UPDATE action_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND purpose=? AND used_at IS NULL')->execute([$t['user_id'],'reset_password']);$pdo->commit();flash('Password updated. Please sign in.');redirect('login');}
 elseif($path==='dashboard') { $u=require_login($pdo);$q=$pdo->prepare('SELECT c.*,t.name type_name FROM cards c JOIN card_types t ON t.id=c.card_type_id WHERE c.user_id=? ORDER BY c.id DESC LIMIT 1');$q->execute([$u['id']]);$card=$q->fetch();$body='<div class="dash-head"><div><div class="eyebrow">YOUR SPACE</div><h1>Dashboard</h1><p>'.e($u['email']).'</p></div>'.($card?'<a class="button" href="'.e(url('card')).'">View my card</a>':'').'</div>';if(!$u['email_verified_at'])$body.='<div class="notice error">Your email is not verified. Check your inbox before submitting card details.</div>';if($card){$body.='<div class="dashboard-grid"><section class="card-panel"><div class="card-label">YOUR CARD</div><h2>'.e($card['card_number']).'</h2><span class="badge '.e($card['status']).'">'.e(ucfirst($card['status'])).'</span><p>Card type · '.e($card['type_name']).'</p><p>Issued · '.e($card['issued_at']??'Pending approval').'</p><a href="'.e(url('card')).'">View or print card →</a></section><section class="card-panel"><div class="card-label">ACCOUNT</div><h2>Keep your details current</h2><p>Profile updates create a fresh verification token, so old cards cannot be reused.</p><a href="'.e(url('details')).'">Update card details →</a></section></div>';}else{$body.='<section class="card-panel"><div class="eyebrow">FIRST, YOUR DETAILS</div><h2>Request your ID card</h2><p>Choose a card type and add the details shown on your card.</p><a class="button" href="'.e(url('details')).'">Enter card details</a></section>';}page('Dashboard',$body,$u); }
 elseif($path==='details' && $method==='GET') {
  $u=require_login($pdo);
  if(!$u['email_verified_at'])throw new RuntimeException('Verify your email before submitting card details.');
  $types=$pdo->query('SELECT * FROM card_types WHERE active=1')->fetchAll();
  if(!$types)throw new RuntimeException('No active card types are configured.');
  $type=$types[0];
  $fields=json_decode($type['fields_json'],true)?:[];
  // Build year options for academic year field
  $cy=(int)date('Y'); $yearOpts='';
  for($y=$cy-1;$y<=$cy+3;$y++) $yearOpts.='<option value="'.e($y.'-'.($y+1)).'">'.e($y.'-'.($y+1)).'</option>';
  $formFields='<label>Card type<select name="card_type_id" required>'.implode('',array_map(fn($t)=>'<option value="'.e($t['id']).'">'.e($t['name']).'</option>',$types)).'</select></label>';
  foreach($fields as $f){
    $ftype=($f['type']??'text')==='textarea'?'text':($f['type']??'text');
    if($f['key']==='year'){
      $formFields.='<label>'.e($f['label']).'<select name="fields[year]" '.((bool)$f['required']?'required':'').'><option value="">Select year</option>'.$yearOpts.'</select></label>';
    } else {
      $formFields.=$input('fields['.$f['key'].']',$f['label'],$ftype,(bool)$f['required']);
    }
  }
  $formFields.='<label>Photo (JPEG, PNG, WebP · max 3 MB)<input name="photo" type="file" accept="image/jpeg,image/png,image/webp"></label>';
  $formFields.='<button class="button">Save application</button>';
  $body='<div class="dash-head"><div><div class="eyebrow">STUDENT ID APPLICATION</div><h1>Your details</h1><p>Fill in your student information to generate your ID card.</p></div></div>'.$form('details',$formFields,'class="card-panel stack" enctype="multipart/form-data"');
  page('Your details',$body,$u);
 }
 elseif($path==='details' && $method==='POST') { $u=require_login($pdo);check_csrf();if(!$u['email_verified_at'])throw new RuntimeException('Verify your email before submitting card details.');$q=$pdo->prepare('SELECT * FROM card_types WHERE id=? AND active=1');$q->execute([(int)($_POST['card_type_id']??0)]);$type=$q->fetch();if(!$type)throw new RuntimeException('Choose a valid card type.');$schema=json_decode($type['fields_json'],true)?:[];$data=[];foreach($schema as $f){$v=trim((string)($_POST['fields'][$f['key']]??''));if(($f['required']??false)&&$v==='')throw new RuntimeException($f['label'].' is required.');if(strlen($v)>500)throw new RuntimeException($f['label'].' is too long.');$data[$f['key']]=$v;}$photo=store_photo($_FILES['photo']??[]);$number='CV-'.strtoupper(bin2hex(random_bytes(5)));$pdo->prepare("UPDATE cards SET status='revoked' WHERE user_id=? AND status IN ('active','pending','suspended')")->execute([$u['id']]);$q=$pdo->prepare('INSERT INTO cards(user_id,card_type_id,card_number,verification_hash,fields_json,photo_path,status) VALUES(?,?,?,?,?,?,?)');$q->execute([$u['id'],$type['id'],$number,bin2hex(random_bytes(32)),json_encode($data,JSON_THROW_ON_ERROR),$photo,'pending']);$id=(int)$pdo->lastInsertId();$raw=hash_hmac('sha256',$number,(string)envv('APP_KEY',''));$pdo->prepare('UPDATE cards SET verification_hash=? WHERE id=?')->execute([token_hash($raw),$id]);flash('Your application was submitted and is pending admin review.');redirect('dashboard'); }
 elseif($path==='card') {
  $u=require_login($pdo);
  $q=$pdo->prepare('SELECT c.*,t.name type_name,t.fields_json type_fields FROM cards c JOIN card_types t ON t.id=c.card_type_id WHERE c.user_id=? ORDER BY c.id DESC LIMIT 1');
  $q->execute([$u['id']]);
  $card=$q->fetch();
  if(!$card)throw new RuntimeException('You do not have a card yet.');
  $schema=json_decode($card['type_fields'],true)?:[];
  $data=json_decode($card['fields_json'],true)?:[];
  // Smart extraction — maps old keys (organization/role) to new display fields (roll_no/course)
  $fullName = $data['full_name']    ?? '';
  $rollNo   = $data['roll_no']      ?? $data['organization'] ?? '';
  $course   = $data['course']       ?? $data['role']         ?? '';
  $year     = $data['year']         ?? '';
  // Detect old-schema card — all student fields blank means data was saved under old keys
  $needsResubmit = ($rollNo==='' && $course==='' && $year==='');
  $qr='';
  try {
    $raw=hash_hmac('sha256',$card['card_number'],(string)envv('APP_KEY',''));
    $qr=Endroid\QrCode\Builder\Builder::create()
      ->writer(new Endroid\QrCode\Writer\SvgWriter())
      ->data(url('verify/'.$raw))
      ->size(300)->margin(4)->build()->getDataUri();
  } catch(Throwable $e){ error_log('QR: '.$e->getMessage()); }
  ob_start();
?>
<style>
.svims-wrap{max-width:900px;margin:0 auto 30px}
.svims-toolbar{display:flex;gap:12px;justify-content:center;margin-bottom:22px}
.svims-toolbar .button{box-shadow:none}
.svims-card{position:relative;width:100%;aspect-ratio:3/2;background:#fff;border:14px solid #A00048;border-radius:52px;overflow:hidden;font-family:Arial,sans-serif;box-shadow:0 12px 40px rgba(160,0,72,.18);}
.svims-header{position:absolute;top:0;left:0;right:0;height:27%;background:#fff;display:flex;align-items:center;padding:0 3%;box-sizing:border-box;}
.svims-logo-col{flex:0 0 22%;display:flex;align-items:center;justify-content:center;padding-right:2%;border-right:3px solid #A00048;height:70%;}
.svims-logo-col img{max-width:100%;max-height:100%;object-fit:contain;}
.svims-logo-placeholder{width:65%;aspect-ratio:1;border-radius:50%;background:#A00048;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:900;font-size:1.8vw;letter-spacing:.05em;}
.svims-title-col{flex:1;padding-left:2.5%;text-align:center;}
.svims-mission{font-size:1.6vw;font-weight:700;color:#A00048;letter-spacing:.08em;margin:0 0 .3em;text-transform:uppercase;}
.svims-institute{font-size:2vw;font-weight:900;color:#10265B;letter-spacing:.03em;line-height:1.25;margin:0 0 .3em;text-transform:uppercase;}
.svims-address{font-size:1.1vw;color:#10265B;margin:0;font-weight:600;}
.svims-header-wave{position:absolute;top:calc(27% - 1px);left:0;right:0;height:7%;overflow:hidden;}
.svims-header-wave svg{width:100%;height:100%;display:block;}
.svims-body{position:absolute;top:34%;left:0;right:0;bottom:22%;display:flex;align-items:center;padding:2% 3%;box-sizing:border-box;gap:3%;}
.svims-photo{flex:0 0 24%;height:100%;border:5px solid #A00048;border-radius:14px;overflow:hidden;background:#f0f0f0;display:flex;align-items:center;justify-content:center;}
.svims-photo img{width:100%;height:100%;object-fit:cover;display:block;}
.svims-photo-placeholder{color:#A00048;font-weight:700;font-size:1vw;text-align:center;}
.svims-details{flex:1;display:flex;flex-direction:column;justify-content:center;gap:1.6vw;}
.svims-row{display:flex;align-items:center;gap:1vw;}
.svims-label{background:#A00048;color:#fff;font-weight:700;font-size:1.3vw;padding:.4em 1.3em;border-radius:50px;white-space:nowrap;min-width:8vw;text-align:center;}
.svims-colon{color:#A00048;font-weight:900;font-size:1.6vw;flex-shrink:0;}
.svims-value{color:#10265B;font-weight:700;font-size:1.5vw;text-transform:uppercase;}
.svims-qr{flex:0 0 auto;width:24%;aspect-ratio:1;border:5px solid #A00048;border-radius:12px;background:#fff;display:flex;align-items:center;justify-content:center;padding:1.5%;box-sizing:border-box;align-self:flex-end;overflow:hidden;}
.svims-qr img,.svims-qr svg{width:100%;height:100%;object-fit:contain;display:block;max-width:100%;max-height:100%;}
.svims-footer{position:absolute;bottom:0;left:0;right:0;height:22%;overflow:hidden;}
.svims-footer svg{position:absolute;bottom:0;left:0;width:100%;display:block;}
@media print{
  body,main,.wrap,header.top,footer,.notice{all:unset!important;}
  .svims-wrap{max-width:none;margin:0;padding:0;}
  .svims-toolbar{display:none!important;}
  .svims-card{width:100vw!important;height:calc(100vw*(2/3))!important;border-radius:0!important;border-width:10px!important;-webkit-print-color-adjust:exact;print-color-adjust:exact;}
  @page{size:landscape;margin:0;}
}
</style>
<div class="svims-wrap">
  <div class="svims-toolbar">
    <a class="button secondary" href="<?=e(url('dashboard'))?>">&#8592; Dashboard</a>
    <button class="button" onclick="window.print()">Print / Save PDF</button>
  </div>
  <?php if($needsResubmit): ?>
  <div class="notice error" style="max-width:900px;margin:0 auto 16px;">
    <strong>Your card details need updating.</strong>
    The form fields have changed. Please <a href="<?=e(url('details'))?>"><strong>re-submit your details</strong></a>
    with your Roll No., Course, and Academic Year — then your card will display correctly.
  </div>
  <?php endif; ?>
  <div class="svims-card">
    <div class="svims-header">
      <div class="svims-logo-col">
        <img src="<?=e(url('assets/logo.png'))?>" alt="SVIMS Logo">
      </div>
      <div class="svims-title-col">
        <p class="svims-mission">SADHU VASWANI MISSION'S</p>
        <p class="svims-institute">SADHU VASWANI INSTITUTE OF<br>MANAGEMENT STUDIES FOR GIRLS</p>
        <p class="svims-address">6, KOREGAON ROAD, PUNE-411001</p>
      </div>
    </div>
    <div class="svims-header-wave">
      <svg viewBox="0 0 1000 60" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,0 L0,30 Q125,60 250,30 Q375,0 500,30 Q625,60 750,30 Q875,0 1000,30 L1000,0 Z" fill="#A00048"/>
      </svg>
    </div>
    <div class="svims-body">
      <div class="svims-photo">
        <?php if(!empty($card['photo_path'])): ?>
          <img src="<?=e(url('photo/'.$card['id']))?>" alt="Photo">
        <?php else: ?>
          <div class="svims-photo-placeholder">NO<br>PHOTO</div>
        <?php endif; ?>
      </div>
      <div class="svims-details">
        <div class="svims-row"><span class="svims-label">Name</span><span class="svims-colon">:</span><span class="svims-value"><?=e(strtoupper($fullName))?></span></div>
        <div class="svims-row"><span class="svims-label">Roll No.</span><span class="svims-colon">:</span><span class="svims-value"><?=e($rollNo)?></span></div>
        <div class="svims-row"><span class="svims-label">Course</span><span class="svims-colon">:</span><span class="svims-value"><?=e(strtoupper($course))?></span></div>
        <div class="svims-row"><span class="svims-label">Year</span><span class="svims-colon">:</span><span class="svims-value"><?=e($year)?></span></div>
      </div>
      <div class="svims-qr">
        <?php if($qr): ?><img src="<?=e($qr)?>" alt="QR"><?php else: ?><span style="font-size:.7vw;color:#A00048;text-align:center">Active card<br>only</span><?php endif; ?>
      </div>
    </div>
    <div class="svims-footer">
      <svg viewBox="0 0 1000 80" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg" style="bottom:28%;height:55%;">
        <path d="M0,80 L0,50 Q125,10 250,45 Q375,80 500,45 Q625,10 750,45 Q875,80 1000,45 L1000,80 Z" fill="#E88CC4"/>
      </svg>
      <svg viewBox="0 0 1000 80" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg" style="bottom:0;height:45%;">
        <path d="M0,80 L0,55 Q125,20 250,50 Q375,80 500,50 Q625,20 750,50 Q875,80 1000,50 L1000,80 Z" fill="#A00048"/>
      </svg>
    </div>
  </div>
</div>
<?php
  $body=ob_get_clean();
  page('Your ID card',$body,$u);
 }
 elseif(preg_match('#^verify/([a-f0-9]{64})$#',$path,$m)) { if(!rate_limit('verify',60,60))throw new RuntimeException('Verification requests are temporarily limited.');$q=$pdo->prepare('SELECT c.*,u.email_verified_at,t.fields_json type_fields FROM cards c JOIN users u ON u.id=c.user_id JOIN card_types t ON t.id=c.card_type_id WHERE c.verification_hash=?');$q->execute([token_hash($m[1])]);$c=$q->fetch();$valid=$c&&$c['status']==='active'&&$c['email_verified_at']&&(!$c['expires_at']||strtotime($c['expires_at'])>time());if($c){$pdo->prepare('INSERT INTO verification_events(card_id,outcome) VALUES(?,?)')->execute([$c['id'],$valid?'valid':'invalid']);}$rows='';if($c){$schema=json_decode($c['type_fields'],true)?:[];$data=json_decode($c['fields_json'],true)?:[];foreach($schema as $f)if(($f['public']??false)&&!empty($data[$f['key']]))$rows.='<div class="verify-field"><span>'.e($f['label']).'</span><b>'.e($data[$f['key']]).'</b></div>';}$body='<div class="verify-wrap"><div class="verify-mark '.($valid?'ok':'no').'">'.($valid?'✓':'!').'</div><div class="eyebrow">CARD VERIFICATION</div><h1>'.($valid?'Valid identity card':'Card not valid').'</h1><p class="verify-status">'.($c?'Status: '.e(ucfirst($c['status'])):'This verification code was not found.').'</p>'.($valid?'<div class="verify-info">'.$rows.'<div class="verify-field"><span>Card number</span><b>'.e($c['card_number']).'</b></div>'.($c['issued_at']?'<div class="verify-field"><span>Issued</span><b>'.e(date('d M Y',strtotime($c['issued_at']))).'</b></div>':'').'</div>':'<p>Contact the issuing organization if you believe this is an error.</p>').'<p class="muted">This check confirms current issuer status. No email or private account information is shown.</p></div>';page('Verify a card',$body); }
 elseif($path==='verify-demo') { $body='<div class="auth card-panel"><div class="eyebrow">HOW IT WORKS</div><h1>Private data stays private.</h1><p>Each card QR code carries only a random verification token. Scanning it checks whether the card is active and its owner has verified their email. The issuer controls which submitted fields are public.</p><a class="button" href="'.e(url('register')).'">Create your card</a></div>';page('How verification works',$body); }
 elseif(preg_match('#^photo/(\d+)$#',$path,$m)) { $u=require_login($pdo);$q=$pdo->prepare('SELECT photo_path FROM cards WHERE id=? AND (user_id=? OR ?=1)');$q->execute([(int)$m[1],$u['id'],$u['role']==='admin'?1:0]);$c=$q->fetch();if(!$c||!$c['photo_path']){http_response_code(404);exit;}$file=dirname(__DIR__).'/storage/uploads/'.$c['photo_path'];$mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);header('Content-Type: '.$mime);header('X-Content-Type-Options: nosniff');readfile($file);exit; }
 elseif(preg_match('#^student-photo/(\d+)$#',$path,$m)) { $u=require_login($pdo);$q=$pdo->prepare('SELECT photo_path FROM students WHERE id=?');$q->execute([(int)$m[1]]);$c=$q->fetch();if(!$c||!$c['photo_path']){http_response_code(404);exit;}$file=dirname(__DIR__).'/storage/uploads/'.$c['photo_path'];$mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);header('Content-Type: '.$mime);header('X-Content-Type-Options: nosniff');readfile($file);exit; }
 elseif($path==='admin') { $u=require_login($pdo,true);$cards=$pdo->query('SELECT c.id,c.card_number,c.status,c.created_at,u.email,t.name type_name FROM cards c JOIN users u ON u.id=c.user_id JOIN card_types t ON t.id=c.card_type_id ORDER BY c.created_at DESC')->fetchAll();$rows='';foreach($cards as $c){$rows.='<tr><td>'.e($c['card_number']).'</td><td>'.e($c['email']).'</td><td>'.e($c['type_name']).'</td><td><span class="badge '.e($c['status']).'">'.e($c['status']).'</span></td><td>'.$form('admin/status','<input type="hidden" name="id" value="'.e($c['id']).'"><select name="status"><option>pending</option><option>active</option><option>suspended</option><option>revoked</option></select><button class="tiny-button">Update</button>').'</td><td><a href="'.e(url('admin/photo/'.$c['id'])).'">Review photo</a></td></tr>';}$body='<div class="dash-head"><div><div class="eyebrow">ISSUER CONSOLE</div><h1>Card management</h1><p>Review applications and manage current card status.</p></div><a class="button" href="'.e(url('admin/types')).'">Manage card types</a></div><section class="card-panel table-scroll"><table><thead><tr><th>Card</th><th>Account</th><th>Type</th><th>Status</th><th>Change status</th><th>Photo</th></tr></thead><tbody>'.$rows.'</tbody></table></section>';page('Admin',$body,$u); }
 elseif($path==='admin/types' && $method==='GET') { $u=require_login($pdo,true);$types=$pdo->query('SELECT * FROM card_types ORDER BY id')->fetchAll();$body='<div class="dash-head"><div><div class="eyebrow">ISSUER SETTINGS</div><h1>Card types</h1><p>Edit the field schema for each card type as JSON.</p></div><a href="'.e(url('admin')).'">← Admin</a></div>';foreach($types as $t){$json=json_encode(json_decode($t['fields_json'],true),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);$body.='<section class="card-panel"><h2>'.e($t['name']).'</h2>'.$form('admin/types','<input type="hidden" name="id" value="'.e($t['id']).'"><label>Type name<input name="name" required maxlength="100" value="'.e($t['name']).'"></label><label>Fields JSON<textarea name="fields_json" required rows="12">'.e($json).'</textarea></label><label class="check"><input type="checkbox" name="active" value="1" '.($t['active']?'checked':'').'> Available for new applications</label><button class="button">Save card type</button>','class="stack"').'</section>';}$body.='<p class="muted">Each field uses key, label, type, required, card, and public. Public fields appear on the verification page.</p>';page('Card types',$body,$u); }
 elseif($path==='admin/types' && $method==='POST') { $u=require_login($pdo,true);check_csrf();$name=trim((string)($_POST['name']??''));$fields=json_decode((string)($_POST['fields_json']??''),true);if($name===''||strlen($name)>100||!is_array($fields)||array_values($fields)!==$fields||count($fields)>30)throw new RuntimeException('Enter a valid name and a JSON list of at most 30 fields.');$seen=[];foreach($fields as &$f){if(!is_array($f)||!preg_match('/^[a-z][a-z0-9_]{0,39}$/',(string)($f['key']??''))||!isset($f['label'])||strlen((string)$f['label'])>100||isset($seen[$f['key']]))throw new RuntimeException('Each field needs a unique safe key and a label (max 100 characters).');$seen[$f['key']]=true;$f['required']=(bool)($f['required']??false);$f['card']=(bool)($f['card']??false);$f['public']=(bool)($f['public']??false);$f['type']=in_array($f['type']??'text',['text','email','tel','textarea'],true)?$f['type']:'text';}unset($f);$pdo->prepare('UPDATE card_types SET name=?,fields_json=?,active=? WHERE id=?')->execute([$name,json_encode($fields,JSON_THROW_ON_ERROR),isset($_POST['active'])?1:0,(int)($_POST['id']??0)]);flash('Card type saved.');redirect('admin/types'); }
 elseif($path==='admin/status'&&$method==='POST') {$u=require_login($pdo,true);check_csrf();$status=(string)($_POST['status']??'');if(!in_array($status,['pending','active','suspended','revoked'],true))throw new RuntimeException('Choose a valid status.');$q=$pdo->prepare('SELECT c.id,c.user_id,c.card_number,u.email FROM cards c JOIN users u ON u.id=c.user_id WHERE c.id=?');$q->execute([(int)($_POST['id']??0)]);$target=$q->fetch();if(!$target)throw new RuntimeException('Card not found.');$pdo->prepare('UPDATE cards SET status=?, issued_at=CASE WHEN ?=? AND issued_at IS NULL THEN UTC_TIMESTAMP() ELSE issued_at END WHERE id=?')->execute([$status,$status,'active',$target['id']]);if($status==='active')send_mail($target['email'],'Your ID card is ready',email_template('Your ID card is ready','Your card has been approved. You can view or print it from your account.','View my card',url('card')));flash('Card status updated.');redirect('admin');}
 elseif(preg_match('#^admin/photo/(\d+)$#',$path,$m)) { $u=require_login($pdo,true);$q=$pdo->prepare('SELECT * FROM cards WHERE id=?');$q->execute([(int)$m[1]]);$c=$q->fetch();if(!$c)throw new RuntimeException('Card not found.');$data=json_decode($c['fields_json'],true)?:[];$body='<div class="dash-head"><div><div class="eyebrow">APPLICATION REVIEW</div><h1>'.e($c['card_number']).'</h1><p>Status · '.e($c['status']).'</p></div><a href="'.e(url('admin')).'">← Admin</a></div>'.($c['photo_path']?'<img class="review-photo" src="'.e(url('photo/'.$c['id'])).'" alt="Uploaded card photo">':'<p>No photo submitted.</p>').'<div class="card-panel">';foreach($data as $k=>$v)$body.='<p><b>'.e(ucwords(str_replace('_',' ',$k))).':</b> '.e($v).'</p>';$body.='</div>';page('Review application',$body,$u); }
// Student Card Routes
elseif($path==='student-cards' && $method==='GET') { 
 $u=require_login($pdo,true);
 $cards=$pdo->query('SELECT s.*,ct.name type_name FROM students s LEFT JOIN student_card_types ct ON ct.id=s.card_type_id ORDER BY s.created_at DESC')->fetchAll();
 $rows='';foreach($cards as $c){$rows.='<tr><td>'.e($c['roll_no']).'</td><td>'.e($c['full_name']).'</td><td>'.e($c['course']).'</td><td><span class="badge '.e($c['status']).'">'.e(ucfirst($c['status'])).'</span></td><td>'.$form('admin/status','<input type="hidden" name="id" value="'.e($c['id']).'"><select name="status"><option>pending</option><option>active</option><option>suspended</option><option>revoked</option></select><button class="tiny-button">Update</button>').'</td><td><a href="'.e(url('student-card/'.$c['id'])).'">View Card</a></td></tr>';}
 $body='<div class="dash-head"><div><div class="eyebrow">STUDENT CARD MANAGEMENT</div><h1>Student Cards</h1><p>Manage student ID cards and generate new ones.</p></div><a class="button" href="'.e(url('student-add')).'">Add Student</a></div><section class="card-panel table-scroll"><table><thead><tr><th>Roll No.</th><th>Name</th><th>Course</th><th>Status</th><th>Change status</th><th>Actions</th></tr></thead><tbody>'.$rows.'</tbody></table></section>';page('Student Cards',$body,$u); }
elseif($path==='student-add' && $method==='GET') { 
 $u=require_login($pdo,true);
 $types=$pdo->query('SELECT * FROM student_card_types WHERE active=1')->fetchAll();
 $body='<div class="dash-head"><div><div class="eyebrow">ADD STUDENT</div><h1>New Student Card</h1><p>Enter student details to generate their ID card.</p></div><a href="'.e(url('student-cards')).'">← Back</a></div><div class="card-panel">';
 if($types)$body.='<form method="post" action="'.e(url('student-add')).'" enctype="multipart/form-data"><input type="hidden" name="_csrf" value="'.e(csrf()).'">';
 $body.='<div class="stack"><label>Institution<select name="card_type_id" required>'.implode('',array_map(fn($t)=>'<option value="'.e($t['id']).'">'.e($t['name']).'</option>',$types)).'</select></label>';
 $body.='<label>Roll Number<input name="roll_no" required pattern="[A-Za-z0-9-]+" title="Letters, numbers, hyphens only"></label>';
 $body.='<label>Full Name<input name="full_name" required maxlength="200"></label>';
 $body.='<label>Course<input name="course" required maxlength="100"></label>';
 $body.='<label>Academic Year<select name="year" required><option value="">Select</option><option value="2024-2025">2024-2025</option><option value="2025-2026">2025-2026</option><option value="2026-2027">2026-2027</option><option value="2027-2028">2027-2028</option><option value="2028-2029">2028-2029</option></select></label>';
 $body.='<label>Photo (JPEG, PNG, WebP · max 3 MB)<input name="photo" type="file" accept="image/jpeg,image/png,image/webp"></label>';
 $body.='<button class="button">Generate Card</button></div></form>';
 $body.='<h3>Example Student Details</h3><p>Roll No: 26549<br>Name: Shelke Anjali Santosh<br>Course: M.C.A.<br>Year: 2026-2027</p>';
 $body.='</div>';
 page('Add Student',$body,$u); 
}
elseif($path==='student-add' && $method==='POST') { 
 $u=require_login($pdo,true);check_csrf();
 $typeId=(int)($_POST['card_type_id']??0);
 $rollNo=trim((string)($_POST['roll_no']??''));
 $fullName=trim((string)($_POST['full_name']??''));
 $course=trim((string)($_POST['course']??''));
 $year=trim((string)($_POST['year']??''));
 if($rollNo===''||strlen($fullName)<2||strlen($course)<2||$year==='')throw new RuntimeException('All fields are required.');
 $q=$pdo->prepare('SELECT * FROM student_card_types WHERE id=? AND active=1');$q->execute([$typeId]);$type=$q->fetch();
 if(!$type)throw new RuntimeException('Invalid card type.');
 $number=generate_student_card_number();
 $photo=store_student_photo($_FILES['photo']??[]);
 $hash=generate_student_verification_hash($pdo,$number);
 $q=$pdo->prepare('INSERT INTO students(roll_no,full_name,course,year,photo_path,card_number,verification_hash,status,card_type_id) VALUES(?,?,?,?,?,?,?,?,?)');
 $q->execute([$rollNo,$fullName,$course,$year,$photo,$number,$hash,'pending',$typeId]);
 $id=(int)$pdo->lastInsertId();
 flash('Student card created successfully. Status is pending admin approval.');redirect('student-cards');
}
elseif($path==='student-card' && $method==='GET') { 
 $u=require_login($pdo,true);
 $q=$pdo->prepare('SELECT s.*,ct.name type_name FROM students s LEFT JOIN student_card_types ct ON ct.id=s.card_type_id WHERE s.id=?');
 $q->execute([(int)($_GET['id']??0)]);$card=$q->fetch();
 if(!$card)throw new RuntimeException('Student card not found.');
 $body='<div class="dash-head"><div><div class="eyebrow">STUDENT CARD PREVIEW</div><h1>'.e($card['full_name']).'</h1><p>Roll No: '.e($card['roll_no']).' · Status: <span class="badge '.e($card['status']).'">'.e(ucfirst($card['status'])).'</span></p></div><a href="'.e(url('student-cards')).'">← Back</a></div>';
 if($card['photo_path'])$body.='<img class="review-photo" src="'.e(url('student-photo/'.$card['id'])).'" alt="Student photo">';
 $body.='<div class="card-panel"><p><b>Institution:</b> '.e($card['type_name']??'').'</p><p><b>Course:</b> '.e($card['course']).'</p><p><b>Year:</b> '.e($card['year']).'</p></div>';
 $body.='<div class="student-card-preview-container no-print"><div class="student-card-preview">';
 $body.='<div class="student-card-3-2"><div class="card-border"></div>';
 $body.='<div class="student-card-header">';
 $body.='<div class="student-card-logo-section">';
 $body.='<img class="student-card-logo" src="'.e(url('assets/logo.png')).'" alt="Institution Logo" onerror="this.style.display=\'none\'">';
 $body.='</div>';
 $body.='<div class="institution-info">';
 $body.='<h2 class="institution-mission">'.e($card['type_name']??'').'</h2>';
 $body.='<h3 class="institution-main">SADHU VASWANI INSTITUTE OF<br>MANAGEMENT STUDIES FOR GIRLS</h3>';
 $body.='<p class="institution-address">6, KOREGAON ROAD, PUNE-411001</p>';
 $body.='</div>';
 $body.='<div class="student-card-header-wave"><svg viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0 0 C 20 100 40 0 60 100 L 100 0 V 100 H 0 Z"/></svg></div>';
 $body.='</div>';
 $body.='<div class="student-card-middle">';
 $body.='<div class="student-card-details">';
 $body.='<div class="student-detail-row"><div class="student-detail-label">Name</div><div class="student-detail-colon">:</div><div class="student-detail-value">'.e($card['full_name']).'</div></div>';
 $body.='<div class="student-detail-row"><div class="student-detail-label">Roll No.</div><div class="student-detail-colon">:</div><div class="student-detail-value">'.e($card['roll_no']).'</div></div>';
 $body.='<div class="student-detail-row"><div class="student-detail-label">Course</div><div class="student-detail-colon">:</div><div class="student-detail-value">'.e($card['course']).'</div></div>';
 $body.='<div class="student-detail-row"><div class="student-detail-label">Year</div><div class="student-detail-colon">:</div><div class="student-detail-value">'.e($card['year']).'</div></div>';
 $body.='</div>';
 $body.='<div class="student-card-qr">'.(student_qr_code($card['card_number'])!==''?'<img src="'.e(student_qr_code($card['card_number'])).'" alt="QR Code">':'<div style="color:#A00048">QR Code</div>').'</div>';
 $body.='</div>';
 $body.='<div class="student-card-footer"><div class="student-card-bottom-waves">';
 $body.='<svg class="pink-wave" viewBox="0 0 100 50" preserveAspectRatio="none"><path d="M0 50 C 20 0 40 100 60 0 L 100 50 V 100 H 0 Z"/></svg>';
 $body.='<svg class="maroon-wave" viewBox="0 0 100 50" preserveAspectRatio="none"><path d="M0 50 C 20 0 40 100 60 0 L 100 50 V 100 H 0 Z"/></svg>';
 $body.='</div></div>';
 $body.='<div class="student-card-status '.e($card['status']).'">'.e(ucfirst($card['status'])).'</div>';
 $body.='</div></div>';
 $body.='<div class="student-card-preview-controls no-print">';
 $body.='<button class="print-btn" onclick="window.print()">Print Card</button>';
 $body.='<a class="download-btn" href="'.e(url('download-student-card/'.$card['id'])).'">Download as Image</a>';
 $body.='</div>';
 $body.='<p class="muted center no-print">Print or download this card. The QR code contains a unique verification link.</p>';
 page('Student Card Preview',$body,$u);
}
elseif($path==='student-card-verify' && $method==='GET') { 
 $token=(string)($_GET['token']??'');
 if(!preg_match('#^[a-f0-9]{64}$#',$token))throw new RuntimeException('Invalid verification link.');
 $q=$pdo->prepare('SELECT s.*,ct.name type_name FROM students s LEFT JOIN student_card_types ct ON ct.id=s.card_type_id WHERE s.verification_hash=?');
 $q->execute([token_hash($token)]); $card=$q->fetch();
 $valid=$card&&$card['status']==='active';
 if($card){$pdo->prepare('INSERT INTO verification_events(card_id,outcome) VALUES(?,?)')->execute([$card['id'],$valid?'valid':'invalid']);}
 $body='<div class="verify-wrap"><div class="verify-mark '.($valid?'ok':'no').'">'.($valid?'✓':'!').'</div>';
 $body.='<div class="eyebrow">STUDENT CARD VERIFICATION</div><h1>'.($valid?'Valid Student Card':'Card not valid').'</h1><p class="verify-status">'.($card?'Status: '.e(ucfirst($card['status'])):'This verification code was not found.').'</p>';
 if($valid){
  $body.='<div class="verify-info">';
  $body.='<div class="verify-field"><span>Roll No.</span><b>'.e($card['roll_no']).'</b></div>';
  $body.='<div class="verify-field"><span>Full Name</span><b>'.e($card['full_name']).'</b></div>';
  $body.='<div class="verify-field"><span>Course</span><b>'.e($card['course']).'</b></div>';
  $body.='<div class="verify-field"><span>Year</span><b>'.e($card['year']).'</b></div>';
  $body.='<div class="verify-field"><span>Card Number</span><b>'.e($card['card_number']).'</b></div>';
  if($card['issued_at'])$body.='<div class="verify-field"><span>Issued</span><b>'.e(date('d M Y',strtotime($card['issued_at']))).'</b></div>';
  $body.='</div>';
 }
 $body.='<p class="muted">This check confirms current card status. No email or private account information is shown.</p></div>';
 page('Verify Student Card',$body);
}
elseif(preg_match('#^download-student-card/(\d+)$#',$path,$m)) { 
 $u=require_login($pdo,true);
 $q=$pdo->prepare('SELECT * FROM students WHERE id=?');
 $q->execute([(int)$m[1]]); $card=$q->fetch();
 if(!$card)throw new RuntimeException('Student card not found.');
 header('Content-Type: application/force-download');
 header('Content-Disposition: attachment; filename="student_card_'.e($card['roll_no']).'.html"');
 header('Content-Transfer-Encoding: binary');
 readfile(__DIR__.'/student-card-template.php');
 exit;
}
elseif($path==='student-card-template') { 
 header('Content-Type: text/html; charset=utf-8');
 $cardId=(int)($_GET['id']??0);
 $q=$pdo->prepare('SELECT s.*,ct.name type_name FROM students s LEFT JOIN student_card_types ct ON ct.id=s.card_type_id WHERE s.id=?');
 $q->execute([$cardId]); $card=$q->fetch();
 if(!$card)exit('Card not found.');
 $qr=student_qr_code($card['card_number']);
 ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Student Card - <?=e($card['full_name'])?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#fff;font-family:'Arial',sans-serif}
.student-card-3-2{width:1536px;height:1024px;position:relative;background:#fff;border:20px solid #A00048;border-radius:60px;overflow:hidden;margin:0 auto}
.student-card-header{height:256px;background:#fff;border-bottom:3px solid #A00048;display:flex;align-items:center;padding:20px 30px}
.student-card-logo-section{flex:0 0 353px;padding-right:20px;border-right:4px solid #A00048}
.student-card-logo{max-width:100%;max-height:80px;object-fit:contain}
.institution-info{flex:1;padding-left:20px;text-align:center}
.institution-mission{font-weight:700;font-size:24px;color:#A00048;letter-spacing:1px;margin:0 0 10px 0;text-transform:uppercase}
.institution-main{font-weight:700;font-size:20px;color:#10265B;letter-spacing:0.5px;margin:0 0 8px 0;line-height:1.4;text-transform:uppercase}
.institution-address{font-size:14px;color:#10265B;margin:0}
.student-card-header-wave{position:absolute;bottom:0;left:0;width:100%;height:60px;overflow:hidden}
.student-card-middle{height:563px;padding:30px;display:flex;gap:30px}
.student-card-photo{flex:0 0 384px;width:384px;height:100%;border:6px solid #A00048;border-radius:20px}
.student-card-details{flex:1;display:flex;flex-direction:column;gap:15px;overflow:hidden}
.student-detail-row{display:flex;align-items:center;gap:10px}
.student-detail-label{background:#A00048;color:#fff;padding:8px 16px;border-radius:25px;font-weight:700;font-size:13px;min-width:100px;text-align:center}
.student-detail-colon{color:#A00048;font-weight:700;font-size:18px}
.student-detail-value{color:#10265B;font-weight:700;font-size:15px;text-transform:uppercase}
.student-card-qr{position:absolute;bottom:30px;right:30px;width:140px;height:140px;background:#fff;border:6px solid #A00048;border-radius:20px;display:flex;align-items:center;justify-content:center}
.student-card-bottom-waves{position:absolute;bottom:0;left:0;width:100%;height:205px}
.student-card-bottom-waves svg{position:absolute;bottom:0;left:0;width:100%}
.student-card-bottom-waves svg.pink-wave{fill:#E88CC4}
.student-card-bottom-waves svg.maroon-wave{fill:#A00048}
@media print{.no-print{display:none !important}}
</style>
</head>
<body>
<div class="student-card-3-2 no-print">
<div class="student-card-header">
<div class="student-card-logo-section">
<img class="student-card-logo" src="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect fill='%23A00048' width='100' height='100'/></svg>" alt="Logo">
</div>
<div class="institution-info">
<h2 class="institution-mission"><?=e($card['type_name']??'')?></h2>
<h3 class="institution-main">SADHU VASWANI INSTITUTE OF<br>MANAGEMENT STUDIES FOR GIRLS</h3>
<p class="institution-address">6, KOREGAON ROAD, PUNE-411001</p>
</div>
</div>
<div class="student-card-header-wave">
<svg viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0 0 C 20 100 40 0 60 100 L 100 0 V 100 H 0 Z" fill="#A00048"/></svg>
</div>
<div class="student-card-middle">
<?php if($card['photo_path']):?>
<img class="student-card-photo" src="<?=e(url('student-photo/'.$card['id']))?>" alt="Student Photo">
<?php else:?>
<div class="student-card-photo" style="display:flex;align-items:center;justify-content:center;color:#A00048;font-weight:700">NO PHOTO</div>
<?php endif;?>
<div class="student-card-details">
<div class="student-detail-row"><div class="student-detail-label">Name</div><div class="student-detail-colon">:</div><div class="student-detail-value"><?=e($card['full_name'])?></div></div>
<div class="student-detail-row"><div class="student-detail-label">Roll No.</div><div class="student-detail-colon">:</div><div class="student-detail-value"><?=e($card['roll_no'])?></div></div>
<div class="student-detail-row"><div class="student-detail-label">Course</div><div class="student-detail-colon">:</div><div class="student-detail-value"><?=e($card['course'])?></div></div>
<div class="student-detail-row"><div class="student-detail-label">Year</div><div class="student-detail-colon">:</div><div class="student-detail-value"><?=e($card['year'])?></div></div>
</div>
<div class="student-card-qr">
<img src="<?=e($qr)?>" alt="QR Code" style="width:100%;height:100%;object-fit:contain">
</div>
</div>
<div class="student-card-bottom-waves">
<svg class="pink-wave" viewBox="0 0 100 50" preserveAspectRatio="none"><path d="M0 50 C 20 0 40 100 60 0 L 100 50 V 100 H 0 Z"/></svg>
<svg class="maroon-wave" viewBox="0 0 100 50" preserveAspectRatio="none"><path d="M0 50 C 20 0 40 100 60 0 L 100 50 V 100 H 0 Z"/></svg>
</div>
<div class="student-card-status <?=e($card['status'])?> no-print" style="position:absolute;top:30px;right:30px;padding:8px 16px;border-radius:25px;font-weight:700;font-size:12px;text-transform:uppercase;background:#D8F2E5;color:#20724B"><?=e(ucfirst($card['status']))?></div>
</div>
<p class="center no-print" style="margin-top:20px"><button onclick="window.print()" style="padding:12px 24px;font-size:14px;border:none;border-radius:8px;background:#A00048;color:#fff;cursor:pointer">Print / Save as PDF</button></p>
</body>
</html>
<?php exit;
}
elseif(preg_match('#^student-card-view/(\d+)$#',$path,$m)) { 
 $u=current_user($pdo);
 $q=$pdo->prepare('SELECT s.*,ct.name type_name FROM students s LEFT JOIN student_card_types ct ON ct.id=s.card_type_id WHERE s.id=?');
 $q->execute([(int)$m[1]]); $card=$q->fetch();
 if(!$card)throw new RuntimeException('Student card not found.');
 if($u&&$u['id']===$card['user_id']||$u['role']==='admin') {
  $qr=student_qr_code($card['card_number']);
  $body='<div class="print-tools no-print"><a href="'.e(url('dashboard')).'">← Dashboard</a><button class="button" onclick="window.print()">Print / Save as PDF</button></div>';
  $body.='<div class="student-card-preview-container"><div class="student-card-preview">';
  $body.='<div class="student-card-3-2"><div class="card-border"></div>';
  $body.='<div class="student-card-header">';
  $body.='<div class="student-card-logo-section"><img class="student-card-logo" src="data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'%3E%3Crect fill=\'%23A00048\' width=\'100\' height=\'100\'/%3E%3C/svg%3E" alt="Logo"></div>';
  $body.='<div class="institution-info"><h2 class="institution-mission">'.e($card['type_name']??'').'</h2><h3 class="institution-main">SADHU VASWANI INSTITUTE OF<br>MANAGEMENT STUDIES FOR GIRLS</h3><p class="institution-address">6, KOREGAON ROAD, PUNE-411001</p></div>';
  $body.='<div class="student-card-header-wave"><svg viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0 0 C 20 100 40 0 60 100 L 100 0 V 100 H 0 Z" fill="#A00048"/></svg></div></div>';
  $body.='<div class="student-card-middle">';
  $body.='<div class="student-card-details">';
  $body.='<div class="student-detail-row"><div class="student-detail-label">Name</div><div class="student-detail-colon">:</div><div class="student-detail-value">'.e($card['full_name']).'</div></div>';
  $body.='<div class="student-detail-row"><div class="student-detail-label">Roll No.</div><div class="student-detail-colon">:</div><div class="student-detail-value">'.e($card['roll_no']).'</div></div>';
  $body.='<div class="student-detail-row"><div class="student-detail-label">Course</div><div class="student-detail-colon">:</div><div class="student-detail-value">'.e($card['course']).'</div></div>';
  $body.='<div class="student-detail-row"><div class="student-detail-label">Year</div><div class="student-detail-colon">:</div><div class="student-detail-value">'.e($card['year']).'</div></div>';
  $body.='</div>';
  $body.='<div class="student-card-qr">'.($qr?'<img src="'.e($qr).'" alt="QR Code">':'<div>QR Code</div>').'</div></div>';
  $body.='<div class="student-card-bottom-waves"><svg class="pink-wave" viewBox="0 0 100 50" preserveAspectRatio="none"><path d="M0 50 C 20 0 40 100 60 0 L 100 50 V 100 H 0 Z"/></svg><svg class="maroon-wave" viewBox="0 0 100 50" preserveAspectRatio="none"><path d="M0 50 C 20 0 40 100 60 0 L 100 50 V 100 H 0 Z"/></svg></div>';
  $body.='<div class="student-card-status '.e($card['status']).' no-print" style="position:absolute;top:30px;right:30px;background:#D8F2E5;color:#20724B">'.e(ucfirst($card['status'])).'</div>';
  $body.='</div></div>';
  page('Student Card',$body,$u);
 } else { redirect('login'); }
}
 else {http_response_code(404);page('Not found','<div class="auth card-panel"><h1>Page not found</h1><p>That page does not exist.</p><a href="'.e(url('/')).'">Return home</a></div>',$user);}
} catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); if($e instanceof RuntimeException){http_response_code(400);$body='<div class="auth card-panel"><div class="eyebrow">COULD NOT COMPLETE</div><h1>Check and try again</h1><p>'.e($e->getMessage()).'</p><a href="javascript:history.back()">Go back</a></div>';page('Something went wrong',$body,$user);}else{error_log('Request failed: '.$e->getMessage());http_response_code(500);page('Server error','<div class="auth card-panel"><h1>Something went wrong</h1><p>Please try again later.</p></div>',$user);} }
