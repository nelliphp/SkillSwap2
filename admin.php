<?php require __DIR__.'/includes/bootstrap.php';$u=admin();$uid=(int)$u['id'];$tabs=['users','courses','categories','bookings','reviews','activity'];$tab=getv('tab','users');if(!in_array($tab,$tabs,true))$tab='users';$error=null;
if(is_post()){
 check_csrf();$action=input('action');$id=(int)input('id');
 try{
  if($action==='cancel_booking'){booking_state($id,'cancel',$uid,true);q('INSERT INTO admin_log(admin_id,action) VALUES(?,?)',[$uid,'Cancel booking #'.$id]);}
  else tx(function()use($uid,$action,$id){
   switch($action){
    case 'update_user':
     $target=row("SELECT id,role FROM users WHERE id=? FOR UPDATE",[$id]);
     if(!$target||$target['role']==='admin')fail('denied');
     $name=input('full_name');$uni=input('university');$email=input('email');
     if($name===''||mb_strlen($name)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150||mb_strlen($uni)>150)fail();
     $role=input('role');
     if(!in_array($role,['student','teacher'],true))fail('invalid');
     if($role==='student'&&row('SELECT id FROM courses WHERE tutor_id=? LIMIT 1',[$id]))fail('teacher_has_courses');
     q('UPDATE users SET full_name=?,email=?,university=?,role=? WHERE id=?',[$name,$email,$uni,$role,$id]);break;
    case 'disable_user':case 'enable_user':case 'adjust_points':case 'delete_user':
     $target=row("SELECT id,role FROM users WHERE id=? FOR UPDATE",[$id]);
     if(!$target||$target['role']==='admin')fail('denied');
     if($action==='adjust_points'){
      $n=filter_var(input('delta'),FILTER_VALIDATE_INT);
      if($n===false||$n===0||abs($n)>100000)fail();move_points($id,$n,'Admin adjustment');
     }elseif($action==='delete_user'){
      if(row('SELECT id FROM courses WHERE tutor_id=? LIMIT 1',[$id]))fail('teacher_has_courses');
      // All related student records are removed in the same transaction. No real payments exist.
      q('DELETE FROM reviews WHERE user_id=?',[$id]);
      q('DELETE FROM messages WHERE sender_id=? OR recipient_id=?',[$id,$id]);
      q('DELETE FROM bookings WHERE student_id=?',[$id]);
      q('DELETE FROM transactions WHERE user_id=?',[$id]);q('DELETE FROM favorites WHERE user_id=?',[$id]);q('DELETE FROM users WHERE id=?',[$id]);
     }else q('UPDATE users SET active=? WHERE id=?',[$action==='enable_user'?1:0,$id]);break;
    case 'hide_course':case 'show_course':q('UPDATE courses SET visible=? WHERE id=?',[$action==='show_course'?1:0,$id]);break;
    case 'delete_course':
     if(row('SELECT id FROM bookings WHERE course_id=? LIMIT 1',[$id])||row('SELECT id FROM reviews WHERE course_id=? LIMIT 1',[$id]))fail('delete_blocked');q('DELETE FROM courses WHERE id=?',[$id]);break;
    case 'add_category':case 'edit_category':
     $name=input('name');if($name===''||mb_strlen($name)>100)fail();
     if($action==='add_category')q('INSERT INTO categories(name) VALUES(?)',[$name]);else q('UPDATE categories SET name=? WHERE id=?',[$name,$id]);break;
    case 'delete_category':
     if(row('SELECT id FROM courses WHERE category_id=? LIMIT 1',[$id]))fail('delete_blocked');q('DELETE FROM categories WHERE id=?',[$id]);break;
    case 'hide_review':case 'show_review':q('UPDATE reviews SET visible=? WHERE id=?',[$action==='show_review'?1:0,$id]);break;
    case 'delete_review':q('DELETE FROM reviews WHERE id=?',[$id]);break;
    default:fail('invalid');
   }
   q('INSERT INTO admin_log(admin_id,action) VALUES(?,?)',[$uid,$action.' #'.$id]);
  });
  flash(strpos($action,'delete_')===0?'deleted':'saved');go('admin.php?tab='.$tab);
 }catch(Throwable $ex){$error=post_error($ex);}
}
$counts=[];foreach(['users','courses','bookings','reviews'] as $key)$counts[$key]=(int)q('SELECT COUNT(*) FROM '.$key)->fetchColumn();
$page='admin';require __DIR__.'/includes/header.php';?>
<main class="container section">
<div class="page-head"><div><h1><?=tr('admin')?></h1><p class="muted"><?=tr('admin_hint')?></p></div></div>
<?php if($error)msg($error);?>
<div class="stats admin-stats"><?php foreach($counts as $k=>$v):?><a class="stat" href="admin.php?tab=<?=$k?>"><span><?=tr($k)?></span><strong><?=$v?></strong></a><?php endforeach;?></div>
<div class="tabs"><?php foreach($tabs as $v):?><a class="<?=$tab===$v?'active-tab':''?>" href="admin.php?tab=<?=$v?>"><?=tr($v)?></a><?php endforeach;?></div>
<?php if($tab==='users'):?>
<div class="table-wrap panel"><table><thead><tr><th>ID</th><th><?=tr('full_name')?> / <?=tr('email')?></th><th><?=tr('status')?></th><th><?=tr('balance')?></th><th><?=tr('action')?></th></tr></thead><tbody>
<?php foreach(rows('SELECT id,full_name,email,university,balance,role,active FROM users ORDER BY id DESC') as $r):?><tr><td><?=e($r['id'])?></td><td><strong><?=e($r['full_name'])?></strong><br><?=e($r['email'])?><br><small><?=e($r['university'])?></small><?php if($r['role']!=='admin'):?><details><summary><?=tr('edit')?></summary><form method="post" class="form compact"><?php token();?><input type="hidden" name="id" value="<?=e($r['id'])?>"><input name="full_name" aria-label="<?=tr('full_name')?>" required maxlength="100" value="<?=e($r['full_name'])?>"><input name="email" type="email" aria-label="<?=tr('email')?>" required value="<?=e($r['email'])?>"><input name="university" aria-label="<?=tr('university')?>" maxlength="150" value="<?=e($r['university'])?>"><label><?=tr('role')?><select name="role"><option value="student" <?=$r['role']==='student'?'selected':''?>><?=tr('student')?></option><option value="teacher" <?=$r['role']==='teacher'?'selected':''?>><?=tr('teacher')?></option></select></label><button class="btn small" name="action" value="update_user"><?=tr('save')?></button></form></details><?php endif;?></td><td><?=tr($r['active']?'active':'disabled')?> · <?=tr($r['role'])?></td><td><?=e($r['balance'])?> SC</td><td><?php if($r['role']!=='admin'):?><form method="post" class="actions"><?php token();?><input type="hidden" name="id" value="<?=e($r['id'])?>"><input type="number" name="delta" class="mini-input" placeholder="+/-" required min="-100000" max="100000" aria-label="<?=tr('adjust')?>"><button class="btn small" name="action" value="adjust_points"><?=tr('apply')?></button></form><form method="post" class="actions mt"><?php token();?><input type="hidden" name="id" value="<?=e($r['id'])?>"><button class="btn secondary small" name="action" value="<?=$r['active']?'disable_user':'enable_user'?>"><?=tr($r['active']?'disable':'enable')?></button><button class="btn danger small" onclick="return confirm(this.dataset.warning)" data-warning="<?=tr('delete_user_confirm')?>" name="action" value="delete_user"><?=tr('delete')?></button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div>
<?php elseif($tab==='courses'):?>
<div class="table-wrap panel"><table><thead><tr><th>ID</th><th><?=tr('title')?></th><th><?=tr('tutor')?></th><th><?=tr('status')?></th><th><?=tr('action')?></th></tr></thead><tbody><?php foreach(rows(course_query().' ORDER BY c.id DESC') as $r):?><tr><td><?=e($r['id'])?></td><td><?=e($r['title'])?><br><small><?=tr($r['category_name'])?></small></td><td><?=e($r['tutor_name'])?></td><td><?=tr($r['visible']?'active':'disabled')?></td><td><div class="actions"><a class="btn small" href="create-course.php?id=<?=(int)$r['id']?>"><?=tr('edit')?></a><form method="post" class="actions" data-confirm="<?=tr('sure')?>"><?php token();?><input type="hidden" name="id" value="<?=e($r['id'])?>"><button class="btn secondary small" name="action" value="<?=$r['visible']?'hide_course':'show_course'?>"><?=tr($r['visible']?'hide':'show')?></button><button class="btn danger small" name="action" value="delete_course"><?=tr('delete')?></button></form></div></td></tr><?php endforeach;?></tbody></table></div>
<?php elseif($tab==='categories'):?>
<form method="post" class="filters"><?php token();?><input name="name" required maxlength="100" placeholder="<?=tr('name')?>"><button class="btn" name="action" value="add_category"><?=tr('add_category')?></button></form><div class="table-wrap panel"><table><thead><tr><th>ID</th><th><?=tr('name')?></th><th><?=tr('action')?></th></tr></thead><tbody><?php foreach(category_list() as $r):?><tr><td><?=e($r['id'])?></td><td><form method="post" class="actions"><?php token();?><input type="hidden" name="id" value="<?=e($r['id'])?>"><input name="name" value="<?=e($r['name'])?>" required maxlength="100"><button class="btn small" name="action" value="edit_category"><?=tr('save')?></button></form></td><td><form method="post" data-confirm="<?=tr('sure')?>"><?php token();?><input type="hidden" name="id" value="<?=e($r['id'])?>"><button class="btn danger small" name="action" value="delete_category"><?=tr('delete')?></button></form></td></tr><?php endforeach;?></tbody></table></div>
<?php elseif($tab==='bookings'):?>
<div class="table-wrap panel"><table><thead><tr><th>ID</th><th><?=tr('title')?></th><th><?=tr('student')?> / <?=tr('tutor')?></th><th><?=tr('date')?></th><th><?=tr('amount')?></th><th><?=tr('status')?></th><th><?=tr('action')?></th></tr></thead><tbody><?php foreach(rows(booking_query().' ORDER BY b.id DESC') as $r):?><tr><td><?=e($r['id'])?></td><td><?=e($r['title'])?></td><td><?=e($r['student_name'])?> / <?=e($r['tutor_name'])?></td><td><?=e($r['lesson_date'])?></td><td><?=$r['pay_method']==='coins'?e($r['coin_amount']).' SC':money($r['cash_amount']).' '.tr('som')?> <small><?=tr($r['payment_state'])?></small></td><td><?=tr($r['status'])?></td><td><?php if(in_array($r['status'],['pending','confirmed'],true)):?><form method="post" data-confirm="<?=tr('sure')?>"><?php token();?><input type="hidden" name="id" value="<?=e($r['id'])?>"><button class="btn danger small" name="action" value="cancel_booking"><?=tr('cancel')?></button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div>
<?php elseif($tab==='reviews'):?>
<div class="table-wrap panel"><table><thead><tr><th>ID</th><th><?=tr('title')?></th><th><?=tr('student')?></th><th><?=tr('rating')?></th><th><?=tr('comment')?></th><th><?=tr('action')?></th></tr></thead><tbody><?php foreach(rows('SELECT r.*,c.title,u.full_name FROM reviews r JOIN courses c ON c.id=r.course_id JOIN users u ON u.id=r.user_id ORDER BY r.id DESC') as $r):?><tr><td><?=e($r['id'])?></td><td><?=e($r['title'])?></td><td><?=e($r['full_name'])?></td><td class="star"><?=e($r['rating'])?> ★</td><td><?=e($r['comment'])?></td><td><form method="post" class="actions" data-confirm="<?=tr('sure')?>"><?php token();?><input type="hidden" name="id" value="<?=e($r['id'])?>"><button class="btn secondary small" name="action" value="<?=$r['visible']?'hide_review':'show_review'?>"><?=tr($r['visible']?'hide':'show')?></button><button class="btn danger small" name="action" value="delete_review"><?=tr('delete')?></button></form></td></tr><?php endforeach;?></tbody></table></div>
<?php else:?>
<div class="table-wrap panel"><table><thead><tr><th><?=tr('date')?></th><th><?=tr('admin')?></th><th><?=tr('action')?></th></tr></thead><tbody><?php foreach(rows('SELECT l.*,u.full_name FROM admin_log l JOIN users u ON u.id=l.admin_id ORDER BY l.id DESC LIMIT 200') as $r):?><tr><td><?=e($r['created_at'])?></td><td><?=e($r['full_name'])?></td><td><?=e($r['action'])?></td></tr><?php endforeach;?></tbody></table></div>
<?php endif;?></main>
<?php require __DIR__.'/includes/footer.php';?>
