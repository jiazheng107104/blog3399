<?php if (!defined('BLOG3399')) { http_response_code(403); exit('Forbidden'); }
$flash = flash_get();
?>
<div class="b3-layout">
  <main class="b3-content-col">
    <?php if ($flash): ?><div class="b3-flash <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
    <?php if (!empty($page_title)): ?><h2 class="b3-page-title"><?= e($page_title) ?></h2><?php endif; ?>

    <?php if (empty($posts)): ?>
      <div class="b3-empty"><?= ($context ?? '')==='notfound' ? '页面不存在 (404)' : '暂无文章' ?></div>
    <?php else: ?>
      <?php foreach ($posts as $p): $enc=(int)$p['is_encrypted']===1; ?>
      <article class="b3-card">
        <h2 class="b3-card-title"><?php if((int)$p['is_pinned']===1):?><span class="b3-pin">置顶</span><?php endif;?><a href="<?= e(post_url($p)) ?>"><?= e($p['title']) ?></a></h2>
        <div class="b3-card-meta">
          📅 <?= e(fmt_date($p['created_at'])) ?> ·
          📁 <a href="<?= e(url('category/'.($p['cat_slug']??''))) ?>"><?= e($p['cat_name'] ?? '未分类') ?></a> ·
          👁 <?= (int)$p['views'] ?>
          <?php if($enc):?> · <span class="b3-lock-tag">🔒 加密</span><?php endif;?>
        </div>
        <p class="b3-card-excerpt"><?= $enc ? '🔒 此文章已加密，输入密码后可阅读。' : e($p['excerpt'] ?: excerpt_from_html($p['content'],170)) ?></p>
        <a class="b3-readmore" href="<?= e(post_url($p)) ?>">阅读全文 →</a>
      </article>
      <?php endforeach; ?>
      <?= $pagination ?? '' ?>
    <?php endif; ?>
  </main>

  <aside class="b3-sidebar">
    <div class="b3-side-card">
      <h3 class="b3-side-title">搜索</h3>
      <form class="b3-side-search" action="<?= e(base_url().'index.php') ?>" method="get">
        <input type="hidden" name="r" value="search">
        <input type="search" name="q" placeholder="输入关键词…" value="<?= e($search_q ?? '') ?>">
        <button type="submit">搜索</button>
      </form>
    </div>
    <div class="b3-side-card">
      <h3 class="b3-side-title">分类目录</h3>
      <ul class="b3-side-cats">
        <?php foreach (($categories ?? []) as $c): ?>
          <li><a href="<?= e(category_url($c)) ?>"><?= e($c['name']) ?></a><span><?= (int)$c['cnt'] ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="b3-side-card">
      <h3 class="b3-side-title">订阅本站</h3>
      <ul class="b3-side-links">
        <li>📡 <a href="<?= e(url('rss')) ?>">RSS 订阅</a></li>
        <li>🗺️ <a href="<?= e(url('sitemap.xml')) ?>">网站地图</a></li>
      </ul>
    </div>
  </aside>
</div>
