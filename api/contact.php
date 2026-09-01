<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

if(!is_post()){http_response_code(405);echo json_encode(['ok'=>false,'message'=>'Method not allowed']);exit;}
if(!verify_csrf($_POST['_token']??null)){http_response_code(419);echo json_encode(['ok'=>false,'message'=>'Your form session expired. Refresh the page and try again.']);exit;}
if(trim((string)($_POST['website']??''))!==''){echo json_encode(['ok'=>true,'message'=>Settings::get('form_success_message')]);exit;}

$pdo=Database::connection();
$mode=(string)($_POST['form_mode']??'');

function vlc_contact_rate_limit(PDO $pdo): void {
    $limit=max(5,(int)Settings::get('form_rate_limit_seconds','30'));
    $ipHash=request_ip_hash();
    $q=$pdo->prepare('SELECT created_at FROM submissions WHERE ip_hash=? ORDER BY id DESC LIMIT 1');
    $q->execute([$ipHash]);
    $last=$q->fetchColumn();
    if($last&&time()-strtotime((string)$last)<$limit){http_response_code(429);echo json_encode(['ok'=>false,'message'=>'Please wait a moment before sending another enquiry.']);exit;}
}

function vlc_store_and_mail(PDO $pdo,array $data,string $enquiryType,string $successMessage): void {
    vlc_contact_rate_limit($pdo);
    $name=trim((string)($data['name']??$data['full_name']??''));
    $email=trim((string)($data['email']??''));
    $phone=trim((string)($data['phone']??$data['telephone']??''));
    $organisation=trim((string)($data['organisation']??''));
    $ipHash=request_ip_hash();
    $stmt=$pdo->prepare('INSERT INTO submissions(enquiry_type,status,name,email,phone,organisation,data_json,ip_hash,user_agent,mail_status,created_at,updated_at) VALUES(?,\'new\',?,?,?,?,?,?,?,\'pending\',NOW(),NOW())');
    $stmt->execute([$enquiryType,$name,$email,$phone,$organisation,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),$ipHash,substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,500)]);
    $id=(int)$pdo->lastInsertId();

    $rows='';
    foreach($data as $k=>$v){
        if(is_array($v))$v=implode(', ',$v);
        $label=ucwords(str_replace('_',' ',preg_replace('/([a-z])([A-Z])/','$1 $2',(string)$k)));
        $rows.='<tr><th style="text-align:left;padding:7px 10px;border-bottom:1px solid #ddd">'.h($label).'</th><td style="padding:7px 10px;border-bottom:1px solid #ddd">'.nl2br(h((string)$v)).'</td></tr>';
    }
    $recipients=Settings::get('form_recipient_emails',Settings::get('contact_email'));
    $mail=Mailer::send(['to'=>$recipients,'subject'=>'New VLC website enquiry #'.$id.' — '.$enquiryType,'html'=>'<h2>New website enquiry #'.$id.'</h2><table cellspacing="0" cellpadding="0">'.$rows.'</table>','reply_to'=>$email]);
    $pdo->prepare('UPDATE submissions SET mail_status=? WHERE id=?')->execute([$mail['ok']?'sent':'failed',$id]);
    try{$pdo->prepare('INSERT INTO mail_logs(recipient,subject,status,error_message,created_at) VALUES(?,?,?,?,NOW())')->execute([$recipients,'New VLC website enquiry #'.$id,$mail['ok']?'sent':'failed',$mail['error']??null]);}catch(Throwable){}
    if(Settings::bool('form_autoreply_enabled',true)&&$mail['ok']&&filter_var($email,FILTER_VALIDATE_EMAIL)){
        Mailer::send(['to'=>[$email],'subject'=>Settings::get('form_autoreply_subject'),'html'=>'<p>'.nl2br(h(Settings::get('form_autoreply_body'))).'</p>']);
    }
    echo json_encode(['ok'=>true,'message'=>$successMessage,'id'=>$id]);exit;
}

if($mode==='quick_contact'){
    if(!Settings::bool('quick_contact_enabled',true)){http_response_code(403);echo json_encode(['ok'=>false,'message'=>'This contact form is currently unavailable.']);exit;}
    $rows=[];
    try {
        if(Database::tableExists('quick_contact_fields')) $rows=$pdo->query('SELECT * FROM quick_contact_fields WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
    } catch(Throwable $e) {
        error_log('VLC quick contact field load warning: '.$e->getMessage());
    }
    if(!$rows){
        $rows=[
            ['field_key'=>'name','label'=>'Name','field_type'=>'text','is_required'=>1],
            ['field_key'=>'email','label'=>'Email','field_type'=>'email','is_required'=>1],
            ['field_key'=>'phone','label'=>'Phone','field_type'=>'tel','is_required'=>1],
            ['field_key'=>'message','label'=>'Short message','field_type'=>'textarea','is_required'=>1],
        ];
    }
    $posted=is_array($_POST['field']??null)?$_POST['field']:[];
    $data=[];$errors=[];
    foreach($rows as $row){
        $key=preg_replace('/[^a-zA-Z0-9_]/','',(string)$row['field_key'])??'';
        if($key==='')continue;
        $value=trim((string)($posted[$key]??''));
        $data[$key]=$value;
        if((int)$row['is_required']===1 && $value==='')$errors[$key]=(string)$row['label'].' is required.';
        if($value!=='' && $row['field_type']==='email' && !filter_var($value,FILTER_VALIDATE_EMAIL))$errors[$key]='Please enter a valid email address.';
        if($value!=='' && $row['field_type']==='url' && !filter_var($value,FILTER_VALIDATE_URL))$errors[$key]='Please enter a valid URL.';
    }
    if($errors){http_response_code(422);echo json_encode(['ok'=>false,'message'=>'Please check the highlighted fields.','errors'=>$errors]);exit;}
    if(empty($data['email']) || !filter_var($data['email'],FILTER_VALIDATE_EMAIL)){http_response_code(422);echo json_encode(['ok'=>false,'message'=>'Please include a valid email field so our team can reply.','errors'=>['email'=>'A valid email address is required.']]);exit;}
    vlc_store_and_mail($pdo,$data,'Quick contact',Settings::get('quick_contact_success_message','Thank you. Your message has been received and our team will contact you shortly.'));
}

// Existing multi-step referral form — kept unchanged in behaviour.
$fields=['organisation','name','email','phone','studentInitials','yearGroup','referralReason','desiredOutcomes','contactMethod','enquiryType'];
$data=[];foreach($fields as $f)$data[$f]=trim((string)($_POST[$f]??''));
if($data['organisation']===''||$data['name']===''||!filter_var($data['email'],FILTER_VALIDATE_EMAIL)||$data['phone']===''||$data['studentInitials']===''||$data['yearGroup']===''||$data['referralReason']===''||$data['desiredOutcomes']===''||empty($_POST['consent'])){http_response_code(422);echo json_encode(['ok'=>false,'message'=>'Please complete all required fields.']);exit;}
vlc_store_and_mail($pdo,$data,$data['enquiryType']?:'Student referral',Settings::get('form_success_message'));
