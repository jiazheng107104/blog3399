<?php
/**
 * CipherQuill 安装向导
 * 上传到服务器、绑定域名后访问 /install/ 即开始安装。
 * 仅需填写：数据库信息 + 网站名称。管理员账号自动初始化。
 */
define('BLOG3399', '1.0.0');
define('SKIP_INSTALL_CHECK', true);

error_reporting(E_ALL);
ini_set('display_errors', '1'); // 安装期间显示错误便于排查

define('ROOT_PATH', dirname(__DIR__));
define('INC_PATH', ROOT_PATH . '/includes');
define('CONFIG_FILE', INC_PATH . '/config.php');

require INC_PATH . '/functions.php';
require INC_PATH . '/schema.php';

start_secure_session();

// 已安装则禁止重复安装
if (is_file(CONFIG_FILE)) {
    $c = @include CONFIG_FILE;
    if (is_array($c) && !empty($c['installed'])) {
        http_response_code(403);
        $base = base_url();
        echo install_page('已安装', '<div class="alert err">系统已安装完成，请删除 <code>/install</code> 目录以保证安全。</div>
            <p><a class="btn" href="' . e($base) . '">访问首页</a> &nbsp; <a class="btn ghost" href="' . e($base) . 'admin/">进入后台</a></p>');
        exit;
    }
}

$step  = $_GET['step'] ?? '1';
$error = '';

/* ---------- 处理安装提交 ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'install') {
    if (!csrf_check()) {
        $error = 'CSRF 校验失败，请重试。';
    } else {
        $dbHost = trim($_POST['db_host'] ?? '127.0.0.1');
        $dbPort = trim($_POST['db_port'] ?? '3306');
        $dbName = trim($_POST['db_name'] ?? '');
        $dbUser = trim($_POST['db_user'] ?? '');
        $dbPass = (string)($_POST['db_pass'] ?? '');
        $siteName = trim($_POST['site_name'] ?? 'CipherQuill');
        $adminUser = trim($_POST['admin_user'] ?? 'niujiazheng');
        $adminPass = (string)($_POST['admin_pass'] ?? 'niujiazheng2027');

        if ($dbName === '' || $dbUser === '' || $siteName === '') {
            $error = '请完整填写数据库名、数据库用户名和网站名称。';
        } elseif ($adminUser === '' || strlen($adminPass) < 6) {
            $error = '管理员用户名不能为空，密码至少 6 位。';
        } else {
            try {
                $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
                $pdo = new PDO($dsn, $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);

                // 建表
                foreach (schema_statements() as $sql) {
                    $pdo->exec($sql);
                }

                // 生成主密钥并写入配置
                $masterKey = bin2hex(random_bytes(32));
                $appSalt   = bin2hex(random_bytes(16));
                $config = [
                    'db_host'   => $dbHost,
                    'db_port'   => $dbPort,
                    'db_name'   => $dbName,
                    'db_user'   => $dbUser,
                    'db_pass'   => $dbPass,
                    'db_charset'=> 'utf8mb4',
                    'master_key'=> $masterKey,
                    'app_salt'  => $appSalt,
                    'installed' => true,
                ];
                $php = "<?php\n// CipherQuill 配置文件 —— 请勿泄露，包含数据库与加密主密钥\nreturn " . var_export($config, true) . ";\n";
                if (@file_put_contents(CONFIG_FILE, $php) === false) {
                    throw new RuntimeException('无法写入 includes/config.php，请检查目录写权限（宝塔中将站点目录所有者设为 www）。');
                }
                @chmod(CONFIG_FILE, 0640);

                $GLOBALS['DB'] = $pdo;

                // 默认设置
                $now = date('Y-m-d H:i:s');
                $defaults = [
                    'site_name'        => $siteName,
                    'site_subtitle'    => '轻量 · 加密 · 极速博客',
                    'site_description' => '由 CipherQuill 强力驱动的轻量加密博客系统，专为 SEO 与高并发优化。',
                    'active_theme'     => 'starter',
                    'bg_color'         => '#f5f0e8',
                    'home_title'       => $siteName,
                    'article_font_family' => 'serif',
                    'article_font_size'   => '18',
                    'article_bold'        => '0',
                    'analytics_code'   => '',
                    'comments_enabled' => '1',
                    'comment_review'   => '0',
                    'pretty_urls'      => '0',
                    'notify_enabled'   => '0',
                    'notify_text'      => '',
                    'notify_url'       => '',
                    'ad_slot1'         => '',
                    'ad_slot2'         => '',
                    'ad_slot3'         => '',
                    'encrypted_password_hash' => password_hash('cipherquillpass', PASSWORD_DEFAULT),
                    'posts_per_page'   => '9',
                ];
                $ins = $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)');
                foreach ($defaults as $k => $v) {
                    $ins->execute([$k, $v]);
                }

                // 管理员账号
                $ph = password_hash($adminPass, PASSWORD_DEFAULT);
                $au = $pdo->prepare('INSERT INTO users (username, password_hash, created_at) VALUES (?, ?, ?)
                                     ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash)');
                $au->execute([$adminUser, $ph, $now]);

                // 默认分类
                $cats = [['默认分类','default'],['技术','tech'],['生活','life'],['公告','news']];
                $ci = $pdo->prepare('INSERT IGNORE INTO categories (name, slug, sort_order) VALUES (?, ?, ?)');
                $i = 0;
                foreach ($cats as $c) { $ci->execute([$c[0], $c[1], $i++]); }

                // 示例文章
                $sampleContent = '<p>欢迎使用 <strong>CipherQuill</strong> 轻量加密博客程序！这是一篇示例文章。</p>'
                    . '<p>你可以在后台「文章管理」中编辑或删除它。本系统具备以下特性：</p>'
                    . '<ul><li>四套精美主题，后台一键切换</li><li>博文加密访问（AES-256-GCM 静态加密）</li>'
                    . '<li>图片库、自定义 URL、草稿/发布</li><li>评论、广告位、全站通知、第三方统计</li>'
                    . '<li>面向 AI 智能体的发文 API</li></ul>'
                    . '<blockquote>正文采用宋体衬线字体，阅读体验类似新华网新闻正文。</blockquote>'
                    . '<pre><code>echo "代码块仅作展示，不会被执行";</code></pre>';
                $catId = (int)$pdo->query('SELECT id FROM categories ORDER BY id LIMIT 1')->fetchColumn();
                $sp = $pdo->prepare('INSERT INTO posts (title, slug, content, excerpt, category_id, status, created_at, updated_at)
                                     VALUES (?, ?, ?, ?, ?, "published", ?, ?)');
                $sp->execute(['欢迎使用 CipherQuill 博客系统', 'welcome', $sampleContent,
                    '欢迎使用 CipherQuill 轻量加密博客程序！这是一篇示例文章。', $catId, $now, $now]);

                // 安装锁
                @file_put_contents(ROOT_PATH . '/data/installed.lock', $now);

                $base = base_url();
                echo install_page('安装完成', '
                    <div class="alert ok">安装成功！</div>
                    <table class="info">
                      <tr><td>网站名称</td><td>' . e($siteName) . '</td></tr>
                      <tr><td>管理后台</td><td><a href="' . e($base) . 'admin/">' . e($base) . 'admin/</a></td></tr>
                      <tr><td>管理员账号</td><td><code>' . e($adminUser) . '</code></td></tr>
                      <tr><td>管理员密码</td><td><code>' . e($adminPass) . '</code>（登录后可修改）</td></tr>
                      <tr><td>默认博文访问密码</td><td><code>cipherquillpass</code>（请在后台尽快修改）</td></tr>
                    </table>
                    <div class="alert warn"><strong>安全提示：</strong>请立即删除服务器上的 <code>/install</code> 目录！</div>
                    <p><a class="btn" href="' . e($base) . '">访问首页</a> &nbsp;
                       <a class="btn ghost" href="' . e($base) . 'admin/">进入后台</a></p>');
                exit;

            } catch (Throwable $ex) {
                $error = '安装失败：' . $ex->getMessage();
            }
        }
    }
}

/* ---------- 环境检查 ---------- */
$checks = [
    ['PHP 版本 ≥ 7.4', version_compare(PHP_VERSION, '7.4.0', '>=')],
    ['PDO MySQL 扩展', extension_loaded('pdo_mysql')],
    ['OpenSSL 扩展（加密）', extension_loaded('openssl')],
    ['Mbstring 扩展', extension_loaded('mbstring')],
    ['GD 扩展（图片处理，可选）', extension_loaded('gd')],
    ['includes 目录可写', is_writable(INC_PATH)],
    ['uploads 目录可写', is_writable(ROOT_PATH . '/uploads')],
    ['data 目录可写', is_writable(ROOT_PATH . '/data')],
];
$envOk = array_reduce($checks, function ($c, $i) {
    // GD 为可选，不阻断
    if ($i[0] === 'GD 扩展（图片处理，可选）') return $c;
    return $c && $i[1];
}, true);

/* ---------- 页面渲染 ---------- */
function install_page(string $title, string $body): string
{
    return '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex">
    <title>' . e($title) . ' - CipherQuill 安装向导</title>
    <style>
    *{box-sizing:border-box}body{margin:0;font-family:-apple-system,"Microsoft YaHei",sans-serif;background:linear-gradient(135deg,#1e293b,#0f172a);color:#1f2937;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
    .card{background:#fff;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.35);width:100%;max-width:620px;padding:36px}
    h1{margin:0 0 4px;font-size:24px;font-weight:900;color:#0f172a}
    .sub{color:#64748b;font-size:13px;margin-bottom:24px}
    .logo{display:inline-flex;align-items:center;gap:8px;margin-bottom:14px}
    .dot{width:12px;height:12px;border-radius:50%;background:#e11d48}
    label{display:block;font-size:13px;font-weight:600;margin:14px 0 6px;color:#334155}
    input{width:100%;padding:11px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px;outline:none}
    input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.15)}
    .row{display:flex;gap:12px}.row>div{flex:1}
    .btn{display:inline-block;background:#4f46e5;color:#fff;border:0;padding:12px 22px;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer;text-decoration:none;margin-top:20px}
    .btn:hover{background:#4338ca}.btn.ghost{background:#e2e8f0;color:#334155}
    .alert{padding:12px 14px;border-radius:8px;font-size:14px;margin:10px 0}
    .alert.ok{background:#dcfce7;color:#166534}.alert.err{background:#fee2e2;color:#991b1b}.alert.warn{background:#fef9c3;color:#854d0e}
    ul.chk{list-style:none;padding:0;margin:0}ul.chk li{display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid #f1f5f9;font-size:14px}
    .ok-tag{color:#16a34a;font-weight:700}.no-tag{color:#dc2626;font-weight:700}
    table.info{width:100%;border-collapse:collapse;margin:10px 0}table.info td{padding:8px 10px;border-bottom:1px solid #eef2f7;font-size:14px}table.info td:first-child{color:#64748b;width:38%}
    code{background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:13px}
    </style></head><body><div class="card">
    <div class="logo"><span class="dot"></span><strong style="font-size:18px">CipherQuill</strong></div>
    ' . $body . '</div></body></html>';
}

if ($step === '2' && $envOk) {
    $form = '';
    if ($error) $form .= '<div class="alert err">' . e($error) . '</div>';
    $form .= '<h1>填写安装信息</h1><div class="sub">仅需数据库信息与网站名称，其余自动初始化</div>
    <form method="post" action="?step=2">' . csrf_field() . '
    <input type="hidden" name="action" value="install">
    <div class="row">
      <div><label>数据库地址</label><input name="db_host" value="' . e($_POST['db_host'] ?? '127.0.0.1') . '" required></div>
      <div style="max-width:120px"><label>端口</label><input name="db_port" value="' . e($_POST['db_port'] ?? '3306') . '" required></div>
    </div>
    <label>数据库名</label><input name="db_name" value="' . e($_POST['db_name'] ?? '') . '" placeholder="CipherQuill" required>
    <div class="row">
      <div><label>数据库用户名</label><input name="db_user" value="' . e($_POST['db_user'] ?? '') . '" required></div>
      <div><label>数据库密码</label><input type="password" name="db_pass" value=""></div>
    </div>
    <label>网站名称</label><input name="site_name" value="' . e($_POST['site_name'] ?? 'CipherQuill') . '" required>
    <div class="row">
      <div><label>管理员用户名</label><input name="admin_user" value="' . e($_POST['admin_user'] ?? 'niujiazheng') . '" required></div>
      <div><label>管理员密码</label><input name="admin_pass" value="' . e($_POST['admin_pass'] ?? 'niujiazheng2027') . '" required></div>
    </div>
    <button class="btn" type="submit">开始安装</button>
    </form>';
    echo install_page('填写信息', $form);
    exit;
}

// 默认 step1：环境检查
$rows = '';
foreach ($checks as $c) {
    $rows .= '<li><span>' . e($c[0]) . '</span><span class="' . ($c[1] ? 'ok-tag">通过' : 'no-tag">未通过') . '</span></li>';
}
$next = $envOk
    ? '<a class="btn" href="?step=2">下一步：填写数据库信息</a>'
    : '<div class="alert err">请先解决上述未通过项（宝塔中将站点目录所有者/权限设为 www，777 可写）。</div><a class="btn ghost" href="?step=1">重新检测</a>';
echo install_page('环境检查', '<h1>欢迎安装 CipherQuill</h1><div class="sub">轻量加密博客程序 · 环境检查</div>
    <ul class="chk">' . $rows . '</ul>' . $next);
