<?php if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }
$flash = flash_get();
?>
<?php if ($flash): ?><div class="b3-flash <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

<?php if (($context ?? '') === 'home'): ?>
<section class="b3-hero">
  <h1><?= e(setting('home_title', setting('site_name','CipherQuill'))) ?></h1>
  <p class="b3-hero-desc"><?= e(setting('site_description','')) ?></p>
  <p class="b3-hero-sub"><?= e(setting('site_subtitle','')) ?></p>
</section>
<?php endif; ?>

<nav class="b3-cats">
  <?php foreach (($categories ?? []) as $c): ?>
    <a href="<?= e(category_url($c)) ?>" class="<?= (!empty($current_cat) && $current_cat['id']==$c['id'])?'on':'' ?>"><?= e($c['name']) ?></a>
  <?php endforeach; ?>
  <a href="<?= e(url('rss')) ?>">RSS</a>
  <a href="<?= e(url('sitemap.xml')) ?>">Sitemap</a>
</nav>

<?php if (!empty($page_title)): ?><h2 class="b3-page-title"><?= e($page_title) ?></h2><?php endif; ?>

<?php if (empty($posts)): ?>
  <div class="b3-empty"><?= ($context ?? '')==='notfound' ? '页面不存在 (404)' : '暂无文章' ?></div>
<?php else: ?>
<div class="b3-grid">
  <?php foreach ($posts as $p): $enc=(int)$p['is_encrypted']===1; ?>
  <article class="b3-card">
    <a class="b3-card-link" href="<?= e(post_url($p)) ?>">
      <h3 class="b3-card-title"><?php if((int)$p['is_pinned']===1):?><span class="b3-pin">置顶</span><?php endif;?><?= e($p['title']) ?></h3>
      <p class="b3-card-excerpt"><?= $enc ? '🔒 此文章已加密，输入密码后可阅读。' : e($p['excerpt'] ?: excerpt_from_html($p['content'],150)) ?></p>
    </a>
    <div class="b3-card-foot">
      <span><?= e(fmt_date($p['created_at'])) ?></span>
      <span><?php if($enc):?><span class="b3-lock-tag">🔒 加密</span> · <?php endif;?><?= e($p['cat_name'] ?? '未分类') ?></span>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?= $pagination ?? '' ?>
<?php endif; ?>
