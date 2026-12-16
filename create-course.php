<?php require __DIR__.'/includes/bootstrap.php';$u=auth();$id=(int)getv('id');$categories=category_list();
$c=['title'=>'','description'=>'','category_id'=>'','level'=>'Beginner','duration'=>60,'coin_price'=>50,'cash_price'=>500,'visible'=>1];
if($id){$c=row('SELECT * FROM courses WHERE id=?',[$id]);if(!$c){http_response_code(404);exit(tr('not_found'));}if((int)$c['tutor_id']!==(int)$u['id']&&$u['role']!=='admin'){http_response_code(403);exit(tr('denied'));}}
$error=null;
if(is_post()){check_csrf();foreach(['title','description','category_id','level','duration','coin_price','cash_price'] as $k)$c[$k]=input($k);
 try{
  $duration=filter_var($c['duration'],FILTER_VALIDATE_INT);$coins=filter_var($c['coin_price'],FILTER_VALIDATE_INT);
  if($c['title']===''||mb_strlen($c['title'])>150||$c['description']===''||mb_strlen($c['description'])>5000||!in_array((int)$c['category_id'],array_map('intval',array_column($categories,'id')),true)||!in_array($c['level'],['Beginner','Intermediate','Advanced'],true)||$duration===false||$duration<15||$duration>480||$coins===false||$coins<1||$coins>10000||!preg_match('/^\d{1,6}(\.\d{1,2})?$/',$c['cash_price'])||(float)$c['cash_price']<1)fail();
  $p=[$c['title'],$c['description'],(int)$c['category_id'],$c['level'],$duration,$coins,$c['cash_price']];
  if($id){q('UPDATE courses SET title=?,description=?,category_id=?,level=?,duration=?,coin_price=?,cash_price=? WHERE id=?',array_merge($p,[$id]));if($u['role']==='admin')q('INSERT INTO admin_log(admin_id,action) VALUES(?,?)',[$u['id'],'Edit course #'.$id]);}
  else tx(function()use($p,$u){
   q("INSERT INTO courses(title,description,category_id,level,duration,coin_price,cash_price,tutor_id,payment_type,price) VALUES(?,?,?,?,?,?,?,?,'money',0)",array_merge($p,[$u['id']]));
   q("UPDATE users SET role='teacher' WHERE id=? AND role='student'",[$u['id']]);
  });
  flash('saved');go($u['role']==='admin'&&$id?'admin.php?tab=courses':'dashboard.php');
 }catch(Throwable $ex){$error=post_error($ex);}
}
$page='courses';$title=t($id?'edit':'add');require __DIR__.'/includes/header.php';?>
<main class="container section narrow"><h1><?=e($title)?></h1><div class="panel"><?php if($error)msg($error);?><form method="post" class="form"><?php token();?>
<label><?=tr('title')?><input name="title" maxlength="150" required value="<?=e($c['title'])?>"></label>
<label><?=tr('category')?><select name="category_id" required><option value="">—</option><?php foreach($categories as $k):?><option value="<?=e($k['id'])?>" <?=$c['category_id']==$k['id']?'selected':''?>><?=tr($k['name'])?></option><?php endforeach;?></select></label>
<label><?=tr('description')?><textarea name="description" rows="5" required maxlength="5000"><?=e($c['description'])?></textarea></label>
<div class="form-row"><label><?=tr('level')?><select name="level"><?php foreach(['Beginner','Intermediate','Advanced'] as $v):?><option value="<?=e($v)?>" <?=$c['level']===$v?'selected':''?>><?=tr($v)?></option><?php endforeach;?></select></label><label><?=tr('duration')?><input name="duration" type="number" min="15" max="480" required value="<?=e($c['duration'])?>"></label></div>
<div class="form-row"><label><?=tr('coin_price')?><input name="coin_price" type="number" min="1" max="10000" required value="<?=e($c['coin_price'])?>"></label><label><?=tr('cash_price')?><input name="cash_price" type="number" min="1" max="999999.99" step="0.01" required value="<?=e($c['cash_price'])?>"></label></div>
<button class="btn"><?=tr('save')?></button><a href="dashboard.php"><?=tr('cancel')?></a></form></div></main>
<?php require __DIR__.'/includes/footer.php';?>
