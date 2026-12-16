<?php require __DIR__.'/includes/bootstrap.php';if($me)go('dashboard.php');
$error=null;
if(is_post()){check_csrf();$u=row('SELECT * FROM users WHERE email=? AND active=1',[input('email')]);
 if($u&&is_string($_POST['password']??null)&&password_verify($_POST['password'],$u['password'])){session_regenerate_id(true);$_SESSION['user_id']=(int)$u['id'];unset($_SESSION['csrf']);go('dashboard.php');}
 $error='bad_login';
}
$page='signin';require __DIR__.'/includes/header.php';?>
<main class="container auth-layout"><div class="auth-side"><img src="images/skillswap-logo.png" alt="SS"><h1><?=tr('hero')?></h1><p><?=tr('intro')?></p></div><section class="panel"><h1><?=tr('signin')?></h1><?php if($error)msg($error);?><form method="post" class="form"><?php token();?><label><?=tr('email')?><input type="email" name="email" required autocomplete="email" value="<?=e(input('email'))?>"></label><label><?=tr('password')?><input name="password" type="password" required autocomplete="current-password"></label><button class="btn"><?=tr('signin')?></button></form><p class="muted"><?=tr('no_account')?> <a href="register.php"><?=tr('signup')?></a></p></section></main>
<?php require __DIR__.'/includes/footer.php';?>
