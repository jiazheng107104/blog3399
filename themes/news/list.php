<?php if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }
$flash = flash_get();
?>
<?php if ($flash): ?><div class="b3-flash <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
<?php if (!empty($page_title)): ?><h2 class="b3-page-title"><?= e($page_title) ?></h2><?php endif; ?>

<?php if (empty($posts)): ?>
  <div class="b3-empty"><?= ($context ?? '')==='notfound' ? '页面不存在 (404)' : '暂无文章' ?></div>
<?php else: ?>
<div class="b3-newslist">
  <?php foreach ($posts as $p): $enc=(int)$p['is_encrypted']===1; ?>
  <a class="b3-newsrow" href="<?= e(post_url($p)) ?>">
    <span class="b3-news-title">
      <?php if((int)$p['is_pinned']===1):?><em class="b3-pin">置顶</em><?php endif;?>
      <?php if($enc):?><span class="b3-lock-tag">🔒</span><?php endif;?>
      <?= e($p['title']) ?>
    </span>
    <span class="b3-news-time"><?= e(fmt_date($p['created_at'],'H:i')) ?></span>
  </a>
  <?php endforeach; ?>
</div>
<?= $pagination ?? '' ?>
<?php endif; ?>
