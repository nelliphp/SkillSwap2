<?php
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/video.php';
$u=auth();$id=(int)getv('booking');
try{$b=video_booking($id,(int)$u['id']);}catch(Throwable $ex){http_response_code(403);exit(tr('denied'));}
$page='dashboard';$title=t('video_class');require __DIR__.'/includes/header.php';
$keys=['video_local','video_wait','video_connected','video_error','video_screen','video_stop_screen','video_camera','video_mic','video_join','video_leave'];
$labels=[];foreach($keys as $key)$labels[$key]=t($key);
?>
<link rel="stylesheet" href="css/video.css">
<main class="container section video-class"><a class="crumb" href="dashboard.php">← <?=tr('dashboard')?></a>
<div class="page-head"><div><p class="meta"><?=tr('video_class')?></p><h1><?=e($b['title'])?></h1><p class="muted"><?=e($b['lesson_date'])?> · <?=e($b['tutor_name'])?></p></div><span class="video-count" id="video-count">0 / 6</span></div>
<p class="muted"><?=tr('video_hint')?></p>
<div class="video-stage" id="video-stage"><div class="video-tile local-tile"><video id="local-video" autoplay playsinline muted></video><span><?=tr('video_local')?></span></div></div>
<div class="video-controls">
<button type="button" class="btn" id="video-join"><?=tr('video_join')?></button>
<button type="button" class="btn secondary" id="video-camera" disabled><?=tr('video_camera')?></button>
<button type="button" class="btn secondary" id="video-mic" disabled><?=tr('video_mic')?></button>
<button type="button" class="btn secondary" id="video-share" disabled><?=tr('video_screen')?></button>
<button type="button" class="btn danger" id="video-leave" disabled><?=tr('video_leave')?></button>
</div><p role="status" id="video-status" class="muted"><?=tr('video_wait')?></p>
</main>
<script id="video-config" type="application/json"><?=json_encode(['booking'=>$id,'peer'=>bin2hex(random_bytes(16)),'csrf'=>csrf(),'labels'=>$labels],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?></script>
<script src="js/video.js" defer></script>
<?php require __DIR__.'/includes/footer.php';?>
