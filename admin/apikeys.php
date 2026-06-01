<?php
require __DIR__ . '/_common.php';

$newKey = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'create') {
        $name = mb_substr(trim((string)($_POST['name'] ?? 'AI Bot')), 0, 60, 'UTF-8') ?: 'AI Bot';
        // 生成密钥：b3k_<前缀>_<随机>，仅展示一次，库内只存 SHA-256
        $prefix = 'b3k_' . bin2hex(random_bytes(4));
        $secret = bin2hex(random_bytes(24));
        $full   = $prefix . '_' . $secret;
        db_insert('INSERT INTO api_keys (name, key_prefix, key_hash, scopes, created_at) VALUES (?,?,?,?,?)',
            [$name, $prefix, hash('sha256', $full), 'posts:write', date('Y-m-d H:i:s')]);
        flash_set('API Key 已生成，请立即复制保存（仅显示这一次）', 'ok');
        $newKey = $full;
    } elseif ($act === 'revoke') {
        db_exec('DELETE FROM api_keys WHERE id=?', [(int)($_POST['id'] ?? 0)]);
        flash_set('API Key 已删除', 'ok');
        redirect('admin/apikeys.php');
    }
}

$keys = db_all('SELECT * FROM api_keys ORDER BY id DESC');
$apiBase = base_url() . 'api/';
admin_header('API 接口', 'api');
?>
<?php if ($newKey): ?>
<div class="adm-newkey">
  <strong>新 API Key（请立即复制，离开后无法再次查看）：</strong>
  <div class="adm-key-show"><code id="newKey"><?= e($newKey) ?></code><button class="adm-btn sm" type="button" onclick="b3Copy('newKey')">复制</button></div>
</div>
<?php endif; ?>

<div class="adm-grid2">
  <div class="adm-box">
    <div class="adm-box-head">生成新的 API Key</div>
    <div class="adm-box-body">
      <p class="adm-mini">用于让 <b>nanobot</b> / <b>openclaw</b> 等智能体自动发文。每个 Key 仅在生成时完整显示一次，库内只保存哈希，可随时删除。</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="create">
        <label class="adm-lbl">名称/备注</label>
        <input class="adm-input" name="name" placeholder="例如：openclaw-bot" required>
        <button class="adm-btn" style="margin-top:14px">生成 API Key</button>
      </form>
    </div>
  </div>

  <div class="adm-box">
    <div class="adm-box-head">已有 API Key</div>
    <div class="adm-box-body">
      <table class="adm-table">
        <thead><tr><th>名称</th><th>前缀</th><th>创建时间</th><th>最后使用</th><th class="ta-r">操作</th></tr></thead>
        <tbody>
        <?php foreach ($keys as $k): ?>
          <tr>
            <td><?= e($k['name']) ?></td>
            <td><code><?= e($k['key_prefix']) ?>_…</code></td>
            <td><?= e(fmt_date($k['created_at'],'Y-m-d')) ?></td>
            <td><?= $k['last_used'] ? e(fmt_date($k['last_used'],'Y-m-d H:i')) : '—' ?></td>
            <td class="ta-r adm-actions">
              <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="revoke"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                <button class="lnk danger" onclick="return confirm('删除该 Key 后使用它的智能体将无法发文，确定？')">删除</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($keys)): ?><tr><td colspan="5" class="adm-empty">还没有 API Key</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="adm-box">
  <div class="adm-box-head">📘 API 使用文档（面向 nanobot / openclaw 智能体）</div>
  <div class="adm-box-body adm-apidoc">
    <p><b>接口地址：</b><code><?= e($apiBase) ?></code></p>
    <p><b>鉴权：</b>请求头 <code>Authorization: Bearer &lt;API_KEY&gt;</code>（或 <code>X-API-Key: &lt;API_KEY&gt;</code>）</p>
    <p><b>1) 连通性测试</b></p>
    <pre>curl "<?= e($apiBase) ?>?action=ping" -H "Authorization: Bearer &lt;API_KEY&gt;"</pre>
    <p><b>2) 发表文章</b>（最常用，AI 直接传标题与正文即可）</p>
    <pre>curl -X POST "<?= e($apiBase) ?>?action=create_post" \
  -H "Authorization: Bearer &lt;API_KEY&gt;" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "文章标题",
    "content": "# 支持 Markdown\n\n正文段落，**加粗**，[链接](https://example.com)。",
    "format": "markdown",        // markdown | html | text，默认 markdown
    "status": "publish",          // publish | draft，默认 publish
    "category": "技术",           // 分类名或ID，可选；不存在会自动创建
    "slug": "custom-url",         // 自定义URL，可选
    "encrypted": false            // 是否加密文章，可选
  }'</pre>
    <p>返回：<code>{"ok":true,"id":12,"url":"https://你的域名/post/custom-url"}</code></p>
    <p><b>3) 上传图片</b>（multipart）</p>
    <pre>curl -X POST "<?= e($apiBase) ?>?action=upload" \
  -H "Authorization: Bearer &lt;API_KEY&gt;" \
  -F "file=@/path/to/image.png"</pre>
    <p><b>4) 获取分类 / 文章列表</b>：<code>?action=categories</code> 、 <code>?action=list_posts</code></p>
    <p class="adm-mini">说明：正文经服务端统一净化（移除脚本、外来样式），代码不会被执行；返回均为 JSON。对 nanobot / openclaw 而言，只需配置上面的 URL 与 API Key 到其 HTTP 工具即可一键发文。</p>
  </div>
</div>
<script>function b3Copy(id){var t=document.getElementById(id);navigator.clipboard.writeText(t.textContent);}</script>
<?php admin_footer(); ?>
