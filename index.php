<?php require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/cards.php';
$page='home';$latest=rows(course_query()." WHERE c.visible=1 AND u.active=1 ORDER BY c.id DESC LIMIT 3");
require __DIR__.'/includes/header.php';
$cats=[['Mathematics','math_desc','∫'],['Programming','code_desc','</>'],['Languages','lang_desc','Aa'],['SMM','smm_desc','@'],['Design','design_desc','✦']];
?>
<main>
<section class="hero"><div class="container hero-grid">
 <div><div class="eyebrow">SKILLSWAP · KYRGYZSTAN</div><h1><?=tr('hero')?></h1><p><?=tr('intro')?></p><div class="actions"><a class="btn white" href="courses.php"><?=tr('explore')?> →</a><a class="btn outline-light" href="create-course.php"><?=tr('teach')?></a></div></div>
 <div class="hero-aside"><img class="hero-image" src="images/students.jpg" alt="SkillSwap"><div><strong>100 SkillCoins</strong><p><?=tr('bonus_note')?></p><a href="<?=$me?'wallet.php':'register.php'?>"><?=tr($me?'wallet':'signup')?> →</a></div></div>
</div></section>
<section class="container section"><div class="section-head"><h2><?=tr('categories')?></h2><a href="courses.php"><?=tr('available')?> →</a></div><div class="category-grid">
<?php foreach($cats as [$name,$desc,$sym]):$img=image_for($name);?><a class="category-card" href="courses.php?category=<?=urlencode($name)?>"><div class="category-cover"><?php if($img):?><img src="<?=e($img)?>" alt="<?=tr($name)?>"><?php else:?><span><?=e($sym)?></span><?php endif;?></div><div><h3><?=tr($name)?></h3><p><?=tr($desc)?></p></div></a><?php endforeach;?>
</div></section>
<?php if($latest):?><section class="container section"><div class="section-head"><h2><?=tr('featured')?></h2><a href="courses.php"><?=tr('explore')?> →</a></div><div class="course-grid"><?php foreach($latest as $c)course_card($c);?></div></section><?php endif;?>
<section class="container section"><h2><?=tr('how')?></h2><div class="steps"><?php foreach(['how1','how2','how3'] as $i=>$k):?><div><span class="step-num">0<?=$i+1?></span><p><?=tr($k)?></p></div><?php endforeach;?></div></section>
</main>
<?php require __DIR__.'/includes/footer.php';?>
