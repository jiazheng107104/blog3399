<?php
/**
 * 后台公共引导 + 布局
 */
define('BLOG3399', '1.0.0');
require dirname(__DIR__) . '/includes/bootstrap.php';
require INC_PATH . '/frontend.php'; // 复用 active_theme 等

// 登录页与登录处理不强制鉴权
$ADMIN_PUBLIC = ['login.php'];
$self = basename($_SERVER['SCRIPT_NAME'] ?? '');
if (!in_array($self, $ADMIN_PUBLIC, true)) {
    require_admin();
    require_csrf();
}

function admin_header(string $title, string $active = ''): void
{
    $admin = current_admin();
    $u = $admin['username'] ?? '';
    ?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> - CipherQuill 后台</title>
<link rel="stylesheet" href="<?= e(asset_url('css/admin.css')) ?>?v=<?= BLOG3399 ?>">
</head>
<body>
<div class="adm">
  <aside class="adm-side">
    <div class="adm-logo"><span class="dot"></span>CipherQuill</div>
    <nav class="adm-nav">
      <a href="<?= e(admin_url('index.php')) ?>" class="<?= $active==='dash'?'on':'' ?>">📊 控制台</a>
      <a href="<?= e(admin_url('posts.php')) ?>" class="<?= $active==='posts'?'on':'' ?>">📝 文章管理</a>
      <a href="<?= e(admin_url('post-edit.php')) ?>" class="<?= $active==='edit'?'on':'' ?>">✍️ 写文章</a>
      <a href="<?= e(admin_url('media.php')) ?>" class="<?= $active==='media'?'on':'' ?>">🖼️ 图片库</a>
      <a href="<?= e(admin_url('comments.php')) ?>" class="<?= $active==='comments'?'on':'' ?>">💬 评论管理</a>
      <a href="<?= e(admin_url('categories.php')) ?>" class="<?= $active==='cats'?'on':'' ?>">📁 分类管理</a>
      <a href="<?= e(admin_url('settings.php')) ?>" class="<?= $active==='settings'?'on':'' ?>">⚙️ 网站设置</a>
      <a href="<?= e(admin_url('apikeys.php')) ?>" class="<?= $active==='api'?'on':'' ?>">🔑 API 接口</a>
    </nav>
    <div class="adm-side-foot">
      <a href="<?= e(url('')) ?>" target="_blank">🌐 查看网站</a>
    </div>
  </aside>
  <div class="adm-body">
    <header class="adm-top">
      <button class="adm-burger" onclick="document.body.classList.toggle('adm-open')">☰</button>
      <h1><?= e($title) ?></h1>
      <div class="adm-user">
        <span>👤 <?= e($u) ?></span>
        <a href="<?= e(admin_url('logout.php', ['csrf'=>csrf_token()])) ?>" class="adm-logout">退出</a>
      </div>
    </header>
    <main class="adm-main">
    <?php
    $flash = flash_get();
    if ($flash) {
        echo '<div class="adm-flash ' . e($flash['type']) . '">' . e($flash['msg']) . '</div>';
    }
}

function admin_footer(): void
{
    ?>
    </main>
  </div>
</div>
<script src="<?= e(asset_url('js/admin.js')) ?>?v=<?= BLOG3399 ?>"></script>
</body>
</html>
<?php
}
