<?php
function course_card(array $c): void {
 $img=image_for($c['category_name']);
 $symbols=['Mathematics'=>'∫','Programming'=>'</>','Languages'=>'Aa','SMM'=>'@','Marketing'=>'@','Design'=>'✦'];
 ?>
 <article class="course-card">
  <a class="cover" href="course-details.php?id=<?=(int)$c['id']?>">
   <?php if($img):?><img loading="lazy" src="<?=e($img)?>" alt="<?=tr($c['category_name'])?>"><?php else:?><span class="cover-symbol"><?=e($symbols[$c['category_name']]??'SS')?></span><?php endif;?>
   <span class="cover-label"><?=tr($c['category_name'])?></span>
  </a>
  <div class="card-content"><div class="meta"><?=tr($c['level'])?> · <?=tr('online')?> · <?=e($c['duration'])?> <?=tr('mins')?></div>
   <h3><a href="course-details.php?id=<?=(int)$c['id']?>"><?=e($c['title'])?></a></h3>
   <p class="muted"><?=e($c['tutor_name'])?> <?php if((int)$c['review_count']>0):?>· <span class="star">★</span> <?=number_format((float)$c['avg_rating'],1)?> (<?=e($c['review_count'])?>)<?php endif;?></p>
   <div class="card-bottom"><strong>◉ <?=e($c['coin_price'])?> SC <span class="muted">/ <?=money($c['cash_price'])?> <?=tr('som')?></span></strong><a href="course-details.php?id=<?=(int)$c['id']?>" class="arrow" aria-label="<?=tr('view')?>">↗</a></div>
  </div>
 </article>
 <?php
}
