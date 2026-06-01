<?php if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }
$flash = flash_get();
$tagColors = ['#e74c3c','#1a6dd0','#16a34a','#f39c12','#8e44ad','#0891b2','#db2777'];
?>
<?php if ($flash): ?><div class="b3-flash <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

<?php if (empty($posts)): ?>
  <div class="b3-empty"><?= ($context ?? '')==='notfound' ? '页面不存在 (404)' : '暂无文章' ?></div>
<?php else: ?>
<ul class="b3-minlist">
  <?php foreach ($posts as $p): $enc=(int)$p['is_encrypted']===1; $color=$tagColors[((int)$p['category_id']) % count($tagColors)]; ?>
  <li class="b3-minrow">
    <a class="b3-min-main" href="<?= e(post_url($p)) ?>">
      <span class="b3-min-title">
        <?php if((int)$p['is_pinned']===1):?><b class="b3-pin">[置顶]</b><?php endif;?>
        <?php if($enc):?>🔒 <?php endif;?>
        <?= e($p['title']) ?>
      </span>
      <?php if(!empty($p['cat_name'])):?><span class="b3-tagpill" style="background:<?= e($color) ?>"><?= e($p['cat_name']) ?></span><?php endif;?>
    </a>
    <span class="b3-min-date"><?= e(fmt_date($p['created_at'],'m-d H:i')) ?></span>
  </li>
  <?php endforeach; ?>
</ul>
<?= $pagination ?? '' ?>
<?php endif; ?>
