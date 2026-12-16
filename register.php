<?php require __DIR__.'/includes/bootstrap.php';if($me)go('dashboard.php');
$error=null;
if(is_post()){
 check_csrf();
 $name=input('full_name');$email=input('email');$uni=input('university');$pass=isset($_POST['password'])&&is_string($_POST['password'])?$_POST['password']:'';
 try{
  if($name===''||mb_strlen($name)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150||$uni===''||mb_strlen($uni)>150||strlen($pass)<8||strlen($pass)>72||$pass!==($_POST['confirm_password']??null))fail();
  if(row('SELECT id FROM users WHERE email=?',[$email]))fail('duplicate_email');
  $uid=tx(function()use($name,$email,$uni,$pass,$pdo){
   q('INSERT INTO users(full_name,email,university,password,balance) VALUES(?,?,?,?,100)',[$name,$email,$uni,password_hash($pass,PASSWORD_DEFAULT)]);
   $id=(int)$pdo->lastInsertId();
   q("INSERT INTO transactions(user_id,amount,description) VALUES(?,100,'Welcome bonus')",[$id]);return $id;
  });
  flash('signup_ok');go('login.php');
 }catch(Throwable $ex){$error=post_error($ex);}
}
$page='signup';require __DIR__.'/includes/header.php';?>
<main class="container auth-layout"><div class="auth-side"><img src="images/skillswap-logo.png" alt="SkillSwap"><h1><?=tr('hero')?></h1><h2><?=tr('welcome_bonus')?></h2><p><?=tr('bonus_note')?></p></div>
<section class="panel"><h1><?=tr('create_account')?></h1><?php if($error)msg($error);?>
<form method="post" class="form"><?php token();?>
<label><?=tr('full_name')?><input name="full_name" required maxlength="100" value="<?=e(input('full_name'))?>" autocomplete="name"></label>
<label><?=tr('email')?><input name="email" type="email" required maxlength="150" value="<?=e(input('email'))?>" autocomplete="email"></label>
<label><?=tr('university')?><input name="university" required maxlength="150" value="<?=e(input('university'))?>"></label>
<label><?=tr('password')?><input name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<label><?=tr('confirm_password')?><input name="confirm_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<button class="btn"><?=tr('create_account')?></button></form><p class="muted"><?=tr('already')?> <a href="login.php"><?=tr('signin')?></a></p></section></main>
<?php require __DIR__.'/includes/footer.php';?>
