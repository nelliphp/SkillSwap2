<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Bishkek');
session_name('SKILLSWAPFINAL');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','use_strict_mode'=>true]);
require_once __DIR__.'/../config/db.php';
if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'],['en','ru','tr','ky'],true)) {
    $_SESSION['lang']=$_GET['lang'];
}
$lang=$_SESSION['lang']??'ru';
if (!in_array($lang,['en','ru','tr','ky'],true)) $lang='ru';
$dictionary=[];
foreach (file(__DIR__.'/strings.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $parts=explode('|',$line);
    if(count($parts)===5) $dictionary[$parts[0]]=array_combine(['en','ru','tr','ky'],array_slice($parts,1));
}
function t(string $key): string {global $dictionary,$lang;return $dictionary[$key][$lang]??$key;}
function e($value): string {return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function tr(string $key): string {return e(t($key));}
function input(string $key, string $default=''): string {return isset($_POST[$key])&&is_string($_POST[$key])?trim($_POST[$key]):$default;}
function getv(string $key,string $default=''): string {return isset($_GET[$key])&&is_string($_GET[$key])?trim($_GET[$key]):$default;}
function q(string $sql,array $params=[]): PDOStatement {global $pdo;$s=$pdo->prepare($sql);$s->execute($params);return $s;}
function row(string $sql,array $params=[]){return q($sql,$params)->fetch();}
function rows(string $sql,array $params=[]): array {return q($sql,$params)->fetchAll();}
function go(string $url): void {header('Location: '.$url);exit;}
function flash(string $key,string $type='success'): void {$_SESSION['flash']=[$key,$type];}
function fail(string $key='invalid'): void {throw new DomainException($key);}
function csrf(): string {if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function token(): void {echo '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
function check_csrf(): void {if(!hash_equals(csrf(),input('csrf'))){http_response_code(403);exit(tr('denied'));}}
function is_post(): bool {return $_SERVER['REQUEST_METHOD']==='POST';}
$me=null;
if(isset($_SESSION['user_id'])){
 $me=row("SELECT id,full_name,email,university,balance,role,active,bio FROM users WHERE id=? AND active=1",[(int)$_SESSION['user_id']]);
 if(!$me){unset($_SESSION['user_id']);$me=null;}
}
function auth(): array {global $me;if(!$me)go('login.php');return $me;}
function admin(): array {$u=auth();if($u['role']!=='admin'){http_response_code(403);exit(tr('denied'));}return $u;}
function money($n): string {return number_format((float)$n,2,'.',' ');}
function image_for(string $name): string {
 $map=['Mathematics'=>'math','Programming'=>'programming','Languages'=>'languages','SMM'=>'smm','Marketing'=>'smm','Design'=>'design'];
 $base=$map[$name]??'';
 if($base)foreach(['jpg','jpeg','png','webp'] as $ext)if(is_file(__DIR__.'/../images/'.$base.'.'.$ext))return 'images/'.$base.'.'.$ext;
 return '';
}
function tx(callable $fn) {global $pdo;$pdo->beginTransaction();try{$r=$fn();$pdo->commit();return $r;}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}}
function move_points(int $uid,int $amount,string $description): void {
 $s=q('UPDATE users SET balance=balance+? WHERE id=? AND balance + ? >= 0',[$amount,$uid,$amount]);
 if($s->rowCount()!==1)fail('insufficient');
 q('INSERT INTO transactions(user_id,amount,description) VALUES(?,?,?)',[$uid,$amount,$description]);
}
function post_error(Throwable $ex): string {if($ex instanceof DomainException)return $ex->getMessage();error_log($ex->getMessage());return 'error';}
function msg(string $key,string $type='error'): void {echo '<div class="notice '.e($type).'" role="status">'.tr($key).'</div>';}
function category_list(): array {return rows('SELECT id,name FROM categories ORDER BY name');}
function course_query(): string {return "SELECT c.*,u.full_name AS tutor_name,k.name AS category_name,(SELECT AVG(r.rating) FROM reviews r WHERE r.course_id=c.id AND r.visible=1) AS avg_rating,(SELECT COUNT(*) FROM reviews r WHERE r.course_id=c.id AND r.visible=1) AS review_count FROM courses c JOIN users u ON u.id=c.tutor_id JOIN categories k ON k.id=c.category_id";}
function booking_query(): string {return "SELECT b.*,c.title,c.tutor_id,s.full_name AS student_name,u.full_name AS tutor_name FROM bookings b JOIN courses c ON c.id=b.course_id JOIN users s ON s.id=b.student_id JOIN users u ON u.id=c.tutor_id";}
function booking_state(int $id,string $action,int $uid,bool $asAdmin=false,string $link=''): void {
 tx(function()use($id,$action,$uid,$asAdmin,$link){
  $b=row("SELECT b.*,c.tutor_id FROM bookings b JOIN courses c ON c.id=b.course_id WHERE b.id=? FOR UPDATE",[$id]);
  if(!$b)fail('not_found');
  $student=(int)$b['student_id']===$uid;$tutor=(int)$b['tutor_id']===$uid;
  if(!$student&&!$tutor&&!$asAdmin)fail('denied');
  if($action==='confirm' && $tutor && $b['status']==='pending'){
   if($link!==''&&(!filter_var($link,FILTER_VALIDATE_URL)||parse_url($link,PHP_URL_SCHEME)!=='https'||strlen($link)>500))fail('invalid');
   q("UPDATE bookings SET status='confirmed',meeting_url=? WHERE id=?",[$link,$id]);return;
  }
  if($action==='complete'&&$student&&$b['status']==='confirmed'&&strtotime($b['lesson_date'])<=time()){
   if($b['payment_state']==='reserved' && (int)$b['coin_amount']>0)move_points((int)$b['tutor_id'],(int)$b['coin_amount'],'Teaching reward');
   q("UPDATE bookings SET status='completed',payment_state='settled' WHERE id=?",[$id]);return;
  }
  if($action==='cancel'&&in_array($b['status'],['pending','confirmed'],true)){
   if($b['payment_state']==='reserved' && (int)$b['coin_amount']>0)move_points((int)$b['student_id'],(int)$b['coin_amount'],'Booking refund');
   q("UPDATE bookings SET status='cancelled',payment_state='refunded' WHERE id=?",[$id]);return;
  }
  fail('denied');
 });
}
