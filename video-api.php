<?php
require __DIR__.'/includes/bootstrap.php';
require __DIR__.'/includes/video.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try{
 if(!$me||!is_post())fail('denied');
 check_csrf();session_write_close();
 $uid=(int)$me['id'];$b=video_booking((int)input('booking'),$uid);$room=$b['room_key'];$peer=input('peer');$action=input('action');
 if(!preg_match('/^[a-f0-9]{32}$/D',$peer))fail('invalid');
 if($action==='join'){
  tx(function()use($b,$room,$uid,$peer){
   q('INSERT IGNORE INTO video_rooms(room_key,course_id,lesson_date) VALUES(?,?,?)',[$room,$b['course_id'],$b['lesson_date']]);
   row('SELECT room_key FROM video_rooms WHERE room_key=? FOR UPDATE',[$room]);
   q('DELETE FROM video_members WHERE room_key=? AND last_seen<NOW()-INTERVAL 90 SECOND',[$room]);
   q('DELETE FROM video_signals WHERE created_at<NOW()-INTERVAL 15 MINUTE');
   q('DELETE FROM video_members WHERE room_key=? AND user_id=?',[$room,$uid]);
   if(count(video_peers($b))>=6)fail('group_full');
   q('INSERT INTO video_members(room_key,peer,user_id,last_seen) VALUES(?,?,?,NOW())',[$room,$peer,$uid]);
  });
  $out=['ok'=>true];
 }else{
  if(!row('SELECT peer FROM video_members WHERE room_key=? AND peer=? AND user_id=? AND last_seen>=NOW()-INTERVAL 90 SECOND',[$room,$peer,$uid]))fail('denied');
  if($action==='leave'){
   q('DELETE FROM video_members WHERE room_key=? AND peer=? AND user_id=?',[$room,$peer,$uid]);$out=['ok'=>true];
  }elseif($action==='poll'){
   q('UPDATE video_members SET last_seen=NOW() WHERE room_key=? AND peer=? AND user_id=?',[$room,$peer,$uid]);
   $peers=video_peers($b);$signals=rows('SELECT id,sender,kind,payload FROM video_signals WHERE room_key=? AND recipient=? AND id>? ORDER BY id LIMIT 100',[$room,$peer,max(0,(int)input('since'))]);
   $out=['peers'=>$peers,'signals'=>$signals];
  }elseif($action==='signal'){
   $target=input('target');$kind=input('kind');$payload=input('payload');
   if($target===$peer||!in_array($target,array_column(video_peers($b),'peer'),true)||!in_array($kind,['offer','answer','ice'],true)||strlen($payload)>50000||!is_array(json_decode($payload,true)))fail('invalid');
   q('INSERT INTO video_signals(room_key,sender,recipient,kind,payload) VALUES(?,?,?,?,?)',[$room,$peer,$target,$kind,$payload]);$out=['ok'=>true];
  }else fail('invalid');
 }
 echo json_encode($out,JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
}catch(Throwable $ex){http_response_code($ex instanceof DomainException?403:500);echo json_encode(['error'=>t(post_error($ex))],JSON_INVALID_UTF8_SUBSTITUTE);}
