<?php
require __DIR__.'/includes/bootstrap.php';$u=auth();$id=(int)getv('id');
$b=row(booking_query().' WHERE b.id=? AND b.pay_method=?',[$id,'demo']);
if(!$b||($u['role']!=='admin'&&(int)$u['id']!==(int)$b['student_id']&&(int)$u['id']!==(int)$b['tutor_id'])){http_response_code(403);exit(tr('denied'));}
$page='dashboard';$title=t('receipt');require __DIR__.'/includes/header.php';?>
<main class="container section"><a class="crumb" href="dashboard.php">← <?=tr('dashboard')?></a><article class="panel" style="max-width:660px;margin:auto">
<p class="meta">SkillSwap · #<?=e($b['id'])?></p><h1><?=tr('receipt')?></h1><h2><?=money($b['cash_amount'])?> <?=tr('som')?></h2><p class="notice info"><?=tr('demo_notice')?></p>
<dl><dt><?=tr('title')?></dt><dd><?=e($b['title'])?></dd><dt><?=tr('student')?></dt><dd><?=e($b['student_name'])?></dd><dt><?=tr('tutor')?></dt><dd><?=e($b['tutor_name'])?></dd><dt><?=tr('date')?></dt><dd><?=e($b['lesson_date'])?></dd><dt><?=tr('status')?></dt><dd><?=tr($b['payment_state'])?> · <?=tr($b['status'])?></dd></dl>
<button class="btn" onclick="window.print()"><?=tr('print_receipt')?></button>
</article></main><?php require __DIR__.'/includes/footer.php';?>
