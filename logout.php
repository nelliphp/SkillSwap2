<?php require __DIR__.'/includes/bootstrap.php';if(!is_post())go('index.php');check_csrf();
$language=$lang;$_SESSION=[];session_regenerate_id(true);$_SESSION['lang']=$language;go('login.php');
