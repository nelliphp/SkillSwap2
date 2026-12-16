<?php
$page=$page??'home';
$title=$title??t($page);
$query=$_GET;unset($query['lang']);
$unread=$me?(int)q('SELECT COUNT(*) FROM messages WHERE recipient_id=? AND read_at IS NULL',[$me['id']])->fetchColumn():0;
?>
<!doctype html>
<html lang="<?=e($lang)?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($title)?> · SkillSwap</title>
<link rel="icon" href="images/skillswap-logo.png"><link rel="stylesheet" href="css/style.css">
<script defer src="js/app.js"></script>
</head>
<body>
<header class="header">
 <div class="nav-inner">
  <a class="brand" href="index.php"><img src="images/skillswap-logo.png" alt="SS"><span>SkillSwap<small>Learn. Teach. Grow.</small></span></a>
  <nav aria-label="Navigation">
   <a class="<?=$page==='home'?'selected':''?>" href="index.php"><?=tr('home')?></a>
   <a class="<?=$page==='courses'?'selected':''?>" href="courses.php"><?=tr('courses')?></a>
   <?php if($me): ?>
    <a class="<?=$page==='dashboard'?'selected':''?>" href="dashboard.php"><?=tr('dashboard')?></a>
    <a class="<?=$page==='chat'?'selected':''?>" href="chat.php"><?=tr('chat')?><?php if($unread):?><span class="count"><?=e($unread)?></span><?php endif;?></a>
    <a class="balance-pill" href="wallet.php" title="<?=tr('wallet')?>">◉ <?=e($me['balance'])?> SC</a>
    <?php if($me['role']==='admin'):?><a href="admin.php"><?=tr('admin')?></a><?php endif;?>
   <?php endif;?>
  </nav>
  <div class="nav-actions">
   <form method="get" class="language" action="<?=e(basename($_SERVER['SCRIPT_NAME']))?>">
    <?php foreach($query as $k=>$v): if(is_scalar($v)):?><input type="hidden" name="<?=e($k)?>" value="<?=e($v)?>"><?php endif;endforeach;?>
    <select aria-label="Language" name="lang" onchange="this.form.submit()">
    <?php foreach(['ru'=>'RU · Рус','tr'=>'TR · Türkçe','ky'=>'KY · Кыргызча','en'=>'EN · English'] as $k=>$label):?><option value="<?=e($k)?>" <?=$lang===$k?'selected':''?>><?=e($label)?></option><?php endforeach;?>
    </select><noscript><button type="submit">OK</button></noscript>
   </form>
   <?php if(!$me):?><a href="login.php"><?=tr('signin')?></a><a class="btn small" href="register.php"><?=tr('signup')?></a>
   <?php else:?><form action="logout.php" method="post"><?php token();?><button class="link" type="submit"><?=tr('logout')?></button></form><?php endif;?>
  </div>
 </div>
</header>
<?php if(isset($_SESSION['flash'])): $f=$_SESSION['flash'];unset($_SESSION['flash']);?><div class="container flash"><?php msg($f[0],$f[1]);?></div><?php endif;?>
