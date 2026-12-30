<?php
declare(strict_types=1);
use PHPMailer\PHPMailer\PHPMailer;
function send_mail(string $to,string $subject,string $html): bool {
 try { $m=new PHPMailer(true); if(envv('MAIL_HOST')){$m->isSMTP();$m->Host=(string)envv('MAIL_HOST');$m->Port=(int)envv('MAIL_PORT','587');$m->SMTPAuth=(bool)envv('MAIL_USERNAME');$m->Username=(string)envv('MAIL_USERNAME','');$m->Password=(string)envv('MAIL_PASSWORD','');$enc=strtolower((string)envv('MAIL_ENCRYPTION','tls'));if($enc==='ssl')$m->SMTPSecure=PHPMailer::ENCRYPTION_SMTPS;elseif($enc==='tls')$m->SMTPSecure=PHPMailer::ENCRYPTION_STARTTLS;}else{$m->isMail();} $m->CharSet='UTF-8'; $m->setFrom((string)envv('MAIL_FROM','no-reply@example.test'),(string)envv('MAIL_FROM_NAME','CardVerify')); $m->addAddress($to); $m->isHTML(true); $m->Subject=$subject; $m->Body=$html; $m->AltBody=strip_tags(str_replace(['<br>','</p>'],"\n",$html)); return $m->send(); }
 catch(Throwable $e){ error_log('Mail delivery failed: '.$e->getMessage()); return false; }
}
function email_template(string $heading,string $content,string $linkLabel='',string $link=''): string {
 return '<div style="font:16px/1.6 Arial,sans-serif;color:#172b3b;max-width:560px;margin:auto;padding:32px"><div style="font-weight:bold;letter-spacing:2px;color:#067a70">CARDVERIFY</div><h1>'.e($heading).'</h1><p>'.$content.'</p>'.($link?'<p><a style="display:inline-block;background:#087e75;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none" href="'.e($link).'">'.e($linkLabel).'</a></p>':'').'<p style="color:#667">If you did not request this, you can ignore this message.</p></div>';
}
