<?php require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/cards.php';$u=auth();$uid=(int)$u['id'];$error=null;
if(is_post()){
 check_csrf();$action=input('action');$id=(int)input('id');
 try{
  if(in_array($action,['confirm','complete','cancel'],true)) booking_state($id,$action,$uid,false,input('meeting_url'));
  elseif($action==='delete_course'){
   if(!row('SELECT id FROM courses WHERE id=? AND tutor_id=?',[$id,$uid]))fail('denied');
   try{q('DELETE FROM courses WHERE id=? AND tutor_id=?',[$id,$uid]);}catch(PDOException $ex){fail('delete_blocked');}
  }elseif(in_array($action,['hide','show'],true)){q('UPDATE courses SET visible=? WHERE id=? AND tutor_id=?',[$action==='show'?1:0,$id,$uid]);}
  elseif($action==='profile'){
   $name=input('full_name');$uni=input('university');$bio=input('bio');if($name===''||mb_strlen($name)>100||$uni===''||mb_strlen($uni)>150||mb_strlen($bio)>500)fail();
   q('UPDATE users SET full_name=?,university=?,bio=? WHERE id=?',[$name,$uni,$bio,$uid]);
  }elseif($action==='review'){
   $rating=filter_var(input('rating'),FILTER_VALIDATE_INT);$comment=input('comment');
   if($rating===false||$rating<1||$rating>5||$comment===''||mb_strlen($comment)>1500)fail();
   tx(function()use($id,$uid,$rating,$comment){
    $b=row("SELECT * FROM bookings WHERE id=? AND student_id=? AND status='completed' FOR UPDATE",[$id,$uid]);if(!$b)fail('denied');
    if(row('SELECT id FROM reviews WHERE booking_id=?',[$id]))fail('review_once');
    q('INSERT INTO reviews(user_id,course_id,booking_id,rating,comment) VALUES(?,?,?,?,?)',[$uid,$b['course_id'],$id,$rating,$comment]);
   });
  }else fail();
  flash($action==='delete_course'?'deleted':'saved');go('dashboard.php');
 }catch(Throwable $ex){$error=post_error($ex);}
}
$my=rows(course_query().' WHERE c.tutor_id=? ORDER BY c.id DESC',[$uid]);
$learning=rows(booking_query().' WHERE b.student_id=? ORDER BY b.id DESC',[$uid]);
$teaching=rows(booking_query().' WHERE c.tutor_id=? ORDER BY b.id DESC',[$uid]);
$saved=rows(course_query().' JOIN favorites f ON f.course_id=c.id WHERE f.user_id=? AND c.visible=1 AND u.active=1 ORDER BY c.id DESC',[$uid]);
$reviewed=array_map('intval',array_column(rows('SELECT booking_id FROM reviews WHERE user_id=? AND booking_id IS NOT NULL',[$uid]),'booking_id'));
function booking_card(array $b,bool $ownLesson,array $reviewed): void { ?>
<article class="booking-card panel"><div class="row-between"><h3><?=e($b['title'])?></h3><span class="status <?=e($b['status'])?>"><?=tr($b['status'])?></span></div>
<p class="muted"><?=e($ownLesson?$b['tutor_name']:$b['student_name'])?> · <?=e($b['lesson_date'])?></p>
<p><?=tr($b['pay_method']==='coins'?'points':'demo')?>: <strong><?=$b['pay_method']==='coins'?e($b['coin_amount']).' SC':money($b['cash_amount']).' '.tr('som')?></strong></p>
<?php if($b['pay_method']==='demo'):?><p class="smalltext"><a href="receipt.php?id=<?=(int)$b['id']?>"><?=tr('receipt')?> →</a></p><?php endif;?>
<div class="actions"><?php if($b['status']==='confirmed'):?><a class="btn small" href="lesson.php?booking=<?=(int)$b['id']?>"><?=tr($ownLesson?'join_video':'start_video')?></a><?php endif;?><a class="btn secondary small" href="chat.php?user=<?=(int)($ownLesson?$b['tutor_id']:$b['student_id'])?>"><?=tr('chat')?></a>
<?php if($b['status']==='confirmed' && $b['meeting_url'] && filter_var($b['meeting_url'],FILTER_VALIDATE_URL)&&parse_url($b['meeting_url'],PHP_URL_SCHEME)==='https'):?><a class="btn small" href="<?=e($b['meeting_url'])?>" target="_blank" rel="noopener noreferrer"><?=tr('join')?></a><?php endif;?></div>
<?php if(!$ownLesson&&$b['status']==='pending'):?><form method="post" class="form mt"><?php token();?><input type="hidden" name="id" value="<?=e($b['id'])?>"><input type="hidden" name="action" value="confirm"><button class="btn"><?=tr('confirm')?></button></form><?php endif;?>
<?php if($ownLesson&&$b['status']==='confirmed'&&strtotime($b['lesson_date'])<=time()):?><form method="post" class="mt"><?php token();?><input type="hidden" name="id" value="<?=e($b['id'])?>"><button class="btn" name="action" value="complete"><?=tr('complete')?></button></form><?php endif;?>
<?php if(in_array($b['status'],['pending','confirmed'],true)):?><form method="post" class="mt" data-confirm="<?=tr('sure')?>"><?php token();?><input type="hidden" name="id" value="<?=e($b['id'])?>"><button class="btn danger" name="action" value="cancel"><?=tr('cancel')?></button></form><?php endif;?>
<?php if($ownLesson&&$b['status']==='completed'&&!in_array((int)$b['id'],$reviewed,true)):?><form method="post" class="form mt"><?php token();?><input type="hidden" name="id" value="<?=e($b['id'])?>"><input type="hidden" name="action" value="review"><label><?=tr('rating')?><select name="rating"><?php for($i=5;$i>=1;$i--):?><option value="<?=$i?>"><?=$i?> ★</option><?php endfor;?></select></label><label><?=tr('comment')?><textarea name="comment" required maxlength="1500"></textarea></label><button class="btn"><?=tr('review_send')?></button></form><?php endif;?>
</article><?php }
$page='dashboard';require __DIR__.'/includes/header.php';?>
<main class="container dashboard"><aside class="side-nav"><a href="#overview"><?=tr('dashboard')?></a><a href="#learning"><?=tr('my_bookings')?></a><a href="#teaching"><?=tr('teaching')?></a><a href="#mycourses"><?=tr('my_courses')?></a><a href="#favorites"><?=tr('favorites')?></a><a href="#profile"><?=tr('profile')?></a><a href="wallet.php"><?=tr('wallet')?></a></aside><div>
<div id="overview" class="page-head"><div><h1><?=tr('welcome')?>, <?=e($u['full_name'])?></h1><p class="muted"><?=e($u['university'])?> · <?=tr($u['role'])?></p></div><a class="btn" href="create-course.php"><?=tr('add')?> +</a></div>
<?php if($error)msg($error);?>
<div class="stats"><a href="wallet.php" class="stat"><span><?=tr('balance')?></span><strong>◉ <?=e($u['balance'])?> SC</strong></a><a href="#learning" class="stat"><span><?=tr('my_bookings')?></span><strong><?=count($learning)?></strong></a><a href="#mycourses" class="stat"><span><?=tr('my_courses')?></span><strong><?=count($my)?></strong></a></div>
<section id="learning" class="section"><h2><?=tr('my_bookings')?></h2><div class="two-grid"><?php foreach($learning as $b)booking_card($b,true,$reviewed);?></div><?php if(!$learning):?><p class="empty"><?=tr('empty')?></p><?php endif;?></section>
<section id="teaching" class="section"><h2><?=tr('teaching')?></h2><div class="two-grid"><?php foreach($teaching as $b)booking_card($b,false,$reviewed);?></div><?php if(!$teaching):?><p class="empty"><?=tr('empty')?></p><?php endif;?></section>
<section id="mycourses" class="section"><div class="section-head"><h2><?=tr('my_courses')?></h2><a href="create-course.php"><?=tr('add')?> +</a></div><?php if(!$my):?><p class="empty"><?=tr('empty')?></p><?php endif;?><div class="two-grid"><?php foreach($my as $c):?><article class="panel"><h3><?=e($c['title'])?></h3><p class="muted"><?=tr($c['category_name'])?> · <?=tr($c['visible']?'active':'disabled')?></p><div class="actions"><a class="btn small" href="create-course.php?id=<?=(int)$c['id']?>"><?=tr('edit')?></a><form method="post"><?php token();?><input type="hidden" name="id" value="<?=e($c['id'])?>"><button class="btn secondary small" name="action" value="<?=$c['visible']?'hide':'show'?>"><?=tr($c['visible']?'hide':'show')?></button></form><form method="post" data-confirm="<?=tr('sure')?>"><?php token();?><input type="hidden" name="id" value="<?=e($c['id'])?>"><button class="btn danger small" name="action" value="delete_course"><?=tr('delete')?></button></form></div></article><?php endforeach;?></div></section>
<section id="favorites" class="section"><h2><?=tr('favorites')?></h2><div class="course-grid"><?php foreach($saved as $c)course_card($c);?></div><?php if(!$saved):?><p class="empty"><?=tr('empty')?></p><?php endif;?></section>
<section id="profile" class="section"><h2><?=tr('profile')?></h2><form method="post" class="form panel"><?php token();?><input type="hidden" name="action" value="profile"><label><?=tr('full_name')?><input name="full_name" value="<?=e($u['full_name'])?>" required maxlength="100"></label><label><?=tr('university')?><input name="university" value="<?=e($u['university'])?>" required maxlength="150"></label><label><?=tr('bio')?><textarea name="bio" maxlength="500"><?=e($u['bio'])?></textarea></label><button class="btn"><?=tr('save')?></button></form></section></div></main>
<?php require __DIR__.'/includes/footer.php';?>
