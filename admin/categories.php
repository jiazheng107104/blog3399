<?php
require __DIR__ . '/_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'add') {
        $name = trim((string)($_POST['name'] ?? ''));
        $slug = slugify(trim((string)($_POST['slug'] ?? '')) ?: $name);
        if ($name !== '' && $slug !== '') {
            $slug = unique_slug($slug, 'categories', 0);
            db_insert('INSERT INTO categories (name, slug, sort_order) VALUES (?,?,?)',
                [$name, $slug, (int)db_value('SELECT COALESCE(MAX(sort_order),0)+1 FROM categories')]);
            flash_set('分类已添加', 'ok');
        } else { flash_set('请填写分类名', 'err'); }
    } elseif ($act === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $slug = slugify(trim((string)($_POST['slug'] ?? '')) ?: $name);
        if ($id && $name !== '') {
            $slug = unique_slug($slug, 'categories', $id);
            db_exec('UPDATE categories SET name=?, slug=? WHERE id=?', [$name, $slug, $id]);
            flash_set('分类已更新', 'ok');
        }
    } elseif ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        db_exec('UPDATE posts SET category_id=NULL WHERE category_id=?', [$id]);
        db_exec('DELETE FROM categories WHERE id=?', [$id]);
        flash_set('分类已删除', 'ok');
    }
    redirect('admin/categories.php');
}

$cats = db_all('SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id=c.id) AS cnt FROM categories c ORDER BY c.sort_order, c.id');
admin_header('分类管理', 'cats');
?>
<div class="adm-grid2">
  <div class="adm-box">
    <div class="adm-box-head">添加分类</div>
    <div class="adm-box-body">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="add">
        <label class="adm-lbl">分类名称</label>
        <input class="adm-input" name="name" required>
        <label class="adm-lbl">别名（slug，选填）</label>
        <input class="adm-input" name="slug" placeholder="留空自动生成">
        <button class="adm-btn" style="margin-top:14px">添加</button>
      </form>
    </div>
  </div>
  <div class="adm-box">
    <div class="adm-box-head">全部分类</div>
    <div class="adm-box-body">
      <table class="adm-table">
        <thead><tr><th>名称</th><th>别名</th><th>文章</th><th class="ta-r">操作</th></tr></thead>
        <tbody>
        <?php foreach ($cats as $c): ?>
          <tr>
            <form method="post" class="inline-row"><?= csrf_field() ?><input type="hidden" name="act" value="edit"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <td><input class="adm-input sm" name="name" value="<?= e($c['name']) ?>"></td>
              <td><input class="adm-input sm" name="slug" value="<?= e($c['slug']) ?>"></td>
              <td><?= (int)$c['cnt'] ?></td>
              <td class="ta-r adm-actions">
                <button class="lnk" type="submit">保存</button>
            </form>
                <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                  <button class="lnk danger" onclick="return confirm('删除该分类？该分类下文章将变为未分类')">删除</button>
                </form>
              </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php admin_footer(); ?>
