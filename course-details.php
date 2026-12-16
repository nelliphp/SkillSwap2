<?php require __DIR__.'/includes/bootstrap.php';$id=(int)getv('id');
$c=row(course_query().' WHERE c.id=? AND c.visible=1 AND u.active=1',[$id]);
if(!$c){http_response_code(404);exit(tr('not_found'));}
$error=null;
if(is_post()){
 $u=auth();check_csrf();$uid=(int)$u['id'];
 try{
  if(input('action')==='favorite'){
   if(row('SELECT 1 FROM favorites WHERE user_id=? AND course_id=?',[$uid,$id]))q('DELETE FROM favorites WHERE user_id=? AND course_id=?',[$uid,$id]);
   else q('INSERT IGNORE INTO favorites(user_id,course_id) VALUES(?,?)',[$uid,$id]);
   flash('saved');
  }elseif(input('action')==='book'){
   $method=input('method');$date=input('lesson_date');
   $dt=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$date);
   if($method==='demo'&&input('demo_confirm')!=='1')fail('confirm_payment');
   if(!$dt||$dt->format('Y-m-d\TH:i')!==$date||$dt->getTimestamp()<=time()||!in_array($method,['coins','demo'],true))fail();
   tx(function()use($uid,$id,$dt,$method){
    $locked=row('SELECT balance,active FROM users WHERE id=? FOR UPDATE',[$uid]);
    if(!$locked||!$locked['active'])fail('denied');
    $course=row('SELECT c.*,u.active FROM courses c JOIN users u ON u.id=c.tutor_id WHERE c.id=? FOR UPDATE',[$id]);
    if(!$course||!$course['active']||!$course['visible'])fail('not_found');
    if((int)$course['tutor_id']===$uid)fail('own_course');
    if(row("SELECT id FROM bookings WHERE student_id=? AND course_id=? AND status IN ('pending','confirmed')",[$uid,$id]))fail('booking_exists');
    $count=(int)q("SELECT COUNT(*) FROM bookings WHERE course_id=? AND lesson_date=? AND status IN ('pending','confirmed')",[$id,$dt->format('Y-m-d H:i:s')])->fetchColumn();
    if($count>=5)fail('group_full');
    $coins=$method==='coins'?(int)$course['coin_price']:0;$cash=$method==='demo'?$course['cash_price']:0;
    if($coins>0)move_points($uid,-$coins,'Booking reserved');
    q("INSERT INTO bookings(student_id,course_id,lesson_date,status,pay_method,coin_amount,cash_amount,payment_state) VALUES(?,?,?,'pending',?,?,?,?)",[$uid,$id,$dt->format('Y-m-d H:i:s'),$method,$coins,$cash,$method==='coins'?'reserved':'demo_paid']);
   });
   flash('booking_ok');go('dashboard.php#learning');
  }else fail();
  go('course-details.php?id='.$id);
 }catch(Throwable $ex){$error=post_error($ex);}
}
$slots=rows("SELECT lesson_date,COUNT(*) AS booked FROM bookings WHERE course_id=? AND status IN ('pending','confirmed') AND lesson_date>? GROUP BY lesson_date ORDER BY lesson_date LIMIT 15",[$id,date('Y-m-d H:i:s')]);
$reviews=rows('SELECT r.*,u.full_name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.course_id=? AND r.visible=1 ORDER BY r.id DESC',[$id]);
$fav=$me?row('SELECT 1 FROM favorites WHERE user_id=? AND course_id=?',[$me['id'],$id]):false;
$page='courses';$title=$c['title'];require __DIR__.'/includes/header.php';$img=image_for($c['category_name']);?>
<main class="container section"><a class="crumb" href="courses.php">← <?=tr('courses')?></a><div class="detail-grid"><div>
<div class="detail-cover"><?php if($img):?><img src="<?=e($img)?>" alt="<?=tr($c['category_name'])?>"><?php else:?><span><?=tr($c['category_name'])?></span><?php endif;?></div>
<p class="meta"><?=tr($c['category_name'])?> · <?=tr($c['level'])?> · <?=tr('online')?> · <?=e($c['duration'])?> <?=tr('mins')?></p><h1><?=e($c['title'])?></h1><p class="lead"><?=nl2br(e($c['description']))?></p>
<div class="tutor-row"><div class="avatar"><?=e(mb_substr($c['tutor_name'],0,1))?></div><div><span class="muted"><?=tr('tutor')?></span><h3><?=e($c['tutor_name'])?></h3></div><?php if(!$me||(int)$me['id']!==(int)$c['tutor_id']):?><a class="btn secondary" href="chat.php?user=<?=(int)$c['tutor_id']?>"><?=tr('message')?></a><?php endif;?></div>
<section class="section"><h2><?=tr('reviews')?> <?php if($reviews):?><span class="star">★ <?=number_format((float)$c['avg_rating'],1)?></span><?php endif;?></h2>
<?php if(!$reviews):?><p class="muted"><?=tr('empty')?></p><?php endif;?><?php foreach($reviews as $r):?><article class="review"><div class="row-between"><strong><?=e($r['full_name'])?></strong><span class="star"><?=str_repeat('★',(int)$r['rating'])?></span></div><p><?=nl2br(e($r['comment']))?></p><small class="muted"><?=e(substr($r['created_at'],0,10))?></small></article><?php endforeach;?></section>
</div><aside><div class="panel sticky"><h2><?=tr('book')?></h2><div class="price"><?=e($c['coin_price'])?> <small>SC</small></div><p class="muted"><?=money($c['cash_price'])?> <?=tr('som')?> · <?=tr('demo')?></p><?php if($error)msg($error);?>
<?php if($me&&(int)$me['id']===(int)$c['tutor_id']):?><a class="btn" href="create-course.php?id=<?=$id?>"><?=tr('edit')?></a>
<?php elseif(!$me):?><a class="btn" href="login.php"><?=tr('signin')?></a>
<?php else:?><form method="post" class="form"><?php token();?><input type="hidden" name="action" value="book"><label><?=tr('book_time')?><input id="lesson-date" name="lesson_date" type="datetime-local" min="<?=date('Y-m-d\TH:i')?>" required></label><?php if($slots):?><div class="panel" style="padding:12px"><strong><?=tr('group_slots')?></strong><?php foreach($slots as $slot):?><button type="button" class="btn secondary small" style="margin:5px 0" data-slot="<?=e(str_replace(' ','T',substr($slot['lesson_date'],0,16)))?>" <?=(int)$slot['booked']>=5?'disabled':''?>><?=e($slot['lesson_date'])?> · <?=e($slot['booked'])?>/5</button><?php endforeach;?></div><?php endif;?><label><?=tr('pay_method')?><select name="method" id="pay_method"><option value="coins"><?=tr('pay_coins')?> · <?=e($c['coin_price'])?> SC</option><option value="demo"><?=tr('pay_demo')?> · <?=money($c['cash_price'])?></option></select></label><p class="muted smalltext"><?=tr('reserve_note')?></p><div id="demo-checkout" hidden><p class="notice info"><?=tr('demo_notice')?></p><strong><?=money($c['cash_price'])?> <?=tr('som')?></strong><label style="display:flex;align-items:center;gap:8px"><input style="width:auto" type="checkbox" name="demo_confirm" value="1" id="demo-confirm"><?=tr('confirm_demo')?></label></div><button class="btn" id="book-button"><?=tr('book')?></button></form><form method="post" class="mt"><?php token();?><input type="hidden" name="action" value="favorite"><button class="btn secondary full"><?=tr($fav?'unfavorite':'favorite')?></button></form><?php endif;?></div></aside></div></main>
<script>
const method=document.getElementById('pay_method');
if(method){const box=document.getElementById('demo-checkout'),confirm=document.getElementById('demo-confirm'),button=document.getElementById('book-button');const update=()=>{const demo=method.value==='demo';box.hidden=!demo;confirm.required=demo;button.textContent=demo?<?=json_encode(t('pay_book'),JSON_HEX_TAG)?>:<?=json_encode(t('book'),JSON_HEX_TAG)?>;};method.addEventListener('change',update);update();}
document.querySelectorAll('[data-slot]').forEach(b=>b.addEventListener('click',()=>{document.getElementById('lesson-date').value=b.dataset.slot;}));
</script>
<?php require __DIR__.'/includes/footer.php';?>
