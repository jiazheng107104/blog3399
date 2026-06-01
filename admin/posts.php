<?php
require __DIR__ . '/_common.php';

// 操作：删除 / 切换置顶
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    $id  = (int)($_POST['id'] ?? 0);
    if ($act === 'delete' && $id) {
        db_exec('DELETE FROM posts WHERE id=?', [$id]);
        db_exec('DELETE FROM comments WHERE post_id=?', [$id]);
        flash_set('文章已删除', 'ok');
    } elseif ($act === 'pin' && $id) {
        db_exec('UPDATE posts SET is_pinned = 1-is_pinned WHERE id=?', [$id]);
        flash_set('已更新置顶状态', 'ok');
    } elseif ($act === 'toggle' && $id) {
        db_exec('UPDATE posts SET status = IF(status="published","draft","published") WHERE id=?', [$id]);
        flash_set('已更新发布状态', 'ok');
    }
    redirect('admin/posts.php' . (isset($_POST['ret']) ? '?' . $_POST['ret'] : ''));
}

$filter = $_GET['status'] ?? 'all';
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 15; $off = ($page-1)*$per;
$where = '1=1'; $params = [];
if (in_array($filter, ['published','draft'], true)) { $where = 'status=?'; $params[] = $filter; }
if ($filter === 'encrypted') { $where = 'is_encrypted=1'; }
$total = (int)db_value("SELECT COUNT(*) FROM posts WHERE $where", $params);
$posts = db_all("SELECT p.*, c.name AS cat_name FROM posts p LEFT JOIN categories c ON c.id=p.category_id
                 WHERE $where ORDER BY p.is_pinned DESC, p.created_at DESC LIMIT $per OFFSET $off", $params);
$pages = (int)ceil($total/$per);

admin_header('文章管理', 'posts');
?>
<div class="adm-toolbar">
  <div class="adm-tabs">
    <a href="?status=all" class="<?= $filter==='all'?'on':'' ?>">全部</a>
    <a href="?status=published" class="<?= $filter==='published'?'on':'' ?>">已发布</a>
    <a href="?status=draft" class="<?= $filter==='draft'?'on':'' ?>">草稿</a>
    <a href="?status=encrypted" class="<?= $filter==='encrypted'?'on':'' ?>">加密</a>
  </div>
  <a class="adm-btn" href="<?= e(admin_url('post-edit.php')) ?>">+ 写文章</a>
</div>

<table class="adm-table">
  <thead><tr><th>标题</th><th>分类</th><th>状态</th><th>阅读</th><th>时间</th><th class="ta-r">操作</th></tr></thead>
  <tbody>
  <?php foreach ($posts as $p): ?>
    <tr>
      <td>
        <?php if((int)$p['is_pinned']===1):?><span class="adm-badge red">置顶</span> <?php endif;?>
        <?php if((int)$p['is_encrypted']===1):?>🔒 <?php endif;?>
        <a href="<?= e(admin_url('post-edit.php',['id'=>$p['id']])) ?>"><?= e($p['title']) ?></a>
        <div class="adm-slug">/<?= e($p['slug']) ?></div>
      </td>
      <td><?= e($p['cat_name'] ?? '—') ?></td>
      <td><span class="adm-badge <?= $p['status']==='published'?'green':'gray' ?>"><?= $p['status']==='published'?'已发布':'草稿' ?></span></td>
      <td><?= (int)$p['views'] ?></td>
      <td><?= e(fmt_date($p['created_at'],'Y-m-d')) ?></td>
      <td class="ta-r adm-actions">
        <a href="<?= e(url('post/'.$p['slug'])) ?>" target="_blank">查看</a>
        <a href="<?= e(admin_url('post-edit.php',['id'=>$p['id']])) ?>">编辑</a>
        <form method="post" class="inline" onsubmit="return true">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="ret" value="status=<?= e($filter) ?>&page=<?= $page ?>">
          <button name="act" value="toggle" class="lnk"><?= $p['status']==='published'?'转草稿':'发布' ?></button>
          <button name="act" value="pin" class="lnk"><?= (int)$p['is_pinned']===1?'取消置顶':'置顶' ?></button>
          <button name="act" value="delete" class="lnk danger" onclick="return confirm('确定删除这篇文章及其评论？')">删除</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (empty($posts)): ?><tr><td colspan="6" class="adm-empty">没有文章</td></tr><?php endif; ?>
  </tbody>
</table>

<?php if ($pages>1): ?>
<div class="adm-pager">
  <?php for ($i=1;$i<=$pages;$i++): ?>
    <a href="?status=<?= e($filter) ?>&page=<?= $i ?>" class="<?= $i===$page?'on':'' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>
<?php admin_footer(); ?>
