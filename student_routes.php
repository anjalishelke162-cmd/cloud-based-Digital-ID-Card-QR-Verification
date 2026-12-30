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
 if($card['photo_path'])$body.='<img class="review-photo" src="'.e(url('photo/'.$card['id'])).'" alt="Student photo">';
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
<img class="student-card-photo" src="<?=e(url('photo/'.$card['id']))?>" alt="Student Photo">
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