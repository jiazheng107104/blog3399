<?php
require __DIR__ . '/_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    $id  = (int)($_POST['id'] ?? 0);
    if ($act === 'delete' && $id) { db_exec('DELETE FROM comments WHERE id=?', [$id]); flash_set('评论已删除','ok'); }
    elseif ($act === 'approve' && $id) { db_exec('UPDATE comments SET status="approved" WHERE id=?', [$id]); flash_set('已通过','ok'); }
    elseif ($act === 'spam' && $id) { db_exec('UPDATE comments SET status="spam" WHERE id=?', [$id]); flash_set('已标记垃圾','ok'); }
    elseif ($act === 'toggle_comments') {
        set_setting('comments_enabled', (int)setting('comments_enabled',1)===1 ? '0' : '1');
        flash_set('全站评论开关已更新','ok');
    } elseif ($act === 'toggle_review') {
        set_setting('comment_review', (int)setting('comment_review',0)===1 ? '0' : '1');
        flash_set('评论审核开关已更新','ok');
    }
    redirect('admin/comments.php' . (isset($_POST['ret']) ? '?'.$_POST['ret'] : ''));
}

$filter = $_GET['s'] ?? 'all';
$where = '1=1'; $params = [];
if (in_array($filter,['approved','pending','spam'],true)) { $where='c.status=?'; $params[]=$filter; }
$rows = db_all("SELECT c.*, p.title AS ptitle, p.slug AS pslug FROM comments c LEFT JOIN posts p ON p.id=c.post_id
                WHERE $where ORDER BY c.created_at DESC LIMIT 300", $params);

$cEnabled = (int)setting('comments_enabled',1)===1;
$cReview  = (int)setting('comment_review',0)===1;

admin_header('评论管理', 'comments');
?>
<div class="adm-panel">
  <div class="adm-panel-head"><h2>评论设置</h2></div>
  <div class="adm-box-body" style="display:flex;gap:24px;flex-wrap:wrap">
    <form method="post" class="inline"><?= csrf_field() ?>
      <button name="act" value="toggle_comments" class="adm-btn sm <?= $cEnabled?'':'ghost' ?>"><?= $cEnabled?'✅ 全站评论：开启':'❌ 全站评论：关闭' ?></button>
    </form>
    <form method="post" class="inline"><?= csrf_field() ?>
      <button name="act" value="toggle_review" class="adm-btn sm <?= $cReview?'':'ghost' ?>"><?= $cReview?'🛡️ 评论审核：开启':'评论审核：关闭' ?></button>
    </form>
  </div>
</div>

<div class="adm-tabs" style="margin:18px 0">
  <a href="?s=all" class="<?= $filter==='all'?'on':'' ?>">全部</a>
  <a href="?s=approved" class="<?= $filter==='approved'?'on':'' ?>">已通过</a>
  <a href="?s=pending" class="<?= $filter==='pending'?'on':'' ?>">待审核</a>
  <a href="?s=spam" class="<?= $filter==='spam'?'on':'' ?>">垃圾</a>
</div>

<table class="adm-table">
  <thead><tr><th>昵称</th><th>内容</th><th>文章</th><th>状态</th><th>时间</th><th class="ta-r">操作</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $c): ?>
    <tr>
      <td>
        <?= e($c['nickname']) ?>
        <?php if(!empty($c['website'])):?><div class="adm-slug"><?= e($c['website']) ?></div><?php endif;?>
        <div class="adm-slug"><?= e($c['ip']) ?></div>
      </td>
      <td class="adm-c-content"><?= nl2br(e($c['content'])) ?></td>
      <td><?php if($c['pslug']):?><a href="<?= e(url('post/'.$c['pslug'])) ?>" target="_blank"><?= e(mb_substr($c['ptitle']??'',0,18,'UTF-8')) ?></a><?php else:?>—<?php endif;?></td>
      <td><span class="adm-badge <?= $c['status']==='approved'?'green':($c['status']==='spam'?'red':'gray') ?>"><?= ['approved'=>'已通过','pending'=>'待审','spam'=>'垃圾'][$c['status']] ?? $c['status'] ?></span></td>
      <td><?= e(fmt_date($c['created_at'],'Y-m-d H:i')) ?></td>
      <td class="ta-r adm-actions">
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="ret" value="s=<?= e($filter) ?>">
          <?php if($c['status']!=='approved'):?><button name="act" value="approve" class="lnk">通过</button><?php endif;?>
          <?php if($c['status']!=='spam'):?><button name="act" value="spam" class="lnk">垃圾</button><?php endif;?>
          <button name="act" value="delete" class="lnk danger" onclick="return confirm('删除这条评论？')">删除</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (empty($rows)): ?><tr><td colspan="6" class="adm-empty">没有评论</td></tr><?php endif; ?>
  </tbody>
</table>
<?php admin_footer(); ?>
