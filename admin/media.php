<?php
require __DIR__ . '/_common.php';

// AJAX：列出图片（供编辑器弹窗使用）
if (($_GET['ajax'] ?? '') === 'list') {
    $rows = db_all('SELECT id, filename, stored, mime, size, created_at FROM media ORDER BY id DESC LIMIT 200');
    foreach ($rows as &$r) { $r['url'] = base_url() . 'uploads/' . $r['stored']; }
    json_out(['ok' => true, 'items' => $rows]);
}

// 删除图片
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $m = db_one('SELECT * FROM media WHERE id=?', [$id]);
    if ($m) {
        $path = UPLOAD_PATH . '/' . $m['stored'];
        if (is_file($path)) @unlink($path);
        db_exec('DELETE FROM media WHERE id=?', [$id]);
        if (($_POST['ajax'] ?? '') === '1') json_out(['ok' => true]);
        flash_set('图片已删除', 'ok');
    }
    redirect('admin/media.php');
}

$media = db_all('SELECT id, filename, stored, mime, size, created_at FROM media ORDER BY id DESC LIMIT 500');
admin_header('图片库', 'media');
?>
<div class="adm-toolbar">
  <div></div>
  <label class="adm-btn" for="pageUpload">+ 上传图片</label>
  <input type="file" id="pageUpload" accept="image/*" multiple style="display:none">
</div>
<p class="adm-hint" id="pageUploadStatus">支持 JPG/PNG/GIF/WEBP，单张最大 8MB。上传后的图片可在写文章时插入正文，或复制其 URL。</p>

<div class="adm-media-grid" id="pageGrid">
  <?php foreach ($media as $m): $u = base_url().'uploads/'.$m['stored']; ?>
  <div class="adm-media-item" data-id="<?= (int)$m['id'] ?>">
    <div class="thumb" style="background-image:url('<?= e($u) ?>')"></div>
    <div class="mi-name" title="<?= e($m['filename']) ?>"><?= e($m['filename']) ?></div>
    <div class="mi-actions">
      <input type="text" readonly value="<?= e($u) ?>" onclick="this.select()">
      <form method="post" onsubmit="return confirm('删除这张图片？')">
        <?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
        <button class="lnk danger" type="submit">删除</button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($media)): ?><div class="adm-empty" style="grid-column:1/-1">图片库为空</div><?php endif; ?>
</div>
<script>window.B3_CSRF = "<?= e(csrf_token()) ?>"; window.B3_UPLOAD_URL = "<?= e(admin_url('upload.php')) ?>";</script>
<?php admin_footer(); ?>
