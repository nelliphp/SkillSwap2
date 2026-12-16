<?php require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/cards.php';
$search=getv('search');$category=getv('category');$params=[];
$sql=course_query().' WHERE c.visible=1 AND u.active=1';
if($search!==''){$sql.=' AND (c.title LIKE ? OR c.description LIKE ? OR u.full_name LIKE ?)';$p='%'.$search.'%';$params=[$p,$p,$p];}
if($category!==''){$sql.=' AND k.name=?';$params[]=$category;}
$courses=rows($sql.' ORDER BY c.id DESC',$params);$categories=category_list();$page='courses';require __DIR__.'/includes/header.php';?>
<main class="container section"><div class="page-head"><div><h1><?=tr('explore')?></h1><p class="muted"><?=tr('intro')?></p></div><a class="btn" href="create-course.php"><?=tr('add')?> +</a></div>
<form class="filters" method="get"><input type="search" name="search" placeholder="<?=tr('search_placeholder')?>" value="<?=e($search)?>"><select name="category"><option value=""><?=tr('all')?></option><?php foreach($categories as $c):?><option value="<?=e($c['name'])?>" <?=$c['name']===$category?'selected':''?>><?=tr($c['name'])?></option><?php endforeach;?></select><button class="btn"><?=tr('search')?></button><a class="link" href="courses.php"><?=tr('reset')?></a></form>
<div class="section-head"><h2><?=tr('available')?></h2><span class="muted"><?=count($courses)?></span></div><div class="course-grid"><?php foreach($courses as $c)course_card($c);?></div><?php if(!$courses):?><div class="empty"><?=tr('no_courses')?></div><?php endif;?></main>
<?php require __DIR__.'/includes/footer.php';?>
