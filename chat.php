<?php require __DIR__.'/includes/bootstrap.php';$u=auth();$uid=(int)$u['id'];$peer=(int)getv('user');$error=null;
$contacts=rows("SELECT DISTINCT u.id,u.full_name,u.active FROM users u JOIN messages m ON ((m.sender_id=u.id AND m.recipient_id=?) OR (m.recipient_id=u.id AND m.sender_id=?)) WHERE u.id<>? ORDER BY u.full_name",[$uid,$uid,$uid]);
$other=$peer&&$peer!==$uid?row('SELECT id,full_name,active FROM users WHERE id=?',[$peer]):false;
if(is_post()){
 check_csrf();
 try{if(!$other||!$other['active'])fail('denied');$body=input('body');if($body===''||mb_strlen($body)>2000)fail();
 q('INSERT INTO messages(sender_id,recipient_id,body) VALUES(?,?,?)',[$uid,$peer,$body]);go('chat.php?user='.$peer.'#latest');}catch(Throwable $ex){$error=post_error($ex);}
}
$peopleSearch=getv('people');
$people=[];
if($peopleSearch!==''){$like='%'.$peopleSearch.'%';$people=rows('SELECT id,full_name,university FROM users WHERE id<>? AND active=1 AND (full_name LIKE ? OR university LIKE ?) ORDER BY full_name LIMIT 30',[$uid,$like,$like]);}
$messages=[];
if($other){q('UPDATE messages SET read_at=NOW() WHERE sender_id=? AND recipient_id=? AND read_at IS NULL',[$peer,$uid]);$messages=array_reverse(rows('SELECT * FROM messages WHERE (sender_id=? AND recipient_id=?) OR (sender_id=? AND recipient_id=?) ORDER BY id DESC LIMIT 200',[$uid,$peer,$peer,$uid]));}
if(getv('poll')==='1'){
 header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
 echo json_encode(array_map(function($m)use($uid){return ['id'=>(int)$m['id'],'own'=>(int)$m['sender_id']===$uid,'body'=>$m['body'],'date'=>$m['created_at']];},$messages),JSON_UNESCAPED_UNICODE);exit;
}
$page='chat';require __DIR__.'/includes/header.php';?>
<main class="container section"><h1><?=tr('chat')?></h1><div class="chat-layout"><aside class="chat-list"><h2><?=tr('conversations')?></h2><form method="get" class="form compact"><label><?=tr('find_people')?><input name="people" value="<?=e($peopleSearch)?>" placeholder="<?=tr('full_name')?> / <?=tr('university')?>"></label><button class="btn small"><?=tr('search')?></button></form><?php foreach($people as $person):?><a href="chat.php?user=<?=(int)$person['id']?>"><span class="avatar"><?=e(mb_substr($person['full_name'],0,1))?></span><span><?=e($person['full_name'])?><br><small><?=e($person['university'])?></small></span></a><?php endforeach;?><?php if($peopleSearch!==''&&!$people):?><p class="muted"><?=tr('empty')?></p><?php endif;?><?php if(!$contacts):?><p class="muted"><?=tr('chat_hint')?></p><?php endif;?><?php foreach($contacts as $person):?><a class="<?=$peer===(int)$person['id']?'active-contact':''?>" href="chat.php?user=<?=(int)$person['id']?>"><span class="avatar"><?=e(mb_substr($person['full_name'],0,1))?></span><span><?=e($person['full_name'])?></span></a><?php endforeach;?></aside><section class="chat-panel">
<?php if(!$other):?><div class="empty"><?=tr('chat_hint')?><br><a href="courses.php"><?=tr('explore')?> →</a></div><?php else:?><div class="chat-top"><span class="avatar"><?=e(mb_substr($other['full_name'],0,1))?></span><h2><?=e($other['full_name'])?></h2><a href="chat.php?user=<?=$peer?>"><?=tr('refresh')?></a></div><?php if($error)msg($error);?>
<div class="message-list" id="message-list" data-url="chat.php?user=<?=$peer?>&amp;poll=1">
<?php foreach($messages as $m):?><div class="bubble <?=(int)$m['sender_id']===$uid?'mine':'theirs'?>" data-id="<?=e($m['id'])?>"><div><?=nl2br(e($m['body']))?></div><small><?=e($m['created_at'])?></small></div><?php endforeach;?><div id="latest"></div></div>
<?php if($other['active']):?><form method="post" class="chat-send"><?php token();?><textarea name="body" rows="1" maxlength="2000" required placeholder="<?=tr('write_message')?>"></textarea><button class="btn"><?=tr('send')?></button></form><?php endif;?><?php endif;?>
</section></div></main>
<?php require __DIR__.'/includes/footer.php';?>
