<?php
require __DIR__ . '/_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'general') {
        set_setting('site_name', mb_substr(trim((string)($_POST['site_name'] ?? 'CipherQuill')),0,80,'UTF-8'));
        set_setting('home_title', mb_substr(trim((string)($_POST['home_title'] ?? '')),0,80,'UTF-8'));
        set_setting('site_subtitle', mb_substr(trim((string)($_POST['site_subtitle'] ?? '')),0,160,'UTF-8'));
        set_setting('site_description', mb_substr(trim((string)($_POST['site_description'] ?? '')),0,300,'UTF-8'));
        $bg = trim((string)($_POST['bg_color'] ?? '#ffffff'));
        if (!preg_match('/^#[0-9a-fA-F]{3,8}$/', $bg)) $bg = '#ffffff';
        set_setting('bg_color', $bg);
        $ppp = (int)($_POST['posts_per_page'] ?? 9); $ppp = max(1, min(50, $ppp));
        set_setting('posts_per_page', (string)$ppp);
        set_setting('pretty_urls', isset($_POST['pretty_urls']) ? '1' : '0');
        flash_set('基本设置已保存', 'ok');

    } elseif ($act === 'article') {
        $ff = in_array($_POST['article_font_family'] ?? 'serif', ['serif','sans','kai'], true) ? $_POST['article_font_family'] : 'serif';
        set_setting('article_font_family', $ff);
        $fs = (int)($_POST['article_font_size'] ?? 18); $fs = max(12, min(30, $fs));
        set_setting('article_font_size', (string)$fs);
        set_setting('article_bold', isset($_POST['article_bold']) ? '1' : '0');
        flash_set('文章显示设置已保存', 'ok');

    } elseif ($act === 'theme') {
        $t = preg_replace('/[^a-z0-9_\-]/i', '', (string)($_POST['active_theme'] ?? 'starter'));
        if (is_dir(THEME_PATH . '/' . $t)) { set_setting('active_theme', $t); flash_set('主题已切换为 '.$t, 'ok'); }
        else flash_set('主题不存在', 'err');

    } elseif ($act === 'encpass') {
        $p1 = (string)($_POST['enc_pass'] ?? '');
        $p2 = (string)($_POST['enc_pass2'] ?? '');
        if (strlen($p1) < 6) flash_set('博文访问密码至少 6 位', 'err');
        elseif ($p1 !== $p2) flash_set('两次输入不一致', 'err');
        else { set_setting('encrypted_password_hash', password_hash($p1, PASSWORD_DEFAULT)); flash_set('博文访问密码已更新', 'ok'); }

    } elseif ($act === 'notify') {
        set_setting('notify_enabled', isset($_POST['notify_enabled']) ? '1' : '0');
        set_setting('notify_text', mb_substr(trim((string)($_POST['notify_text'] ?? '')),0,200,'UTF-8'));
        $nu = trim((string)($_POST['notify_url'] ?? ''));
        if ($nu !== '' && !preg_match('#^https?://#i', $nu)) $nu = '';
        set_setting('notify_url', $nu);
        flash_set('通知设置已保存', 'ok');

    } elseif ($act === 'ads') {
        set_setting('ad_slot1', (string)($_POST['ad_slot1'] ?? ''));
        set_setting('ad_slot2', (string)($_POST['ad_slot2'] ?? ''));
        set_setting('ad_slot3', (string)($_POST['ad_slot3'] ?? ''));
        flash_set('广告位已保存', 'ok');

    } elseif ($act === 'analytics') {
        set_setting('analytics_code', (string)($_POST['analytics_code'] ?? ''));
        flash_set('统计代码已保存', 'ok');

    } elseif ($act === 'account') {
        $admin = current_admin();
        $cur = (string)($_POST['cur_pass'] ?? '');
        $newUser = trim((string)($_POST['new_user'] ?? ''));
        $newPass = (string)($_POST['new_pass'] ?? '');
        $row = db_one('SELECT * FROM users WHERE id=?', [$admin['id']]);
        if (!$row || !password_verify($cur, $row['password_hash'])) {
            flash_set('当前密码错误', 'err');
        } else {
            if ($newUser !== '' && $newUser !== $row['username']) {
                $exists = db_value('SELECT id FROM users WHERE username=? AND id<>?', [$newUser, $admin['id']]);
                if ($exists) { flash_set('用户名已被占用', 'err'); redirect('admin/settings.php'); }
                db_exec('UPDATE users SET username=? WHERE id=?', [$newUser, $admin['id']]);
                $_SESSION['admin_user'] = $newUser;
            }
            if ($newPass !== '') {
                if (strlen($newPass) < 6) { flash_set('新密码至少 6 位', 'err'); redirect('admin/settings.php'); }
                db_exec('UPDATE users SET password_hash=? WHERE id=?', [password_hash($newPass, PASSWORD_DEFAULT), $admin['id']]);
            }
            flash_set('账号信息已更新', 'ok');
        }
    }
    redirect('admin/settings.php');
}

$themes = [
    'starter' => ['卡片网格风格','暖米色 · 文艺纸质（参考：平安博客）'],
    'classic' => ['经典双栏风格','左宽右窄 · 侧边栏（参考：月光博客）'],
    'news'    => ['新闻资讯风格','双列快讯 · 红色门户（参考：IT之家）'],
    'minimal' => ['极简标签列表','红色导航 · 彩色标签（参考：MAOC.CC）'],
];
$cur = active_theme();
admin_header('网站设置', 'settings');
?>
<div class="adm-settings">

  <div class="adm-box">
    <div class="adm-box-head">🎨 主题选择（当前：<?= e($cur) ?>）</div>
    <div class="adm-box-body">
      <form method="post" class="adm-themes"><?= csrf_field() ?><input type="hidden" name="act" value="theme">
        <?php foreach ($themes as $k => $t): ?>
          <label class="adm-theme-card <?= $cur===$k?'on':'' ?>">
            <input type="radio" name="active_theme" value="<?= e($k) ?>" <?= $cur===$k?'checked':'' ?>>
            <div class="tc-prev tc-<?= e($k) ?>"></div>
            <div class="tc-name"><?= e($t[0]) ?></div>
            <div class="tc-desc"><?= e($t[1]) ?></div>
          </label>
        <?php endforeach; ?>
        <div style="flex-basis:100%"><button class="adm-btn" style="margin-top:8px">应用主题</button></div>
      </form>
    </div>
  </div>

  <div class="adm-box">
    <div class="adm-box-head">⚙️ 基本设置</div>
    <div class="adm-box-body">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="general">
        <div class="adm-form-grid">
          <div><label class="adm-lbl">网站名称（站点标识）</label><input class="adm-input" name="site_name" value="<?= e(setting('site_name','CipherQuill')) ?>"></div>
          <div><label class="adm-lbl">首页大标题</label><input class="adm-input" name="home_title" value="<?= e(setting('home_title','')) ?>" placeholder="留空则使用网站名称"></div>
          <div><label class="adm-lbl">副标题</label><input class="adm-input" name="site_subtitle" value="<?= e(setting('site_subtitle','')) ?>"></div>
          <div><label class="adm-lbl">首页背景色</label><input class="adm-input" type="color" name="bg_color" value="<?= e(setting('bg_color','#ffffff')) ?>" style="height:42px;padding:4px"></div>
          <div><label class="adm-lbl">每页文章数</label><input class="adm-input" type="number" name="posts_per_page" min="1" max="50" value="<?= e(setting('posts_per_page','9')) ?>"></div>
          <div><label class="adm-lbl">SEO 网站描述</label><input class="adm-input" name="site_description" value="<?= e(setting('site_description','')) ?>"></div>
        </div>
        <label class="adm-check" style="margin-top:12px"><input type="checkbox" name="pretty_urls" value="1" <?= (int)setting('pretty_urls',0)===1?'checked':'' ?>> 启用伪静态美化 URL（需先在宝塔设置伪静态规则，详见说明书；不勾选则用兼容模式，无需任何配置即可访问）</label>
        <button class="adm-btn" style="margin-top:14px">保存基本设置</button>
      </form>
    </div>
  </div>

  <div class="adm-box">
    <div class="adm-box-head">📰 文章正文显示</div>
    <div class="adm-box-body">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="article">
        <div class="adm-form-grid">
          <div><label class="adm-lbl">正文字体</label>
            <select class="adm-input" name="article_font_family">
              <option value="serif" <?= setting('article_font_family','serif')==='serif'?'selected':'' ?>>宋体/衬线（类似新华网，推荐）</option>
              <option value="sans" <?= setting('article_font_family')==='sans'?'selected':'' ?>>微软雅黑/无衬线</option>
              <option value="kai" <?= setting('article_font_family')==='kai'?'selected':'' ?>>楷体</option>
            </select>
          </div>
          <div><label class="adm-lbl">正文字号（px）</label><input class="adm-input" type="number" name="article_font_size" min="12" max="30" value="<?= e(setting('article_font_size','18')) ?>"></div>
        </div>
        <label class="adm-check" style="margin-top:12px"><input type="checkbox" name="article_bold" value="1" <?= (int)setting('article_bold',0)===1?'checked':'' ?>> 正文加粗加黑</label>
        <button class="adm-btn" style="margin-top:14px">保存显示设置</button>
      </form>
    </div>
  </div>

  <div class="adm-box">
    <div class="adm-box-head">🔒 加密博文访问密码（强加密，全站统一）</div>
    <div class="adm-box-body">
      <p class="adm-mini">所有勾选「加密」的文章共用此密码。密码以 bcrypt 单向哈希存储且文章正文以 AES-256-GCM 静态加密，无法被反推或暴力破解。修改后立即生效。</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="encpass">
        <div class="adm-form-grid">
          <div><label class="adm-lbl">新访问密码</label><input class="adm-input" type="password" name="enc_pass" autocomplete="new-password"></div>
          <div><label class="adm-lbl">确认新密码</label><input class="adm-input" type="password" name="enc_pass2" autocomplete="new-password"></div>
        </div>
        <button class="adm-btn" style="margin-top:14px">更新博文访问密码</button>
      </form>
    </div>
  </div>

  <div class="adm-box">
    <div class="adm-box-head">📢 全站通知弹窗（仅链接文字）</div>
    <div class="adm-box-body">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="notify">
        <label class="adm-check"><input type="checkbox" name="notify_enabled" value="1" <?= (int)setting('notify_enabled',0)===1?'checked':'' ?>> 开启全站通知弹窗（用户可关闭）</label>
        <label class="adm-lbl" style="margin-top:12px">通知文字</label><input class="adm-input" name="notify_text" value="<?= e(setting('notify_text','')) ?>" placeholder="例如：本站已开启 SSL，欢迎访问">
        <label class="adm-lbl">链接地址（选填，点击通知跳转）</label><input class="adm-input" name="notify_url" value="<?= e(setting('notify_url','')) ?>" placeholder="https://...">
        <button class="adm-btn" style="margin-top:14px">保存通知设置</button>
      </form>
    </div>
  </div>

  <div class="adm-box">
    <div class="adm-box-head">💰 广告位设置（支持任意 HTML/JS 广告代码）</div>
    <div class="adm-box-body">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="ads">
        <label class="adm-lbl">广告位 2 · 每篇博文开头</label>
        <textarea class="adm-input code" name="ad_slot2" rows="3" placeholder="粘贴广告代码"><?= e(setting('ad_slot2','')) ?></textarea>
        <label class="adm-lbl">广告位 1 · 每篇博文底部</label>
        <textarea class="adm-input code" name="ad_slot1" rows="3" placeholder="粘贴广告代码"><?= e(setting('ad_slot1','')) ?></textarea>
        <label class="adm-lbl">广告位 3 · 网站首页底部</label>
        <textarea class="adm-input code" name="ad_slot3" rows="3" placeholder="粘贴广告代码"><?= e(setting('ad_slot3','')) ?></textarea>
        <button class="adm-btn" style="margin-top:14px">保存广告位</button>
      </form>
    </div>
  </div>

  <div class="adm-box">
    <div class="adm-box-head">📈 全站统计代码（第三方，如 百度统计 / Google Analytics）</div>
    <div class="adm-box-body">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="analytics">
        <textarea class="adm-input code" name="analytics_code" rows="4" placeholder="粘贴统计代码，将插入所有页面底部"><?= e(setting('analytics_code','')) ?></textarea>
        <button class="adm-btn" style="margin-top:14px">保存统计代码</button>
      </form>
    </div>
  </div>

  <div class="adm-box">
    <div class="adm-box-head">👤 管理员账号</div>
    <div class="adm-box-body">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="account">
        <div class="adm-form-grid">
          <div><label class="adm-lbl">当前密码（验证）</label><input class="adm-input" type="password" name="cur_pass" autocomplete="current-password" required></div>
          <div><label class="adm-lbl">新用户名</label><input class="adm-input" name="new_user" value="<?= e(current_admin()['username']) ?>"></div>
          <div><label class="adm-lbl">新密码（留空则不改）</label><input class="adm-input" type="password" name="new_pass" autocomplete="new-password"></div>
        </div>
        <button class="adm-btn" style="margin-top:14px">更新账号</button>
      </form>
    </div>
  </div>

</div>
<?php admin_footer(); ?>
