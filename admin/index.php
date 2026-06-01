<?php
require __DIR__ . '/_common.php';

$stats = [
    'posts'     => (int)db_value('SELECT COUNT(*) FROM posts'),
    'published' => (int)db_value('SELECT COUNT(*) FROM posts WHERE status="published"'),
    'drafts'    => (int)db_value('SELECT COUNT(*) FROM posts WHERE status="draft"'),
    'encrypted' => (int)db_value('SELECT COUNT(*) FROM posts WHERE is_encrypted=1'),
    'comments'  => (int)db_value('SELECT COUNT(*) FROM comments'),
    'pending'   => (int)db_value('SELECT COUNT(*) FROM comments WHERE status="pending"'),
    'media'     => (int)db_value('SELECT COUNT(*) FROM media'),
    'views'     => (int)db_value('SELECT COALESCE(SUM(views),0) FROM posts'),
];
$recent = db_all('SELECT id,title,slug,status,created_at,views FROM posts ORDER BY created_at DESC LIMIT 8');

admin_header('控制台', 'dash');
?>
<div class="adm-cards">
  <div class="adm-card"><div class="num"><?= $stats['posts'] ?></div><div class="lbl">文章总数</div></div>
  <div class="adm-card"><div class="num"><?= $stats['published'] ?></div><div class="lbl">已发布</div></div>
  <div class="adm-card"><div class="num"><?= $stats['drafts'] ?></div><div class="lbl">草稿</div></div>
  <div class="adm-card"><div class="num"><?= $stats['encrypted'] ?></div><div class="lbl">加密文章</div></div>
  <div class="adm-card"><div class="num"><?= $stats['comments'] ?></div><div class="lbl">评论<?php if($stats['pending']):?> <em>(<?= $stats['pending'] ?>待审)</em><?php endif;?></div></div>
  <div class="adm-card"><div class="num"><?= $stats['media'] ?></div><div class="lbl">图片</div></div>
  <div class="adm-card"><div class="num"><?= $stats['views'] ?></div><div class="lbl">总阅读量</div></div>
  <div class="adm-card"><div class="num"><?= e(active_theme()) ?></div><div class="lbl">当前主题</div></div>
</div>

<div class="adm-panel">
  <div class="adm-panel-head"><h2>最近文章</h2><a class="adm-btn sm" href="<?= e(admin_url('post-edit.php')) ?>">写文章</a></div>
  <table class="adm-table">
    <thead><tr><th>标题</th><th>状态</th><th>阅读</th><th>时间</th><th>操作</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $p): ?>
      <tr>
        <td><a href="<?= e(admin_url('post-edit.php',['id'=>$p['id']])) ?>"><?= e($p['title']) ?></a></td>
        <td><span class="adm-badge <?= $p['status']==='published'?'green':'gray' ?>"><?= $p['status']==='published'?'已发布':'草稿' ?></span></td>
        <td><?= (int)$p['views'] ?></td>
        <td><?= e(fmt_date($p['created_at'],'Y-m-d H:i')) ?></td>
        <td><a href="<?= e(url('post/'.$p['slug'])) ?>" target="_blank">查看</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($recent)): ?><tr><td colspan="5" class="adm-empty">还没有文章</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php admin_footer(); ?>
