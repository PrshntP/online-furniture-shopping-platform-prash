<?php
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/config/google.php';
header('Content-Type: application/json; charset=utf-8');
function google_fail($message,$status=400){http_response_code($status);echo json_encode(['ok'=>false,'message'=>$message]);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST') google_fail('Invalid request.',405);
csrf_check();
if(GOOGLE_CLIENT_ID==='YOUR_GOOGLE_WEB_CLIENT_ID.apps.googleusercontent.com') google_fail('Google sign-in is not configured yet.');
$credential=$_POST['credential']??'';
if(!$credential || strlen($credential)>10000) google_fail('Google did not return a valid sign-in token.');
$url='https://oauth2.googleapis.com/tokeninfo?id_token='.rawurlencode($credential);
$ctx=stream_context_create(['http'=>['timeout'=>8,'ignore_errors'=>true],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
$response=@file_get_contents($url,false,$ctx);
$claims=$response?json_decode($response,true):null;
if(!is_array($claims)||($claims['aud']??'')!==GOOGLE_CLIENT_ID||($claims['email_verified']??'')!=='true'||empty($claims['email'])) google_fail('Google sign-in could not be verified. Please try again.');
$email=strtolower($claims['email']);$name=trim($claims['name']??'Google user');
$st=$pdo->prepare('SELECT id,name,email,phone,role,is_active FROM users WHERE email=? LIMIT 1');$st->execute([$email]);$u=$st->fetch();
if($u){if(!(int)$u['is_active'])google_fail('This account is disabled.',403);}
else{$randomPassword=password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);$st=$pdo->prepare("INSERT INTO users(name,email,password_hash,role,is_active) VALUES(?,?,?,'customer',1)");try{$st->execute([$name,$email,$randomPassword]);}catch(PDOException $e){google_fail('Could not create your account. Please try again.',500);}$u=['id'=>(int)$pdo->lastInsertId(),'name'=>$name,'email'=>$email,'phone'=>null,'role'=>'customer'];}
session_regenerate_id(true);$_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'phone'=>$u['phone']??null,'role'=>$u['role']];
$nextUrl=$_SESSION['redirect_after_login']??'';unset($_SESSION['redirect_after_login']);$dest=$nextUrl!==''?safe_local_redirect($nextUrl,'index.php'):($u['role']==='admin'?'admin/index.php':'index.php');echo json_encode(['ok'=>true,'redirect'=>$dest]);
