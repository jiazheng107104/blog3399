<?php
require __DIR__ . '/_common.php';

$id = (int)($_GET['id'] ?? 0);
$post = null;
if ($id) {
    $post = db_one('SELECT * FROM posts WHERE id=?', [$id]);
    if (!$post) { flash_set('文章不存在', 'err'); redirect('admin/posts.php'); }
    // 加密文章在编辑时解密回显（管理员已鉴权）
    if ((int)$post['is_encrypted'] === 1) {
        $post['content'] = crypto_decrypt($post['content']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim((string)($_POST['title'] ?? ''));
    $slugIn  = trim((string)($_POST['slug'] ?? ''));
    $catId   = (int)($_POST['category_id'] ?? 0) ?: null;
    $rawHtml = (string)($_POST['content'] ?? '');
    $excerpt = trim((string)($_POST['excerpt'] ?? ''));
    $cover   = trim((string)($_POST['cover'] ?? ''));
    $encrypt = isset($_POST['is_encrypted']) ? 1 : 0;
    $allowC  = isset($_POST['allow_comment']) ? 1 : 0;
    $pinned  = isset($_POST['is_pinned']) ? 1 : 0;
    $status  = ($_POST['action'] ?? '') === 'publish' ? 'published' : 'draft';

    if ($title === '') {
        flash_set('请填写标题', 'err');
    } else {
        $clean = sanitize_post_html($rawHtml);
        // 加密文章不保存任何明文摘要，避免经摘要/SEO 泄露
        if ($encrypt) {
            $excerpt = '';
        } elseif ($excerpt === '') {
            $excerpt = excerpt_from_html($clean, 180);
        }
        $excerpt = mb_substr($excerpt, 0, 480, 'UTF-8');
        $slugBase = slugify($slugIn !== '' ? $slugIn : $title);
        $stored = $encrypt ? crypto_encrypt($clean) : $clean;
        $now = date('Y-m-d H:i:s');

        if ($id) {
            $slug = unique_slug($slugBase, 'posts', $id);
            db_exec('UPDATE posts SET title=?,slug=?,content=?,excerpt=?,cover=?,category_id=?,status=?,is_encrypted=?,allow_comment=?,is_pinned=?,updated_at=? WHERE id=?',
                [$title,$slug,$stored,$excerpt,$cover,$catId,$status,$encrypt,$allowC,$pinned,$now,$id]);
            flash_set('文章已更新', 'ok');
        } else {
            $slug = unique_slug($slugBase, 'posts', 0);
            $id = db_insert('INSERT INTO posts (title,slug,content,excerpt,cover,category_id,status,is_encrypted,allow_comment,is_pinned,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [$title,$slug,$stored,$excerpt,$cover,$catId,$status,$encrypt,$allowC,$pinned,$now,$now]);
            flash_set('文章已创建', 'ok');
        }
        redirect('admin/post-edit.php?id=' . $id);
    }
}

$cats = get_categories();
$val = function($k,$d='') use($post){ return $post[$k] ?? $d; };
admin_header($id ? '编辑文章' : '写文章', $id ? 'posts' : 'edit');
?>
<form method="post" id="postForm" class="adm-editor">
  <?= csrf_field() ?>
  <div class="adm-editor-main">
    <input class="adm-title-input" type="text" name="title" placeholder="请输入文章标题" value="<?= e($val('title')) ?>" required>

    <div class="adm-toolbar2" id="edToolbar">
      <button type="button" data-cmd="bold" title="加粗"><b>B</b></button>
      <button type="button" data-cmd="italic" title="斜体"><i>I</i></button>
      <button type="button" data-cmd="underline" title="下划线"><u>U</u></button>
      <span class="sep"></span>
      <button type="button" data-block="h2" title="标题2">H2</button>
      <button type="button" data-block="h3" title="标题3">H3</button>
      <button type="button" data-block="blockquote" title="引用">❝</button>
      <button type="button" data-cmd="insertUnorderedList" title="无序列表">•≡</button>
      <button type="button" data-cmd="insertOrderedList" title="有序列表">1≡</button>
      <span class="sep"></span>
      <button type="button" id="edLink" title="插入链接">🔗</button>
      <button type="button" id="edImage" title="插入图片">🖼️</button>
      <button type="button" id="edCode" title="代码块">&lt;/&gt;</button>
      <button type="button" id="edClear" title="清除格式">🧹</button>
    </div>
    <div id="editor" class="adm-rte" contenteditable="true"><?= $post ? $post['content'] : '' ?></div>
    <textarea name="content" id="contentField" style="display:none"></textarea>
    <p class="adm-hint">提示：从其它网站复制的内容粘贴进来时会自动清除外来字体/颜色/背景等格式，仅保留段落、换行与基本结构；代码请用「代码块」按钮，文章中的代码不会被执行。</p>
  </div>

  <aside class="adm-editor-side">
    <div class="adm-box">
      <div class="adm-box-head">发布</div>
      <div class="adm-box-body">
        <label class="adm-check"><input type="checkbox" name="is_encrypted" value="1" <?= (int)$val('is_encrypted')===1?'checked':'' ?>> 🔒 加密文章（需访问密码）</label>
        <label class="adm-check"><input type="checkbox" name="allow_comment" value="1" <?= (int)$val('allow_comment',1)===1?'checked':'' ?>> 允许评论</label>
        <label class="adm-check"><input type="checkbox" name="is_pinned" value="1" <?= (int)$val('is_pinned')===1?'checked':'' ?>> 置顶</label>
        <div class="adm-btn-row">
          <button type="submit" name="action" value="publish" class="adm-btn">立即发布</button>
          <button type="submit" name="action" value="draft" class="adm-btn ghost">保存草稿</button>
        </div>
        <?php if ($id): ?><a class="adm-view-link" href="<?= e(url('post/'.$val('slug'))) ?>" target="_blank">→ 查看文章</a><?php endif; ?>
      </div>
    </div>

    <div class="adm-box">
      <div class="adm-box-head">分类</div>
      <div class="adm-box-body">
        <select name="category_id" class="adm-input">
          <option value="">未分类</option>
          <?php foreach ($cats as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (int)$val('category_id')===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="adm-box">
      <div class="adm-box-head">自定义 URL（别名）</div>
      <div class="adm-box-body">
        <input class="adm-input" type="text" name="slug" placeholder="留空则自动生成" value="<?= e($val('slug')) ?>">
        <p class="adm-mini">支持中文/字母/数字，访问地址：/post/别名</p>
      </div>
    </div>

    <div class="adm-box">
      <div class="adm-box-head">摘要（选填）</div>
      <div class="adm-box-body">
        <textarea class="adm-input" name="excerpt" rows="3" placeholder="留空将自动从正文截取"><?= e($val('excerpt')) ?></textarea>
      </div>
    </div>

    <div class="adm-box">
      <div class="adm-box-head">封面图（选填）</div>
      <div class="adm-box-body">
        <input class="adm-input" type="text" id="coverField" name="cover" placeholder="图片 URL" value="<?= e($val('cover')) ?>">
        <button type="button" class="adm-btn sm ghost" id="pickCover" style="margin-top:8px">从图片库选择</button>
      </div>
    </div>
  </aside>
</form>

<!-- 图片库弹窗 -->
<div class="adm-modal" id="mediaModal" aria-hidden="true">
  <div class="adm-modal-box">
    <div class="adm-modal-head">
      <span>图片库</span>
      <button type="button" class="adm-modal-close" onclick="b3Media.close()">×</button>
    </div>
    <div class="adm-modal-body">
      <div class="adm-upload-row">
        <input type="file" id="mediaUpload" accept="image/*" multiple>
        <span class="adm-mini" id="uploadStatus"></span>
      </div>
      <div class="adm-media-grid" id="mediaGrid"></div>
    </div>
  </div>
</div>
<script>window.B3_CSRF = "<?= e(csrf_token()) ?>"; window.B3_MEDIA_URL = "<?= e(admin_url('media.php')) ?>"; window.B3_UPLOAD_URL = "<?= e(admin_url('upload.php')) ?>";</script>
<?php admin_footer(); ?>
